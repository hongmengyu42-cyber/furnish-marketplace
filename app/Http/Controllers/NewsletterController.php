<?php

namespace App\Http\Controllers;

use App\Mail\NewsletterWelcomeMail;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NewsletterController extends Controller
{
    /**
     * Subscribe (or reactivate) an email address to the store newsletter.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('newsletter', [
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = strtolower(trim($validated['email']));
        $subscriber = NewsletterSubscriber::firstOrNew(['email' => $email]);
        $shouldWelcome = ! $subscriber->exists || ! $subscriber->isActive();

        $subscriber->subscribed_at = $subscriber->subscribed_at ?? now();
        $subscriber->unsubscribed_at = null;
        if (empty($subscriber->unsubscribe_token)) {
            $subscriber->unsubscribe_token = NewsletterSubscriber::generateToken();
        }
        $subscriber->save();

        if ($shouldWelcome) {
            try {
                Mail::to($subscriber->email)->send(new NewsletterWelcomeMail($subscriber));
            } catch (Throwable $e) {
                report($e);
            }

            return back()->with('success', 'Thank you for subscribing to our newsletter!');
        }

        return back()->with('success', 'This email is already subscribed to our newsletter.');
    }

    /**
     * Unsubscribe an address via its one-click token link.
     */
    public function unsubscribe(string $token): RedirectResponse
    {
        $subscriber = NewsletterSubscriber::where('unsubscribe_token', $token)->first();

        if (! $subscriber) {
            return redirect()->route('home')->with('error', 'Invalid or expired unsubscribe link.');
        }

        if ($subscriber->isActive()) {
            $subscriber->update(['unsubscribed_at' => now()]);
        }

        return redirect()->route('home')->with('success', 'You have been unsubscribed from Furnish newsletter updates.');
    }
}
