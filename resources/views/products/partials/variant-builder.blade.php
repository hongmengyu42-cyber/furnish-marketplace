@php
  $oldVariants = old('variants');
  $rows = is_array($oldVariants)
      ? collect($oldVariants)->values()->all()
      : $variants->map(fn ($v) => [
          'id' => $v->id,
          'sku' => $v->sku,
          'color' => $v->color,
          'size' => $v->size,
          'price_adjustment' => $v->price_adjustment,
          'stock' => $v->stock,
          'is_active' => $v->is_active,
      ])->values()->all();
@endphp

<div class="col-12 mt-4">
  <input type="hidden" name="variants_submitted" value="1">
  <div class="border p-3 bg-body-tertiary">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
      <div>
        <h3 class="h6 mb-1">Color / Size Variants (Optional)</h3>
        <p class="text-muted small mb-0">Leave empty for single-stock products, or add options with individual SKU, price delta, and stock.</p>
      </div>
      <button type="button" id="add-variant-btn" class="btn btn-outline-dark btn-sm">+ Add Variant</button>
    </div>

    <div class="table-responsive">
      <table class="table table-sm align-middle mb-0" id="variants-table">
        <thead>
          <tr>
            <th>Color</th>
            <th>Size</th>
            <th>SKU</th>
            <th style="width: 120px;">Price Delta ($)</th>
            <th style="width: 95px;">Stock</th>
            <th class="text-center">Active</th>
            <th></th>
          </tr>
        </thead>
        <tbody id="variants-tbody">
          @foreach($rows as $idx => $row)
            <tr class="variant-row">
              <td>
                <input type="hidden" name="variants[{{ $idx }}][id]" value="{{ $row['id'] ?? '' }}">
                <input type="text" name="variants[{{ $idx }}][color]" value="{{ $row['color'] ?? '' }}" class="form-control form-control-sm" placeholder="Gray">
              </td>
              <td>
                <input type="text" name="variants[{{ $idx }}][size]" value="{{ $row['size'] ?? '' }}" class="form-control form-control-sm" placeholder="Large">
              </td>
              <td>
                <input type="text" name="variants[{{ $idx }}][sku]" value="{{ $row['sku'] ?? '' }}" class="form-control form-control-sm" placeholder="SKU-VAR-1">
              </td>
              <td>
                <input type="number" step="0.01" name="variants[{{ $idx }}][price_adjustment]" value="{{ $row['price_adjustment'] ?? '0' }}" class="form-control form-control-sm">
              </td>
              <td>
                <input type="number" min="0" name="variants[{{ $idx }}][stock]" value="{{ $row['stock'] ?? 0 }}" class="form-control form-control-sm" required>
              </td>
              <td class="text-center">
                <input type="hidden" name="variants[{{ $idx }}][is_active]" value="0">
                <input type="checkbox" name="variants[{{ $idx }}][is_active]" value="1" class="form-check-input" {{ ($row['is_active'] ?? true) ? 'checked' : '' }}>
              </td>
              <td class="text-end">
                <button type="button" class="btn btn-outline-danger btn-sm remove-variant-btn">&times;</button>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
</div>

<template id="variant-row-template">
  <tr class="variant-row">
    <td>
      <input type="hidden" name="variants[__INDEX__][id]" value="">
      <input type="text" name="variants[__INDEX__][color]" class="form-control form-control-sm" placeholder="Gray">
    </td>
    <td>
      <input type="text" name="variants[__INDEX__][size]" class="form-control form-control-sm" placeholder="Large">
    </td>
    <td>
      <input type="text" name="variants[__INDEX__][sku]" class="form-control form-control-sm" placeholder="SKU-VAR">
    </td>
    <td>
      <input type="number" step="0.01" name="variants[__INDEX__][price_adjustment]" value="0" class="form-control form-control-sm">
    </td>
    <td>
      <input type="number" min="0" name="variants[__INDEX__][stock]" value="5" class="form-control form-control-sm" required>
    </td>
    <td class="text-center">
      <input type="hidden" name="variants[__INDEX__][is_active]" value="0">
      <input type="checkbox" name="variants[__INDEX__][is_active]" value="1" class="form-check-input" checked>
    </td>
    <td class="text-end">
      <button type="button" class="btn btn-outline-danger btn-sm remove-variant-btn">&times;</button>
    </td>
  </tr>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const tbody = document.getElementById('variants-tbody');
  const addBtn = document.getElementById('add-variant-btn');
  const template = document.getElementById('variant-row-template');
  if (!tbody || !addBtn || !template) return;

  let nextIdx = tbody.querySelectorAll('.variant-row').length;

  addBtn.addEventListener('click', function () {
    const html = template.innerHTML.replace(/__INDEX__/g, String(nextIdx++));
    tbody.insertAdjacentHTML('beforeend', html);
  });

  tbody.addEventListener('click', function (e) {
    const removeBtn = e.target.closest('.remove-variant-btn');
    if (removeBtn) {
      removeBtn.closest('.variant-row')?.remove();
    }
  });
});
</script>
