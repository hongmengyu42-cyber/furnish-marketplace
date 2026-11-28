<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use App\Services\GoogleAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(
        private GoogleAuthService $google,
        private CartService $cart,
    ) {}

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->google->isConfigured()) {
            return redirect()
                ->route('login')
                ->with('error', 'Google Sign-In is not configured yet. Please add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in .env.');
        }

        $state = Str::random(40);
        $codeVerifier = Str::random(64);

        $request->session()->put([
            'google_oauth_state' => $state,
            'google_oauth_code_verifier' => $codeVerifier,
        ]);

        return redirect()->away($this->google->authorizationUrl($state, $codeVerifier));
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = $request->session()->pull('google_oauth_state');
        $codeVerifier = $request->session()->pull('google_oauth_code_verifier');

        if ($request->filled('error')) {
            return redirect()->route('login')->with('error', 'Google sign-in was cancelled.');
        }

        $state = (string) $request->query('state', '');
        $code = (string) $request->query('code', '');

        if (
            ! is_string($expectedState) || $expectedState === ''
            || ! is_string($codeVerifier) || $codeVerifier === ''
            || $state === '' || $code === ''
            || ! hash_equals($expectedState, $state)
        ) {
            return redirect()->route('login')->with('error', 'Invalid Google authentication state. Please try again.');
        }

        try {
            $profile = $this->google->fetchUserFromCode($code, $codeVerifier);
            $user = $this->google->findOrCreateUser($profile);
        } catch (Throwable $e) {
            report($e);

            $message = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Unable to sign in with Google right now. Please try again.';

            return redirect()->route('login')->with('error', $message);
        }

        if ($user->isSuspended()) {
            return redirect()
                ->route('login')
                ->with('error', 'Your account has been suspended. Please contact support.');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();
        $this->cart->mergeSessionCartToUser($user);

        return redirect()->intended(route($user->homeRouteName()))->with('success', 'Signed in with Google successfully!');
    }
}
