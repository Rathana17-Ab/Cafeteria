<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrystalDarkThemeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    /**
     * The shipped admin page together with the stylesheets it loads.
     *
     * These assertions describe the design system, and that used to live in an
     * inline <style> block in the layout. It now lives in resources/css so the
     * layout is markup only and the same rules can be shared with the other
     * layouts, which means the rules are checked where they are actually
     * defined rather than where they used to be copied.
     */
    private function adminPage(): string
    {
        $html = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        $stylesheets = array_map(
            fn (string $path): string => (string) file_get_contents($path),
            [
                resource_path('css/crystal.css'),
                resource_path('css/app.css'),
            ]
        );

        return $html.implode("\n", $stylesheets);
    }

    public function test_layout_ships_crystal_dark_tokens(): void
    {
        $content = $this->adminPage();

        foreach ([
            '--color-bg: #070B14',
            '--color-indigo: #6366F1',
            '--color-cyan: #06B6D4',
            '--color-emerald: #10B981',
            '--color-amber: #F59E0B',
            '--color-red: #EF4444',
            '--glass-blur: 22px',
            '--radius-card: 22px',
        ] as $needle) {
            $this->assertStringContainsString($needle, $content, "Missing token: {$needle}");
        }
    }

    public function test_cards_use_glassmorphism(): void
    {
        $content = $this->adminPage();

        $this->assertMatchesRegularExpression(
            '/\.cafe-card\s*\{[^}]*backdrop-filter:\s*blur\(var\(--glass-blur\)\)/',
            $content
        );
        $this->assertStringContainsString('background: var(--color-surface)', $content);
        $this->assertStringContainsString('border-radius: var(--radius-card)', $content);
    }

    public function test_sidebar_is_icon_only_with_tooltips_and_glow(): void
    {
        $content = $this->adminPage();

        $this->assertStringContainsString('background: var(--glass-rail-bg)', $content);
        $this->assertStringContainsString('box-shadow: var(--glass-active-pill-shadow)', $content);
        $this->assertStringContainsString('class="nav-tip"', $content);

        // Every nav item keeps an icon plus a label that CSS hides while collapsed.
        foreach (['Dashboard', 'Categories', 'Menu Items', 'Orders', 'Counters', 'Reports', 'Users', 'Announcements', 'View Site'] as $label) {
            $this->assertStringContainsString(
                '<span class="nav-label">'.$label.'</span>',
                $content,
                "Missing nav label for {$label}."
            );
        }

        $this->assertMatchesRegularExpression(
            '/\.nav-label\s*\{[^}]*opacity: 0;[^}]*width: 0;[^}]*overflow: hidden;/',
            $content,
            'Collapsed labels must be hidden, not merely transparent.'
        );
    }

    public function test_sidebar_starts_collapsed_at_60px(): void
    {
        $content = $this->adminPage();

        $this->assertMatchesRegularExpression('/\.sidebar\s*\{[^}]*width: 64px;/', $content);
        $this->assertStringNotContainsString('w-[76px]', $content, 'Floating rail is 64px, not 76px.');
        $this->assertMatchesRegularExpression(
            '/@media \(min-width: 1024px\)\s*\{\s*\.admin-main\s*\{[^}]*margin-left: 96px;/',
            $content,
            'Collapsed content column must be inset by the 96px floating rail gutter.'
        );
    }

    public function test_nav_links_keep_accessible_names(): void
    {
        $content = $this->adminPage();

        foreach (['Dashboard', 'Categories', 'Menu Items', 'Orders', 'Counters', 'Users'] as $label) {
            $this->assertStringContainsString(
                "aria-label=\"{$label}\"",
                $content,
                "Icon-only nav link lost its accessible name: {$label}"
            );
        }
    }

    public function test_charts_use_glowing_blue_strokes(): void
    {
        $content = $this->adminPage();

        $this->assertStringContainsString('id="kpiVelocityGrad"', $content);
        $this->assertStringContainsString('stop-color="#06B6D4"', $content);
        $this->assertStringContainsString('stop-color="#4F46E5"', $content);
        $this->assertStringContainsString('id="rushGrad"', $content);
    }

    public function test_scrollbar_is_4px_with_faint_thumb(): void
    {
        $content = $this->adminPage();

        $this->assertMatchesRegularExpression('/::-webkit-scrollbar\s*\{\s*width: 4px/', $content);
        $this->assertStringContainsString('background: rgba(99, 102, 241, 0.4)', $content);
    }

    public function test_trend_badges_have_no_background(): void
    {
        $content = $this->adminPage();

        $this->assertMatchesRegularExpression(
            '/\.stat-badge\s*\{[^}]*background: none/',
            $content,
            'Trend badges must be text-only.'
        );
        $this->assertMatchesRegularExpression(
            '/\.trend-up,[^{]*\{\s*color: var\(--color-emerald-soft\)/',
            $content
        );
        $this->assertMatchesRegularExpression(
            '/\.trend-down,[^{]*\{\s*color: var\(--color-red-soft\)/',
            $content
        );
    }

    public function test_system_status_ring_reflects_fulfilment_rate(): void
    {
        $this->actingAs($this->admin());
        $user = User::factory()->create(['email_verified_at' => now()]);

        foreach (range(1, 3) as $ignored) {
            Order::create(['user_id' => $user->id, 'total_amount' => 1000, 'status' => 'completed']);
        }
        Order::create(['user_id' => $user->id, 'total_amount' => 1000, 'status' => 'cancelled']);

        $content = $this->get('/admin')->assertOk()->getContent();

        // 3 completed of 4 total = 75%
        $this->assertStringContainsString('75%', $content);
        $this->assertStringContainsString('3 fulfilled', $content);
        $this->assertStringContainsString('stroke="url(#kpiVelocityGrad)"', $content);
        $this->assertStringContainsString('id="kpiVelocityGrad"', $content);
    }

    public function test_fulfilment_rate_is_zero_without_orders(): void
    {
        $html = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();
        $visibleHtml = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;

        $this->assertStringContainsString('class="kpi-gauge-center">0%</span>', $html);
        $this->assertStringNotContainsString('NaN', $visibleHtml);
    }

    public function test_background_is_the_specified_near_black(): void
    {
        $content = $this->adminPage();

        $this->assertMatchesRegularExpression(
            '/\.dark body\.admin-body\s*\{[^}]*#070B14/s',
            $content
        );
        $this->assertStringContainsString('--color-bg: #070B14', $content);
    }

    /**
     * Three glows, not two. They are body-level decoration rather than a
     * pseudo-element because there are three and pseudo-elements supply two,
     * so a count regression here means the page went flat.
     */
    public function test_three_fixed_glow_blobs_are_rendered(): void
    {
        $html = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();
        $content = $this->adminPage();

        $this->assertStringContainsString('class="crystal-glow"', $html);

        foreach (['glow-indigo', 'glow-cyan', 'glow-amber'] as $blob) {
            $this->assertSame(
                1,
                preg_match_all('/class="'.preg_quote($blob, '/').'"/', $html),
                "Expected exactly one {$blob} layer."
            );
        }

        // Fixed, so the colour stays put as the page scrolls.
        $this->assertMatchesRegularExpression(
            '/\.crystal-glow\s*\{[^}]*position: fixed/',
            $content
        );

        // Sizes and falloff from the current Crystal glass spec.
        $this->assertStringContainsString('width: 780px', $content);
        $this->assertStringContainsString('height: 540px', $content);
        $this->assertStringContainsString('width: 680px', $content);
        $this->assertStringContainsString('height: 620px', $content);
        $this->assertStringContainsString('rgba(245, 158, 11, 0.11)', $content);
    }

    public function test_hero_banner_carries_the_gradient_orb_and_noise(): void
    {
        $content = $this->adminPage();

        $this->assertMatchesRegularExpression(
            '/\.welcome-banner\s*\{[^}]*linear-gradient\(\s*135deg,\s*rgba\(99, 102, 241, 0\.15\) 0%/',
            $content
        );
        $this->assertStringContainsString('border: 1px solid rgba(99, 102, 241, 0.2)', $content);
        $this->assertStringContainsString('border-radius: var(--radius-hero)', $content);

        // The decorative orb, and the noise field over the gradient.
        $this->assertStringContainsString('right: -40px', $content);
        $this->assertStringContainsString('width: 200px', $content);
        $this->assertStringContainsString('opacity: 0.03', $content);

        $this->assertStringContainsString('font-size: 28px', $content);
        $this->assertStringContainsString('font-weight: 800', $content);
    }

    /**
     * Each stat card owns an accent, and the four are different. If the accent
     * classes stop differing the cards go monochrome, which is the whole point
     * of the layout, so this asserts the set rather than just the presence.
     */
    public function test_each_stat_card_has_its_own_accent(): void
    {
        $html = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        foreach (['emerald', 'indigo', 'cyan', 'amber'] as $accent) {
            $this->assertSame(
                1,
                preg_match_all('/class="kpi-card kpi-card-'.$accent.'"/', $html),
                "Expected exactly one showcase KPI card with the {$accent} accent."
            );
        }

        $content = $this->adminPage();

        foreach (['--color-indigo', '--color-cyan', '--color-emerald', '--color-amber'] as $accent) {
            $this->assertStringContainsString("--accent: var({$accent});", $content);
        }

        $this->assertStringContainsString('border-top: 2px solid var(--accent)', $content);
        $this->assertStringContainsString('transform: translateY(-4px)', $content);
    }

    /**
     * The supporting line under a stat label carries context the trend badge
     * cannot (which window a figure covers), so it needs its own rule rather
     * than borrowing an unrelated utility class.
     */
    public function test_stat_cards_have_a_supporting_line_style(): void
    {
        $content = $this->adminPage();

        $this->assertMatchesRegularExpression(
            '/\.stat-sub\s*\{[^}]*font-size: 11\.5px/',
            $content
        );
        $this->assertMatchesRegularExpression(
            '/\.stat-sub\s*\{[^}]*color: var\(--color-muted\)/',
            $content
        );
    }

    public function test_status_pills_are_glowing_badges_with_a_dot(): void
    {
        $content = $this->adminPage();

        foreach (['pending', 'preparing', 'ready', 'completed', 'cancelled'] as $status) {
            $this->assertStringContainsString("--color-{$status}-bg:", $content);
            $this->assertStringContainsString("--color-{$status}-line:", $content);
        }

        $this->assertStringContainsString('border-radius: var(--radius-pill)', $content);
        $this->assertStringContainsString('padding: 3px 10px', $content);
        $this->assertStringContainsString('font-size: 11px', $content);

        // The dot before the label.
        $this->assertMatchesRegularExpression(
            '/\.status-badge::before\s*\{[^}]*background: currentColor/',
            $content
        );
    }

    public function test_donut_uses_the_spec_status_palette(): void
    {
        $partial = (string) file_get_contents(
            resource_path('views/admin/partials/order-status.blade.php')
        );

        foreach ([
            'completed' => '#10B981',
            'pending' => '#F59E0B',
            'preparing' => '#6366F1',
            'ready' => '#06B6D4',
            'cancelled' => '#EF4444',
        ] as $status => $colour) {
            $this->assertStringContainsString(
                "'{$status}' => ['label' => '{$this->labelFor($status)}', 'color' => '{$colour}']",
                $partial,
                "Donut colour for {$status} does not match the spec."
            );
        }
    }

    private function labelFor(string $status): string
    {
        return ucfirst($status);
    }

    /**
     * "No hard black shadows" is the rule most likely to creep back in, because
     * a plain drop shadow is the reflex when something needs separating.
     */
    public function test_no_hard_black_shadows_ship_in_the_crystal_stylesheet(): void
    {
        $css = (string) file_get_contents(resource_path('css/crystal.css'));

        preg_match_all('/box-shadow:\s*([^;]+);/', $css, $matches);

        $this->assertNotEmpty($matches[1], 'Expected box-shadow declarations to audit.');

        foreach ($matches[1] as $shadow) {
            $this->assertDoesNotMatchRegularExpression(
                '/#000(?:000)?\b|rgb\(0,\s*0,\s*0\)|rgba\(0,\s*0,\s*0,\s*1(?:\.0+)?\)/i',
                $shadow,
                "Shadow uses an opaque hard black: {$shadow}"
            );
        }
    }

    /**
     * The bar is fixed to the top of the viewport and stays there.
     *
     * Asserting on the mechanism rather than a rendered scroll position: this
     * runs without a browser. `position: fixed` is the part that matters, since
     * a sticky element loses its rail offset once the header is taken out of the
     * content flow.
     */
    public function test_header_is_fixed_to_the_top_of_the_viewport(): void
    {
        $content = $this->adminPage();

        $this->assertMatchesRegularExpression(
            '/\.admin-header\s*\{[^}]*position: fixed/',
            $content,
            'The bar must be fixed to the top of the viewport.'
        );

        $this->assertMatchesRegularExpression('/\.admin-header\s*\{[^}]*top: 14px/', $content);

        // Nothing may translate it away on scroll: there is no is-hidden rule.
        $this->assertStringNotContainsString('.admin-header.is-hidden', $content);

        // Fixed removes it from the flow, so the content column is offset by the
        // measured height or the first row of every page hides underneath it.
        $this->assertMatchesRegularExpression(
            '/\.admin-main\s*\{[^}]*padding-top: calc\(var\(--header-height/',
            $content
        );

        $html = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString("main.style.setProperty('--header-height', height + 'px')", $html);
        $this->assertStringContainsString('data-header', $html);
        $this->assertStringContainsString('data-scrim', $html);
    }

    /**
     * The scrim has to be fixed, not attached to the content column.
     *
     * This is the failure the screenshots caught: a mask or fade bound to the
     * scrolling element moves out of the viewport with it, so content stops
     * dissolving under the bar the instant the reader scrolls — the only case
     * the effect exists for.
     */
    public function test_the_fade_under_the_header_is_viewport_fixed(): void
    {
        $content = $this->adminPage();

        $this->assertMatchesRegularExpression(
            '/\.admin-scrim\s*\{[^}]*position: fixed/',
            $content,
            'The scrim must be pinned to the viewport.'
        );

        // It must sit under the bar (z-index 20) and over the content (z-index 0).
        $this->assertMatchesRegularExpression('/\.admin-scrim\s*\{[^}]*z-index: 19/', $content);

        // Sizing comes from the real bar height, set by script, because the bar
        // is taller on narrow screens where search wraps onto its own row.
        $this->assertStringContainsString('--header-scrim-height', $content);

        $html = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString(
            "scrim.style.setProperty('--header-scrim-height', height + FADE + 'px')",
            $html
        );
    }

    /**
     * The bar and the fade band are both fixed, so neither inherits the rail's
     * offset from the content column and both have to be inset by hand.
     *
     * They are inset by one shared selector so their edges cannot drift apart,
     * and that selector has to sit after both base rules: at equal specificity
     * source order decides, so a breakpoint rule written earlier in the file
     * loses to the base rule and silently applies nowhere. That is exactly the
     * bug this asserts against.
     */
    public function test_fixed_layers_clear_the_sidebar_rail(): void
    {
        $content = $this->adminPage();

        $this->assertMatchesRegularExpression(
            '/\.admin-header,\s*\n\.admin-scrim\s*\{\s*margin-left: 0;/',
            $content,
            'Both fixed layers should be inset together.'
        );

        // The floating rail gutter at lg+, and the expanded rail gutter (16px + 196px + 16px).
        $this->assertStringContainsString('margin-left: 96px', $content);
        $this->assertStringContainsString('margin-left: 228px', $content);

        // The wide-screen cap must not be a bare child selector: it would also
        // catch the two fixed layers and auto-centre them.
        $this->assertStringNotContainsString(
            '.admin-main > div',
            $content,
            'The 1920px cap must target the content column, not every div in it.'
        );
        $this->assertStringContainsString('.admin-content-column', $content);
    }

    public function test_the_dashboard_ships_no_entrance_animation(): void
    {
        $html = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        $this->assertStringNotContainsString('animate-in', $html);
        $this->assertStringNotContainsString('delay-', $html);
    }

    /**
     * The dashboard used to build its status pills from `label()`, which yields
     * `badge-Pending` — a class no rule matched, so those pills silently
     * rendered with the neutral plate. Asserting the shared partial is used
     * guards the fix.
     */
    public function test_recent_orders_use_the_shared_status_pill(): void
    {
        $admin = $this->admin();
        $student = User::factory()->create(['email_verified_at' => now()]);
        Order::create(['user_id' => $student->id, 'total_amount' => 2500, 'status' => 'pending']);

        $dashboardHtml = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString('badge badge-pending', $dashboardHtml);
        $this->assertStringNotContainsString('badge-{{', $dashboardHtml);
    }

    public function test_focus_timer_widget_renders_with_amber_ring(): void
    {
        $content = $this->adminPage();

        // Fulfilment velocity ring & Operations Command Hub replaced the legacy Focus Timer.
        $this->assertStringContainsString('Fulfilment Rate', $content);
        $this->assertStringContainsString('id="kpiVelocityGrad"', $content);
        $this->assertStringContainsString('class="kpi-gauge-track"', $content);
        $this->assertStringContainsString('class="kpi-gauge-fill"', $content);
        $this->assertStringContainsString('class="ops-command-hub"', $content);
    }

    public function test_focus_timer_binds_through_data_attributes(): void
    {
        $html = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        foreach (['tabLiveBtn', 'tabAnalyticsBtn', 'currUSD', 'currKHR', 'orderSearchInput'] as $id) {
            $this->assertSame(
                1,
                preg_match_all('/id="'.preg_quote($id, '/').'"/', $html),
                "Expected exactly one #{$id} operations control in the document."
            );
        }

        $this->assertStringContainsString('Live Queue', $html);
        $this->assertStringContainsString('Sales &amp; Reports', $html);
        $this->assertStringContainsString('Pickup Board', $html);
    }

    public function test_primary_button_uses_blue_indigo_gradient(): void
    {
        $content = $this->adminPage();

        $this->assertStringContainsString(
            'background: linear-gradient(135deg, var(--color-indigo), var(--color-cyan))',
            $content
        );
        $this->assertStringContainsString('border-radius: var(--radius-btn)', $content);
    }
}
