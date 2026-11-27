<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StoreSettingsService
{
    public const CACHE_KEY = 'storefront_site_settings';

    private const OPTIONAL_KEYS = [
        'store_phone',
        'store_address',
        'social_facebook_url',
        'social_twitter_url',
        'social_instagram_url',
        'social_linkedin_url',
    ];

    /**
     * Default values used when keys are not yet persisted in site_settings.
     *
     * @return array<string, string>
     */
    public function defaults(): array
    {
        return [
            'footer_headline' => 'Crafted for modern living.',
            'footer_email_label' => 'Customer Support',
            'footer_copyright' => 'Furnish. All rights reserved.',
            'footer_show_newsletter' => '1',
            'store_email' => 'support@furnish.com',
            'store_phone' => '+855 23 880 1200',
            'store_address' => 'No. 142 Street 51 (Pasteur), Phnom Penh, Cambodia',
            'social_facebook_url' => '',
            'social_twitter_url' => '',
            'social_instagram_url' => '',
            'social_linkedin_url' => '',
            'about_hero_title' => 'About Furnish',
            'about_hero_subtitle' => 'Discover the ateliers behind Furnish — connecting independent furniture makers and showrooms directly with thoughtful spaces.',
            'about_mission_heading' => 'Built to Live With',
            'about_mission_body_1' => 'At Furnish, our mission is to bring enduring timber craft, honest upholstery, and calm proportions into everyday homes and studios.',
            'about_mission_body_2' => 'Every partner workshop selects kiln-dried hardwoods, natural linen, and low-VOC finishes designed for decades of daily use.',
            'platform_commission_rate' => '10.00',
        ];
    }

    public function commissionRate(): float
    {
        return max(0.0, min(50.0, (float) ($this->all()['platform_commission_rate'] ?? 10.00)));
    }

    /**
     * Retrieve merged storefront & footer settings (cached).
     *
     * @return array<string, string>
     */
    public function all(): array
    {
        $defaults = $this->defaults();

        if (! Schema::hasTable('site_settings')) {
            return $defaults;
        }

        $stored = Cache::rememberForever(self::CACHE_KEY, function (): array {
            return SiteSetting::query()->pluck('value', 'key')->all();
        });

        $merged = $defaults;
        foreach ($defaults as $key => $fallback) {
            if (! array_key_exists($key, $stored)) {
                continue;
            }

            $value = trim((string) ($stored[$key] ?? ''));
            if (in_array($key, self::OPTIONAL_KEYS, true)) {
                $merged[$key] = $value;
            } elseif ($key === 'footer_show_newsletter') {
                $merged[$key] = $value === '1' ? '1' : '0';
            } elseif ($value !== '') {
                $merged[$key] = $value;
            }
        }

        return $merged;
    }

    /**
     * Update allowlisted storefront settings and flush the cache.
     *
     * @param  array<string, mixed>  $values
     */
    public function update(array $values): void
    {
        $defaults = $this->defaults();

        DB::transaction(function () use ($values, $defaults): void {
            foreach (array_keys($defaults) as $key) {
                if (! array_key_exists($key, $values)) {
                    continue;
                }

                $raw = $values[$key];
                $normalized = $key === 'footer_show_newsletter'
                    ? ($raw ? '1' : '0')
                    : (is_string($raw) ? trim($raw) : (string) ($raw ?? ''));

                SiteSetting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $normalized]
                );
            }
        });

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Return only configured HTTP(S) social links with accessible labels and Bootstrap icon classes.
     *
     * @return array<int, array{key: string, label: string, icon: string, url: string}>
     */
    public function socialLinks(): array
    {
        $settings = $this->all();

        $platforms = [
            ['key' => 'social_facebook_url', 'label' => 'Furnish on Facebook', 'icon' => 'bi-facebook'],
            ['key' => 'social_twitter_url', 'label' => 'Furnish on X', 'icon' => 'bi-twitter'],
            ['key' => 'social_instagram_url', 'label' => 'Furnish on Instagram', 'icon' => 'bi-instagram'],
            ['key' => 'social_linkedin_url', 'label' => 'Furnish on LinkedIn', 'icon' => 'bi-linkedin'],
        ];

        $links = [];
        foreach ($platforms as $platform) {
            $url = trim((string) ($settings[$platform['key']] ?? ''));
            if ($url === '') {
                continue;
            }
            if (! str_starts_with($url, 'https://') && ! str_starts_with($url, 'http://')) {
                continue;
            }
            $links[] = [
                ...$platform,
                'url' => $url,
            ];
        }

        return $links;
    }
}
