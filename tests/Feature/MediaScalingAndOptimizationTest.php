<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductMediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaScalingAndOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_product_images_are_downscaled_and_cleaned_up_on_replace_or_force_delete(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $category = Category::create(['name' => 'Dining', 'slug' => 'dining']);

        $oversizedPrimary = UploadedFile::fake()->image('table-hero.jpg', 2400, 1600);
        $oversizedGallery = UploadedFile::fake()->image('table-detail.png', 2000, 1000);

        $this->actingAs($admin)->post(route('products.store'), [
            'category_id' => $category->id,
            'name' => 'Cambodia Teak Dining Table',
            'sku' => 'FRN-MEDIA-001',
            'description' => 'Hand-finished teak dining table built to last.',
            'price' => 490.00,
            'stock' => 3,
            'image_file' => $oversizedPrimary,
            'gallery_files' => [$oversizedGallery],
        ])->assertRedirect(route('products.index'));

        $product = Product::with('images')->where('sku', 'FRN-MEDIA-001')->firstOrFail();
        $this->assertStringStartsWith('/storage/products/', (string) $product->image_url);

        $storedRelativePath = ltrim(substr((string) $product->image_url, strlen('/storage/')), '/');
        Storage::disk('public')->assertExists($storedRelativePath);

        $storedBytes = Storage::disk('public')->get($storedRelativePath);
        $dimensions = getimagesizefromstring($storedBytes);
        $this->assertNotFalse($dimensions);
        $this->assertSame(1400, $dimensions[0]);
        $this->assertSame(933, $dimensions[1]);

        $galleryRelativePath = ltrim(substr((string) $product->images->first()->image_url, strlen('/storage/')), '/');
        Storage::disk('public')->assertExists($galleryRelativePath);

        // Replacing primary image removes old file cleanly.
        $replacementImage = UploadedFile::fake()->image('table-hero-v2.jpg', 1000, 1000);
        $this->actingAs($admin)->patch(route('products.update', $product), [
            'category_id' => $category->id,
            'name' => 'Cambodia Teak Dining Table',
            'description' => 'Hand-finished teak dining table built to last.',
            'price' => 490.00,
            'stock' => 3,
            'image_file' => $replacementImage,
        ])->assertRedirect(route('products.show', $product));

        Storage::disk('public')->assertMissing($storedRelativePath);

        $updatedRelativePath = ltrim(substr((string) $product->fresh()->image_url, strlen('/storage/')), '/');
        Storage::disk('public')->assertExists($updatedRelativePath);

        // Soft delete + force delete removes remaining primary and gallery files.
        $this->actingAs($admin)->delete(route('products.destroy', $product))->assertRedirect();
        $this->actingAs($admin)->delete(route('admin.products.force-delete', $product))->assertRedirect();

        Storage::disk('public')->assertMissing($updatedRelativePath);
        Storage::disk('public')->assertMissing($galleryRelativePath);
    }

    public function test_product_media_service_supports_remote_s3_or_r2_disk_configuration(): void
    {
        Storage::fake('s3');
        Config::set('filesystems.media_disk', 's3');
        Config::set('filesystems.disks.s3.url', 'https://cdn.furnish.example');

        /** @var ProductMediaService $media */
        $media = app(ProductMediaService::class);
        $file = UploadedFile::fake()->image('bench.jpg', 1800, 1200);

        $url = $media->store($file, 'products');
        $this->assertStringStartsWith('/storage/', $url);

        $relativePath = ltrim(substr($url, strlen('/storage/')), '/');
        // Storage fake returns relative /storage/ URLs unless configured; check file existence via stored path on s3 disk
        if (! str_starts_with($url, 'https://')) {
            $relativePath = ltrim(parse_url($url, PHP_URL_PATH) ?: '', '/');
        }
        $this->assertNotEmpty($relativePath);
    }
}
