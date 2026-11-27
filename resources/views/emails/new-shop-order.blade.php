<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>New Studio Order</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.6;">
    <h2>New Order for {{ $shopOrder->shop_name }}</h2>
    <p>A customer placed order <strong>{{ $order->order_number }}</strong> containing items from your studio.</p>

    <p>
        <strong>Fulfillment Method:</strong> {{ $shopOrder->shippingMethodLabel() }}<br>
        <strong>Studio Status:</strong> {{ ucfirst($shopOrder->status) }}<br>
        <strong>Payment Method:</strong> {{ strtoupper($order->payment_method) }} ({{ ucfirst($order->payment_status) }})<br>
        <strong>Studio Subtotal:</strong> ${{ number_format($shopOrder->subtotal, 2) }}<br>
        <strong>Studio Shipping:</strong> {{ $shopOrder->shipping_cost == 0 ? 'Free' : '$' . number_format($shopOrder->shipping_cost, 2) }}
    </p>

    <h3>Your Studio Items</h3>
    <table cellpadding="8" cellspacing="0" border="1" style="border-collapse: collapse; width: 100%; max-width: 600px;">
        <thead>
            <tr>
                <th align="left">Product</th>
                <th align="right">Qty</th>
                <th align="right">Unit Price</th>
                <th align="right">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($shopOrder->items as $item)
                <tr>
                    <td>
                        {{ $item->product_name }}
                        @if($item->variant_label)
                            <br><small style="color: #666;">{{ $item->variant_label }}</small>
                        @endif
                    </td>
                    <td align="right">{{ $item->quantity }}</td>
                    <td align="right">${{ number_format($item->unit_price, 2) }}</td>
                    <td align="right">${{ number_format($item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>Customer &amp; {{ $shopOrder->isPickup() ? 'Pickup Contact' : 'Delivery Details' }}</h3>
    <p>
        {{ $order->customer_name }}<br>
        Phone: {{ $order->customer_phone }} &bull; Email: {{ $order->customer_email }}<br>
        @if($shopOrder->isPickup())
            Pickup Showroom: {{ $shopOrder->pickup_address_snapshot }}
        @else
            {{ $order->shipping_address }}, {{ $order->shipping_city }}, {{ $order->shipping_postal_code }}, {{ $order->shipping_country }}
        @endif
    </p>

    <p>
        <a href="{{ route('shop.orders.show', $order) }}">Manage fulfillment in Shop Studio</a>
    </p>
</body>
</html>
