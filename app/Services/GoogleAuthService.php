<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleAuthService
{
    private const AUTHORIZE_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';

    private const USERINFO_ENDPOINT = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function isConfigured(): bool
    {
        return ! empty(config('services.google.client_id'))
            && ! empty(config('services.google.client_secret'));
    }

    public function redirectUri(): string
    {
        $configured = trim((string) config('services.google.redirect', ''));

        if ($configured !== '' && (str_starts_with($configured, 'http://') || str_starts_with($configured, 'https://'))) {
            return $configured;
        }

        return route('auth.google.callback');
    }

    public function authorizationUrl(string $state, string $codeVerifier): string
    {
        $codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');

        $query = http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'access_type' => 'online',
            'prompt' => 'select_account',
        ]);

        return self::AUTHORIZE_ENDPOINT.'?'.$query;
    }

    /**
     * Exchange an OAuth authorization code for a verified Google user profile.
     *
     * @return array{google_id: string, email: string, name: string, avatar_url: ?string}
     */
    public function fetchUserFromCode(string $code, string $codeVerifier): array
    {
        $tokenResponse = Http::asForm()
            ->timeout(10)
            ->post(self::TOKEN_ENDPOINT, [
                'code' => $code,
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
                'code_verifier' => $codeVerifier,
            ]);

        if (! $tokenResponse->successful() || empty($tokenResponse->json('access_token'))) {
            throw new RuntimeException('Unable to verify your sign-in with Google. Please try again.');
        }

        $accessToken = (string) $tokenResponse->json('access_token');

        $profileResponse = Http::withToken($accessToken)
            ->timeout(10)
            ->get(self::USERINFO_ENDPOINT);

        if (! $profileResponse->successful()) {
            throw new RuntimeException('Unable to retrieve your Google profile. Please try again.');
        }

        $profile = $profileResponse->json();
        $googleId = trim((string) ($profile['sub'] ?? ''));
        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $emailVerified = filter_var($profile['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($googleId === '' || $email === '' || ! $emailVerified) {
            throw new RuntimeException('Your Google account must have a verified email address.');
        }

        return [
            'google_id' => $googleId,
            'email' => $email,
            'name' => trim((string) ($profile['name'] ?? '')) ?: Str::before($email, '@'),
            'avatar_url' => ! empty($profile['picture']) ? (string) $profile['picture'] : null,
        ];
    }

    /**
     * Find an existing user by Google ID or verified email, or register a new customer.
     *
     * @param  array{google_id: string, email: string, name: string, avatar_url: ?string}  $googleProfile
     */
    public function findOrCreateUser(array $googleProfile): User
    {
        return DB::transaction(function () use ($googleProfile): User {
            $user = User::where('google_id', $googleProfile['google_id'])->first();

            if ($user) {
                if ($user->isSuspended()) {
                    throw new RuntimeException('Your account has been suspended. Please contact support.');
                }

                $user->forceFill([
                    'avatar_url' => $googleProfile['avatar_url'] ?? $user->avatar_url,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();

                return $user;
            }

            $existingByEmail = User::whereRaw('LOWER(email) = ?', [$googleProfile['email']])->first();

            if ($existingByEmail) {
                if ($existingByEmail->isSuspended()) {
                    throw new RuntimeException('Your account has been suspended. Please contact support.');
                }

                if ($existingByEmail->google_id !== null && $existingByEmail->google_id !== $googleProfile['google_id']) {
                    throw new RuntimeException('This email address is already linked to another Google account.');
                }

                $existingByEmail->forceFill([
                    'google_id' => $googleProfile['google_id'],
                    'avatar_url' => $googleProfile['avatar_url'] ?? $existingByEmail->avatar_url,
                    'email_verified_at' => $existingByEmail->email_verified_at ?? now(),
                ])->save();

                return $existingByEmail;
            }

            $created = User::create([
                'name' => $googleProfile['name'],
                'email' => $googleProfile['email'],
                'google_id' => $googleProfile['google_id'],
                'avatar_url' => $googleProfile['avatar_url'],
                'password' => null,
                'role' => User::ROLE_CUSTOMER,
            ]);

            $created->forceFill(['email_verified_at' => now()])->save();

            return $created;
        });
    }
}
