<?php

namespace App\Http\Requests;

use App\Models\Order;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Determine whether every selected fulfillment option uses local showroom pickup.
     */
    public function isPickupOnly(): bool
    {
        $shopShipping = $this->input('shop_shipping');

        if (is_array($shopShipping) && ! empty($shopShipping)) {
            return collect($shopShipping)->every(
                fn ($method): bool => $method === Order::SHIPPING_PICKUP
            );
        }

        return $this->input('shipping_method') === Order::SHIPPING_PICKUP;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $addressPresence = $this->isPickupOnly() ? 'nullable' : 'required';

        return [
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => [$addressPresence, 'string', 'max:255'],
            'shipping_city' => [$addressPresence, 'string', 'max:100'],
            'shipping_postal_code' => [$addressPresence, 'string', 'max:30'],
            'shipping_country' => [$addressPresence, 'string', 'max:100'],
            'shipping_method' => [
                'required_without:shop_shipping',
                'nullable',
                Rule::in([
                    Order::SHIPPING_STANDARD,
                    Order::SHIPPING_EXPRESS,
                    Order::SHIPPING_PICKUP,
                    Order::SHIPPING_MIXED,
                ]),
            ],
            'shop_shipping' => ['nullable', 'array'],
            'shop_shipping.*' => [
                'required',
                Rule::in([
                    Order::SHIPPING_STANDARD,
                    Order::SHIPPING_EXPRESS,
                    Order::SHIPPING_PICKUP,
                ]),
            ],
            'pickup_shop_id' => ['nullable', 'integer', 'exists:shops,id'],
            'payment_method' => [
                'required',
                Rule::in([
                    Order::PAYMENT_METHOD_COD,
                    Order::PAYMENT_METHOD_CARD,
                ]),
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
