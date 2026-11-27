<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Showroom Status Update</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.6;">
    <h2>Showroom Update: {{ $shop->name }}</h2>
    <p>Hello {{ $shop->owner?->name ?? 'Studio Partner' }},</p>

    @if($eventType === 'verified')
        <p>Your partner showroom <strong>{{ $shop->name }}</strong> ({{ $shop->shortLocation() }}) has been <strong>verified and published</strong> to the Furnish storefront and Showrooms Directory.</p>
        <p><a href="{{ route('shops.show', $shop) }}">View your public showroom page</a></p>
    @elseif($eventType === 'unverified')
        <p>Your showroom <strong>{{ $shop->name }}</strong> has been moved back to <strong>Pending Verification</strong> by marketplace moderation. Its public listings are temporarily hidden until re-approved.</p>
    @elseif($eventType === 'suspended')
        <p>Your showroom <strong>{{ $shop->name }}</strong> has been <strong>suspended</strong> from public marketplace listings. Please review your studio settings or contact Furnish support.</p>
    @else
        <p>Your showroom <strong>{{ $shop->name }}</strong> has been <strong>reactivated</strong> on Furnish.</p>
    @endif

    <p>
        <a href="{{ route('shop.dashboard') }}">Open Shop Studio</a>
    </p>
</body>
</html>
