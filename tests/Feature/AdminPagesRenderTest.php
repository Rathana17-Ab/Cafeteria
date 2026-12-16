<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminPagesRenderTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function adminPageProvider(): array
    {
        return [
            'dashboard' => ['/admin'],
            'categories index' => ['/admin/categories'],
            'categories create' => ['/admin/categories/create'],
            'menu items index' => ['/admin/menu-items'],
            'menu items create' => ['/admin/menu-items/create'],
            'orders index' => ['/admin/orders'],
            'counters index' => ['/admin/counters'],
            'counters create' => ['/admin/counters/create'],
            'users index' => ['/admin/users'],
        ];
    }

    #[DataProvider('adminPageProvider')]
    public function test_admin_page_renders_on_empty_database(string $path): void
    {
        $this->actingAs($this->admin())
            ->get($path)
            ->assertOk();
    }

    #[DataProvider('adminPageProvider')]
    public function test_admin_page_renders_with_full_data(string $path): void
    {
        $this->seedFixture();

        $this->actingAs($this->admin())
            ->get($path)
            ->assertOk();
    }

    public function test_detail_pages_render(): void
    {
        $this->actingAs($this->admin());
        $this->seedFixture();

        $category = Category::first();
        $menuItem = MenuItem::first();
        $counter = Counter::first();
        $order = Order::first();
        $user = User::where('email', 'cust@example.com')->first();

        foreach ([
            "/admin/categories/{$category->id}/edit",
            "/admin/menu-items/{$menuItem->id}/edit",
            "/admin/counters/{$counter->id}",
            "/admin/counters/{$counter->id}/edit",
            "/admin/orders/{$order->id}",
            "/admin/users/{$user->id}",
        ] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_admin_layout_renders_custom_design_system_classes(): void
    {
        $this->actingAs($this->admin());

        $content = $this->get('/admin')->assertOk()->getContent()
            // The design system moved out of an orphaned layout into
            // resources/css, so the rules are asserted where they now live.
            .(string) file_get_contents(resource_path('css/crystal.css'));

        foreach ([
            '--cafe-forest',
            '.welcome-banner',
            '.stat-card',
            '.cafe-card',
            '.chart-bar',
            '.quick-action',
            '.popular-item',
            '.category-chip',
            '.btn-cafe-outline',
            '.section-heading',
            '.animate-in',
        ] as $needle) {
            $this->assertStringContainsString($needle, $content, "Missing design-system CSS: {$needle}");
        }
    }

    public function test_command_palette_escapes_user_input(): void
    {
        $this->actingAs($this->admin());

        $content = $this->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('const esc = s => String(s)', $content);
        $this->assertStringNotContainsString(
            'submitCurrentSearch(\'',
            $content,
            'Palette must not interpolate raw input into an inline onclick handler.'
        );
    }

    public function test_orders_index_renders_item_counts(): void
    {
        $this->actingAs($this->admin());
        $this->seedFixture();

        $this->get('/admin/orders')->assertOk()->assertSee('item(s)', false);
    }

    private function seedFixture(): void
    {
        $category = Category::create(['name' => 'Mains']);
        $counter = Counter::create(['name' => 'Grill', 'slug' => 'grill', 'status' => 'active']);
        $item = MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Truffle Risotto',
            'price' => 2800,
            'is_available' => true,
        ]);

        $customer = User::factory()->create([
            'email_verified_at' => now(),
            'name' => 'Cust Omer',
            'email' => 'cust@example.com',
        ]);
        Wallet::create(['user_id' => $customer->id, 'balance' => 25000]);

        $order = Order::create([
            'user_id' => $customer->id,
            'counter_id' => $counter->id,
            'total_amount' => 5600,
            'status' => 'completed',
        ]);

        $order->items()->create(['menu_item_id' => $item->id, 'quantity' => 2, 'price' => 2800]);
    }
}
