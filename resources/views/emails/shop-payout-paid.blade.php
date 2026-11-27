<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Studio Payout Settled</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.6;">
    <h2>Studio Payout Settled: {{ $payout->reference_number }}</h2>
    <p>Hello {{ $payout->shop?->owner?->name ?? $payout->shop?->name }},</p>

    <p>A marketplace settlement for <strong>{{ $payout->shop?->name }}</strong> has been marked paid.</p>

    <p>
        <strong>Settlement Reference:</strong> {{ $payout->reference_number }}<br>
        <strong>Method:</strong> {{ $payout->methodLabel() }}<br>
        @if(filled($payout->payout_reference))
            <strong>Bank / Transfer Ref:</strong> {{ $payout->payout_reference }}<br>
        @endif
        <strong>Gross Fulfillments:</strong> ${{ number_format($payout->gross_amount, 2) }}<br>
        <strong>Platform Fee:</strong> -${{ number_format($payout->platform_fee_amount, 2) }}<br>
        <strong>Net Paid Out:</strong> ${{ number_format($payout->net_amount, 2) }}
    </p>

    @if(filled($payout->notes))
        <p><strong>Notes:</strong> {{ $payout->notes }}</p>
    @endif

    <p><a href="{{ route('shop.payouts.index') }}">View your Payout Ledger in Shop Studio</a></p>
</body>
</html>
