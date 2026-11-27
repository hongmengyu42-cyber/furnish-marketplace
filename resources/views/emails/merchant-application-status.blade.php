<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Partner Application Status</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.6;">
    <h2>Furnish Partner Studio Application: {{ ucfirst($application->status) }}</h2>
    <p>Hello {{ $application->user?->name ?? 'Applicant' }},</p>

    @if($application->status === \App\Models\MerchantApplication::STATUS_APPROVED)
        <p>Congratulations! Your application to list <strong>{{ $application->shop_name }}</strong> ({{ $application->city }}, {{ $application->country }}) on Furnish has been <strong>approved</strong>.</p>
        <p>Your account now has full access to <strong>Shop Studio</strong>, where you can add furniture listings, configure showroom coordinates, and fulfill orders.</p>
        @if(filled($application->reviewer_notes))
            <p><strong>Reviewer Note:</strong> {{ $application->reviewer_notes }}</p>
        @endif
        <p><a href="{{ route('shop.dashboard') }}">Open Shop Studio</a></p>
    @elseif($application->status === \App\Models\MerchantApplication::STATUS_REJECTED)
        <p>Thank you for applying to open <strong>{{ $application->shop_name }}</strong> on Furnish. At this time, your application could not be approved.</p>
        @if(filled($application->reviewer_notes))
            <p><strong>Reviewer Feedback:</strong> {{ $application->reviewer_notes }}</p>
        @endif
        <p>You can update your studio details and submit a new application at <a href="{{ route('sell.index') }}">Sell on Furnish</a>.</p>
    @else
        <p>We received your application for <strong>{{ $application->shop_name }}</strong>. Our team will review it shortly.</p>
    @endif
</body>
</html>
