<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welcome to Furnish</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.6;">
    <h2>Welcome to the Furnish Journal</h2>
    <p>Thank you for subscribing with <strong>{{ $subscriber->email }}</strong>.</p>
    <p>We share new timber collections, seasonal releases, and open-studio invitations across Phnom Penh, Kampong Cham, and Siem Reap.</p>

    <p>
        <a href="{{ route('products.index') }}">Explore the Catalog</a> &middot;
        <a href="{{ route('shops.index') }}">Browse Partner Showrooms</a>
    </p>

    @if(filled($subscriber->unsubscribe_token))
        <p style="margin-top: 24px; font-size: 12px; color: #666;">
            No longer want these emails?
            <a href="{{ route('newsletter.unsubscribe', $subscriber->unsubscribe_token) }}">Unsubscribe anytime</a>.
        </p>
    @endif
</body>
</html>
