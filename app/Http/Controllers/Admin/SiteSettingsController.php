<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StoreSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteSettingsController extends Controller
{
    public function __construct(private StoreSettingsService $settings) {}

    /**
     * Show the Admin Storefront & Footer settings form.
     */
    public function edit(): View
    {
        $this->authorize('access-admin');

        return view('admin.settings.edit', [
            'settings' => $this->settings->all(),
            'socialLinks' => $this->settings->socialLinks(),
        ]);
    }

    /**
     * Persist updated Storefront & Footer settings.
     */
    public function update(Request $request): RedirectResponse
    {
        $this->authorize('access-admin');

        $validated = $request->validate([
            'footer_headline' => ['required', 'string', 'max:120'],
            'footer_email_label' => ['required', 'string', 'max:40'],
            'footer_copyright' => ['required', 'string', 'max:160'],
            'store_email' => ['required', 'email', 'max:255'],
            'store_phone' => ['nullable', 'string', 'max:50'],
            'store_address' => ['nullable', 'string', 'max:255'],
            'social_facebook_url' => ['nullable', 'url:http,https', 'max:255'],
            'social_twitter_url' => ['nullable', 'url:http,https', 'max:255'],
            'social_instagram_url' => ['nullable', 'url:http,https', 'max:255'],
            'social_linkedin_url' => ['nullable', 'url:http,https', 'max:255'],
        ]);

        $validated['footer_show_newsletter'] = $request->boolean('footer_show_newsletter');

        $this->settings->update($validated);

        return redirect()
            ->route('admin.settings.edit')
            ->with('success', 'Storefront & footer settings updated.');
    }

    /**
     * Show the Admin About Us CMS editor.
     */
    public function editAbout(): View
    {
        $this->authorize('access-admin');

        return view('admin.settings.about', [
            'settings' => $this->settings->all(),
        ]);
    }

    /**
     * Persist updated About Us copy and flush settings cache.
     */
    public function updateAbout(Request $request): RedirectResponse
    {
        $this->authorize('access-admin');

        $validated = $request->validate([
            'about_hero_title' => ['required', 'string', 'max:120'],
            'about_hero_subtitle' => ['required', 'string', 'max:400'],
            'about_mission_heading' => ['required', 'string', 'max:120'],
            'about_mission_body_1' => ['required', 'string', 'max:1000'],
            'about_mission_body_2' => ['required', 'string', 'max:1000'],
        ]);

        $this->settings->update($validated);

        return redirect()
            ->route('admin.settings.about.edit')
            ->with('success', 'About Us page content updated.');
    }
}
