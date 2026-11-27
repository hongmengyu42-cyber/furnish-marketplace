<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_browse_public_product_catalog_and_details(): void
    {
        $product = Product::factory()->create([
            'name' => 'Nordic Oak Lounge Chair',
        ]);

        $indexResponse = $this->get(route('products.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Nordic Oak Lounge Chair');
        $indexResponse->assertDontSee('Create New Product');

        $showResponse = $this->get(route('products.show', $product));
        $showResponse->assertOk();
        $showResponse->assertSee('Nordic Oak Lounge Chair');
        $showResponse->assertDontSee('Edit Product');
        $showResponse->assertDontSee('Delete Product');
    }

    public function test_guests_are_redirected_to_login_for_product_management_routes(): void
    {
        $product = Product::factory()->create();

        $this->get(route('products.create'))->assertRedirect(route('login'));
        $this->post(route('products.store'), [])->assertRedirect(route('login'));
        $this->get(route('products.edit', $product))->assertRedirect(route('login'));
        $this->put(route('products.update', $product), [])->assertRedirect(route('login'));
        $this->delete(route('products.destroy', $product))->assertRedirect(route('login'));
    }

    public function test_customers_cannot_create_edit_or_delete_products(): void
    {
        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $product = Product::factory()->create();

        $this->actingAs($customer)
            ->get(route('products.index'))
            ->assertOk()
            ->assertDontSee('Create New Product');

        $this->actingAs($customer)
            ->get(route('products.create'))
            ->assertForbidden();

        $this->actingAs($customer)
            ->post(route('products.store'), [
                'name' => 'Unauthorized Sofa',
                'description' => 'Should not be created',
                'price' => 199.99,
            ])
            ->assertForbidden();

        $this->actingAs($customer)
            ->get(route('products.edit', $product))
            ->assertForbidden();

        $this->actingAs($customer)
            ->put(route('products.update', $product), [
                'name' => 'Hacked Name',
                'description' => 'Hacked description',
                'price' => 1.00,
            ])
            ->assertForbidden();

        $this->actingAs($customer)
            ->delete(route('products.destroy', $product))
            ->assertForbidden();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => $product->name,
            'deleted_at' => null,
        ]);
    }

    public function test_admin_can_create_update_and_soft_delete_products_with_image_cleanup(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('products.create'))
            ->assertOk();

        $firstImage = UploadedFile::fake()->image('sofa.jpg');

        $storeResponse = $this->actingAs($admin)->post(route('products.store'), [
            'name' => 'Velvet Accent Sofa',
            'description' => 'Plush velvet seating for modern living spaces.',
            'price' => 499.50,
            'stock' => 5,
            'image_file' => $firstImage,
        ]);

        $storeResponse->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Velvet Accent Sofa')->firstOrFail();
        $firstRelativePath = substr($product->image_url, strlen('/storage/'));
        Storage::disk('public')->assertExists($firstRelativePath);

        $secondImage = UploadedFile::fake()->image('sofa-updated.jpg');

        $updateResponse = $this->actingAs($admin)->put(route('products.update', $product), [
            'name' => 'Velvet Accent Sofa Pro',
            'description' => 'Updated description.',
            'price' => 549.00,
            'stock' => 8,
            'image_url' => $product->image_url,
            'image_file' => $secondImage,
        ]);

        $updateResponse->assertRedirect(route('products.show', $product));

        $product->refresh();
        $this->assertSame('Velvet Accent Sofa Pro', $product->name);
        $secondRelativePath = substr($product->image_url, strlen('/storage/'));
        Storage::disk('public')->assertMissing($firstRelativePath);
        Storage::disk('public')->assertExists($secondRelativePath);

        $deleteResponse = $this->actingAs($admin)->delete(route('products.destroy', $product));
        $deleteResponse->assertRedirect(route('products.index'));

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }
}
