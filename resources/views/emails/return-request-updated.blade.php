<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Return Request Update</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.6;">
    @php($orderNumber = $returnRequest->order?->order_number ?? 'Order')
    @if($forMerchant)
        <h2>New Return Request for {{ $orderNumber }}</h2>
        <p>Buyer <strong>{{ $returnRequest->requester_email }}</strong> submitted a return request for {{ $returnRequest->shop?->name ?? 'your studio' }}.</p>
        <p>
            <strong>Reason:</strong> {{ $returnRequest->reasonLabel() }}<br>
            <strong>Details:</strong> {{ $returnRequest->details }}
        </p>
        <p><a href="{{ route('shop.returns.index') }}">Review return requests in Shop Studio</a></p>
    @else
        <h2>Return Request {{ ucfirst($returnRequest->status) }}</h2>
        <p>Your return request for order <strong>{{ $orderNumber }}</strong> is now <strong>{{ strtoupper($returnRequest->status) }}</strong>.</p>
        <p>
            <strong>Reason:</strong> {{ $returnRequest->reasonLabel() }}<br>
            @if(filled($returnRequest->resolution_notes))
                <strong>Resolution Note:</strong> {{ $returnRequest->resolution_notes }}
            @endif
        </p>
        <p><a href="{{ route('orders.track', ['order' => $orderNumber]) }}">Track order details</a></p>
    @endif
</body>
</html>
