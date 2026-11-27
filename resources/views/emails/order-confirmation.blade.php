<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Confirmation</title>
</head>
<body style="font-family: Arial, sans-serif; color: #222; line-height: 1.6;">
    <h2>Thank you for your order, {{ $order->customer_name }}!</h2>
    <p>Your order <strong>{{ $order->order_number }}</strong> has been received.</p>

    <p>
        <strong>Order Status:</strong> {{ ucfirst($order->status) }}<br>
        <strong>Fulfillment Method:</strong> {{ $order->shippingMethodLabel() }}<br>
        @if($order->pickup_address_snapshot)
            <strong>Pickup Showroom:</strong> {{ $order->pickup_address_snapshot }}<br>
        @endif
        <strong>Payment Method:</strong> {{ strtoupper($order->payment_method) }}<br>
        <strong>Payment Status:</strong> {{ ucfirst($order->payment_status) }}
    </p>

    @if($order->shopOrders->isNotEmpty())
        <h3>Studio Fulfillment Details</h3>
        <ul>
            @foreach($order->shopOrders as $shopOrder)
                <li>
                    <strong>{{ $shopOrder->shop_name }}</strong> — {{ $shopOrder->shippingMethodLabel() }}
                    ({{ $shopOrder->shipping_cost == 0 ? 'Free' : '$' . number_format($shopOrder->shipping_cost, 2) }})
                    @if($shopOrder->pickup_address_snapshot)
                        <br><small style="color: #666;">{{ $shopOrder->pickup_address_snapshot }}</small>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    <h3>Items Ordered</h3>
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
            @foreach($order->items as $item)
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

    <p>
        <strong>Subtotal:</strong> ${{ number_format($order->subtotal, 2) }}<br>
        @if((float) $order->discount_amount > 0)
            <strong>Discount ({{ $order->coupon_code }}):</strong> -${{ number_format($order->discount_amount, 2) }}<br>
        @endif
        <strong>Shipping:</strong> ${{ number_format($order->shipping_cost, 2) }}<br>
        <strong>Tax:</strong> ${{ number_format($order->tax_amount, 2) }}<br>
        <strong>Total:</strong> ${{ number_format($order->total, 2) }}
    </p>

    <h3>Shipping Address</h3>
    <p>
        {{ $order->customer_name }}<br>
        {{ $order->shipping_address }}<br>
        {{ $order->shipping_city }}, {{ $order->shipping_postal_code }}<br>
        {{ $order->shipping_country }}<br>
        Phone: {{ $order->customer_phone }}
    </p>
</body>
</html>
