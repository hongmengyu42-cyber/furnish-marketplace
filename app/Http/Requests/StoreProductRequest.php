<?php

namespace App\Http\Requests;

use App\Models\Product;
use App\Models\ProductVariant;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Product::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('variants') || ! is_array($this->input('variants'))) {
            return;
        }

        $cleaned = [];
        foreach ($this->input('variants') as $row) {
            if (! is_array($row)) {
                continue;
            }

            $color = trim((string) ($row['color'] ?? ''));
            $size = trim((string) ($row['size'] ?? ''));
            $sku = trim((string) ($row['sku'] ?? ''));

            if ($color === '' && $size === '' && $sku === '') {
                continue;
            }

            $cleaned[] = [
                'id' => ! empty($row['id']) ? (int) $row['id'] : null,
                'sku' => $sku !== '' ? $sku : null,
                'color' => $color !== '' ? $color : null,
                'size' => $size !== '' ? $size : null,
                'price_adjustment' => ($row['price_adjustment'] ?? '') !== '' ? $row['price_adjustment'] : 0,
                'stock' => ($row['stock'] ?? '') !== '' ? $row['stock'] : 0,
                'is_active' => array_key_exists('is_active', $row) ? filter_var($row['is_active'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false : true,
            ];
        }

        $this->merge(['variants' => array_values($cleaned)]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $product = $this->route('product');
        $productId = $product instanceof Product ? $product->id : null;

        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'shop_id' => ['nullable', 'integer', 'exists:shops,id'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:64', Rule::unique('products', 'sku')->ignore($productId)],
            'description' => ['required', 'string'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'color' => ['nullable', 'string', 'max:50'],
            'material' => ['nullable', 'string', 'max:100'],
            'dimensions' => ['nullable', 'string', 'max:100'],
            'is_featured' => ['nullable', 'boolean'],
            'variants_submitted' => ['nullable', 'boolean'],
            'variants' => ['nullable', 'array', 'max:30'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.sku' => ['nullable', 'string', 'max:64', 'distinct'],
            'variants.*.color' => ['nullable', 'string', 'max:50', 'required_without:variants.*.size'],
            'variants.*.size' => ['nullable', 'string', 'max:50', 'required_without:variants.*.color'],
            'variants.*.price_adjustment' => ['nullable', 'numeric', 'min:-999999.99', 'max:999999.99'],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:100000'],
            'variants.*.is_active' => ['nullable', 'boolean'],
            'image_url' => [
                'nullable',
                'string',
                'max:2048',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $isValidUrl = filter_var($value, FILTER_VALIDATE_URL) !== false;
                    $isLocalAsset = str_starts_with((string) $value, '/storage/')
                        || str_starts_with((string) $value, '/assets/');

                    if (! $isValidUrl && ! $isLocalAsset) {
                        $fail('The image URL must be a valid URL or local asset path.');
                    }
                },
            ],
            'image_file' => ['nullable', 'image', 'max:5120'],
            'gallery_files' => ['nullable', 'array', 'max:6'],
            'gallery_files.*' => ['image', 'max:5120'],
            'remove_gallery_ids' => ['nullable', 'array'],
            'remove_gallery_ids.*' => ['integer', 'exists:product_images,id'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $variants = $this->input('variants');
                if (! is_array($variants)) {
                    return;
                }

                $product = $this->route('product');
                $productId = $product instanceof Product ? $product->id : null;
                $basePrice = (float) $this->input('price', 0);

                $ownedVariantIds = $productId
                    ? ProductVariant::where('product_id', $productId)->pluck('id')->all()
                    : [];

                foreach ($variants as $index => $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    $adjustment = (float) ($row['price_adjustment'] ?? 0);
                    if ($basePrice + $adjustment < 0) {
                        $validator->errors()->add(
                            "variants.{$index}.price_adjustment",
                            'Variant price adjustment cannot bring the final price below $0.00.'
                        );
                    }

                    $sku = $row['sku'] ?? null;
                    if ($sku) {
                        $rowId = isset($row['id']) && in_array((int) $row['id'], $ownedVariantIds, true)
                            ? (int) $row['id']
                            : null;

                        $skuExists = ProductVariant::where('sku', $sku)
                            ->when($rowId !== null, fn ($q) => $q->where('id', '!=', $rowId))
                            ->exists();

                        if ($skuExists) {
                            $validator->errors()->add(
                                "variants.{$index}.sku",
                                "The variant SKU '{$sku}' has already been taken."
                            );
                        }
                    }
                }
            },
        ];
    }
}
