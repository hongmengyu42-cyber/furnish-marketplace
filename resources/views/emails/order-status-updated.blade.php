<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Status Update</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.6;">
    @php
        $currentStatus = $shopOrder?->status ?? $order->status;
        $displayItems = $shopOrder ? $shopOrder->items : $order->items;
    @endphp

    <h2>Order Update: {{ ucfirst($currentStatus) }}</h2>
    <p>Hello {{ $order->customer_name }},</p>

    <p>
        @if($shopOrder)
            Fulfillment for <strong>{{ $shopOrder->shop_name }}</strong> on order
            <strong>{{ $order->order_number }}</strong> is now <strong>{{ strtoupper($currentStatus) }}</strong>.
        @else
            Your order <strong>{{ $order->order_number }}</strong> is now <strong>{{ strtoupper($currentStatus) }}</strong>.
        @endif
    </p>

    <p>
        <strong>Order Number:</strong> {{ $order->order_number }}<br>
        @if($previousStatus !== '')
            <strong>Previous Status:</strong> {{ ucfirst($previousStatus) }}<br>
        @endif
        <strong>Current Status:</strong> {{ ucfirst($currentStatus) }}<br>
        <strong>Payment Status:</strong> {{ ucfirst($order->payment_status) }}
    </p>

    @if($shopOrder && $shopOrder->tracking_number)
        <p style="padding: 10px; background: #f8f9fa; border: 1px solid #ddd;">
            <strong>Tracking Number:</strong> {{ $shopOrder->tracking_number }}
            @if($shopOrder->carrier)
                ({{ $shopOrder->carrier }})
            @endif
        </p>
    @endif

    @if(($shopOrder && $shopOrder->isPickup() && $shopOrder->pickup_address_snapshot) || (!$shopOrder && $order->pickup_address_snapshot))
        <p style="padding: 10px; background: #f8f9fa; border: 1px solid #ddd;">
            <strong>Showroom Pickup Location:</strong>
            {{ $shopOrder?->pickup_address_snapshot ?? $order->pickup_address_snapshot }}
            @if($shopOrder?->pickup_hours_snapshot)
                <br><small style="color: #555;">Hours: {{ $shopOrder->pickup_hours_snapshot }}</small>
            @endif
        </p>
    @endif

    @if($displayItems->isNotEmpty())
        <h3>Items in this Update</h3>
        <table cellpadding="8" cellspacing="0" border="1" style="border-collapse: collapse; width: 100%; max-width: 600px;">
            <thead>
                <tr>
                    <th align="left">Product</th>
                    <th align="right">Qty</th>
                    <th align="right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($displayItems as $item)
                    <tr>
                        <td>
                            {{ $item->product_name }}
                            @if($item->variant_label)
                                <br><small style="color: #666;">{{ $item->variant_label }}</small>
                            @endif
                        </td>
                        <td align="right">{{ $item->quantity }}</td>
                        <td align="right">${{ number_format($item->line_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if($order->user_id)
        <p style="margin-top: 20px;">
            <a href="{{ route('orders.show', $order) }}">View your order status</a>
        </p>
    @endif
</body>
</html>
