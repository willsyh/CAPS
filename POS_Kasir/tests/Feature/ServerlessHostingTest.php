<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductImage;
use App\Services\QrisPaymentSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * Behaviour the app relies on when hosted without a persistent disk, a queue
 * worker or a per-minute cron.
 */
class ServerlessHostingTest extends TestCase
{
    use RefreshDatabase;

    private function upload(User $admin, array $extra = []): Product
    {
        $this->actingAs($admin)->post('/api/owner/products', $extra + [
            'category_id' => Category::first()?->id ?? Category::factory()->makanan()->create()->id,
            'name' => 'Soto Ayam',
            'price' => 15000,
            'stock' => 10,
            'photo' => UploadedFile::fake()->image('soto.jpg', 1200, 600),
        ])->assertSuccessful();

        return Product::where('name', 'Soto Ayam')->firstOrFail();
    }

    public function test_photos_are_stored_and_served_from_the_database(): void
    {
        config(['filesystems.product_images' => 'database']);
        Storage::fake('public');

        $product = $this->upload(User::factory()->create(['role' => 'admin']));
        $url = ProductImage::url($product->image);

        $this->assertStringStartsWith('/api/menu-photos/', $url);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame([], $response->headers->getCookies());
        $this->assertSame(900, getimagesizefromstring($response->getContent())[0]);
    }

    public function test_replacing_and_deleting_a_product_cleans_up_database_photos(): void
    {
        config(['filesystems.product_images' => 'database']);
        $admin = User::factory()->create(['role' => 'admin']);

        $product = $this->upload($admin);
        $first = $product->image;
        $second = $this->upload($admin, ['id' => $product->id])->image;

        $this->assertNotSame($first, $second);
        $this->assertSame([$second], DB::table('menu_photos')->pluck('path')->all());

        $this->actingAs($admin)->deleteJson("/api/owner/products/{$product->id}")->assertOk();
        $this->assertDatabaseCount('menu_photos', 0);
    }

    public function test_unknown_photo_is_a_404(): void
    {
        $this->get('/api/menu-photos/tidakada.jpg')->assertNotFound();
    }

    public function test_dashboard_polling_syncs_qris_once_per_interval(): void
    {
        config(['qris.sync_on_poll' => true]);
        $this->mock(QrisPaymentSyncService::class)->shouldReceive('syncPending')->once();
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->getJson('/api/owner/orders')->assertOk();
        $this->getJson('/api/owner/orders')->assertOk();
    }

    public function test_polling_survives_a_gateway_failure(): void
    {
        config(['qris.sync_on_poll' => true]);
        $this->mock(QrisPaymentSyncService::class)->shouldReceive('syncPending')->andThrow(new RuntimeException('down'));

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->getJson('/api/owner/orders')->assertOk();
    }

    public function test_polling_does_not_sync_by_default(): void
    {
        $this->mock(QrisPaymentSyncService::class)->shouldNotReceive('syncPending');

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->getJson('/api/owner/orders')->assertOk();
    }

    public function test_demo_login_is_hidden_in_production(): void
    {
        $this->get('/login')->assertSee('quickLogin', false);

        $this->app['env'] = 'production';

        $this->get('/login')->assertOk()
            ->assertDontSee('quickLogin', false)
            ->assertDontSee('password123', false);
    }

    public function test_login_attempts_are_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/login', ['username' => 'x', 'password' => 'y']);
        }

        $this->postJson('/login', ['username' => 'x', 'password' => 'y'])->assertTooManyRequests();
    }
}
