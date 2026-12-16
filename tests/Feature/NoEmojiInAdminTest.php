<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Counter;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NoEmojiInAdminTest extends TestCase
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

    /**
     * Pictographic emoji and their numeric HTML entities.
     */
    private function pictographs(string $html): array
    {
        $found = [];

        // Literal code points.
        if (preg_match_all('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{2B00}-\x{2BFF}\x{1F000}-\x{1F2FF}]/u', $html, $m)) {
            foreach ($m[0] as $char) {
                $found[] = $char;
            }
        }

        // Numeric entities in the astral planes.
        if (preg_match_all('/&#(\d{5,7});/', $html, $m)) {
            foreach ($m[1] as $code) {
                $cp = (int) $code;
                if ($cp >= 0x1F000) {
                    $found[] = '&#'.$code.';';
                }
            }
        }

        return $found;
    }

    #[DataProvider('adminPageProvider')]
    public function test_admin_pages_contain_no_pictographic_emoji(string $path): void
    {
        $content = $this->actingAs($this->admin())->get($path)->assertOk()->getContent();

        $this->assertSame(
            [],
            $this->pictographs($content),
            'Pictographic emoji found on '.$path
        );
    }

    public function test_dashboard_icons_are_inline_svg_not_emoji(): void
    {
        $this->seedIconSections();
        $content = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        // All four showcase KPI cards render a .kpi-icon container (3 inline SVGs + ASCII '$'),
        // with zero pictographic emoji anywhere in the document.
        $this->assertSame(4, substr_count($content, 'class="kpi-icon"'), 'Four KPI icon containers expected.');
        $this->assertGreaterThanOrEqual(
            3,
            preg_match_all('/class="kpi-icon"[^>]*>\s*<svg\b/', $content),
            'At least three KPI icons should be inline SVGs.'
        );
        $this->assertSame([], $this->pictographs($content), 'Dashboard must not contain pictographic emoji.');
    }

    /**
     * Popular Items is conditional, so the icon assertions need the rows that
     * make it render. Counters and Wallet System render unconditionally.
     */
    private function seedIconSections(): void
    {
        $category = Category::create(['name' => 'Mains']);
        $item = MenuItem::create([
            'category_id' => $category->id,
            'name' => 'Signature Bowl',
            'price' => 2800,
            'is_available' => true,
        ]);

        Counter::create(['name' => 'Grill', 'slug' => 'grill', 'status' => 'active']);

        $order = Order::create([
            'user_id' => $this->admin()->id,
            'total_amount' => 2800,
            'status' => 'completed',
        ]);
        $order->items()->create(['menu_item_id' => $item->id, 'quantity' => 1, 'price' => 2800]);
    }

    public function test_icons_inherit_current_colour(): void
    {
        $content = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        // Chart data marks legitimately use literal colours; UI icons must not.
        $markup = preg_replace('/<svg[^>]*>.*?<\/svg>/s', '', $content);

        $this->assertStringNotContainsString('fill="#', $markup);
        $this->assertStringContainsString('stroke="currentColor"', $content);
    }

    public function test_arrows_and_ticks_are_svg_not_glyphs(): void
    {
        $content = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        $this->assertStringNotContainsString('View all →', $content);
        $this->assertStringNotContainsString('View →', $content);
        $this->assertStringNotContainsString('Manage →', $content);
        $this->assertStringNotContainsString('>✓<', $content);
    }

    public function test_keyboard_hints_stay_as_text(): void
    {
        $content = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        // These are keyboard-capability labels, not decoration — keep them literal.
        $this->assertStringContainsString('↑↓ navigate', $content);
        $this->assertStringContainsString('↵ select', $content);
    }

    public function test_stat_icon_svgs_are_no_longer_hidden(): void
    {
        // The rule lives in the stylesheet now rather than an inline block.
        $css = (string) file_get_contents(resource_path('css/crystal.css'));

        $this->assertStringNotContainsString('.stat-icon svg { display: none; }', $css);
        $this->assertMatchesRegularExpression('/\.stat-icon svg\s*\{[^}]*width: 18px;/', $css);
    }

    public function test_brand_mark_is_svg(): void
    {
        $content = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('class="brand-mark"', $content);
        $this->assertMatchesRegularExpression(
            '/<a href="[^"]*" class="brand-mark"[^>]*>\s*<svg/',
            $content
        );
    }
}
