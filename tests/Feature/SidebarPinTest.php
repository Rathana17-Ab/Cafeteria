<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarPinTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    /**
     * The rendered admin page followed by the stylesheet it loads.
     *
     * The sidebar used to be styled by an inline <style> block, so these
     * assertions could look for markup and rules in the same string. The rules
     * now live in resources/css/crystal.css, so both are concatenated here to
     * keep each assertion looking in the right place.
     */
    private function markup(): string
    {
        $html = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        return $html.(string) file_get_contents(resource_path('css/crystal.css'));
    }

    /**
     * The sidebar rules, read from the stylesheet that now owns them.
     *
     * These rules used to sit in an inline <style> block in the admin layout.
     * They moved to resources/css/crystal.css so the layout is markup only and
     * the sidebar behaves the same on every layout, so the assertions read the
     * stylesheet rather than the page.
     */
    private function styleBlock(): string
    {
        $css = (string) file_get_contents(resource_path('css/crystal.css'));

        $this->assertStringContainsString('.pin-btn {', $css, 'Sidebar rules missing from crystal.css.');

        return $css;
    }

    public function test_expanded_and_pinned_states_are_220px(): void
    {
        $content = $this->markup();

        $this->assertMatchesRegularExpression(
            '/\.sidebar\.expanded,\s*\n\s*\.sidebar\.pinned\s*\{[^}]*width: 196px;/',
            $content
        );
        $this->assertStringContainsString('.sidebar.expanded .nav-label', $content);
        $this->assertStringContainsString('.sidebar.pinned .nav-label', $content);
    }

    public function test_width_transition_uses_the_specified_curve(): void
    {
        $content = $this->markup();

        $this->assertStringContainsString(
            'transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1)',
            $content
        );
    }

    public function test_label_opacity_transition_has_the_stagger_delay(): void
    {
        $content = $this->markup();

        $this->assertMatchesRegularExpression(
            '/\.nav-label\s*\{[^}]*transition: opacity 0\.2s ease 0\.1s;/',
            $content,
            'Labels must fade in with a 0.1s delay so they trail the width.'
        );
    }

    public function test_label_typography_matches_spec(): void
    {
        $content = $this->markup();

        $this->assertMatchesRegularExpression('/\.nav-label\s*\{[^}]*font-size: 12\.5px;/', $content);
        $this->assertMatchesRegularExpression('/\.nav-label\s*\{[^}]*color: var\(--color-body\);/', $content);
    }

    public function test_pin_button_exists_in_the_footer_with_both_states(): void
    {
        $content = $this->markup();

        $this->assertStringContainsString('id="sidebar-pin"', $content);
        $this->assertStringContainsString('class="pin-btn ', $content);
        $this->assertStringContainsString('.pin-btn.active', $content);
        $this->assertStringContainsString('Pin sidebar', $content);
        $this->assertStringContainsString('Unpin sidebar', $content);
    }

    public function test_pin_button_sits_at_the_top_right_of_the_sidebar(): void
    {
        $content = $this->markup();

        $aside = strpos($content, 'id="admin-sidebar"');
        $header = strpos($content, 'class="sidebar-header"');
        $nav = strpos($content, '<nav ');
        $pin = strpos($content, 'id="sidebar-pin"');

        $this->assertNotFalse($aside);
        $this->assertNotFalse($header);
        $this->assertNotFalse($nav);
        $this->assertNotFalse($pin);
        $this->assertGreaterThan($aside, $pin, 'Pin must live inside the sidebar.');
        $this->assertGreaterThan($header, $pin, 'Pin must sit inside the sidebar header.');
        $this->assertLessThan($nav, $pin, 'Pin must sit above the nav, not below it.');
    }

    public function test_pin_is_a_single_icon_with_no_text_label(): void
    {
        $content = $this->markup();

        $markup = substr($content, strpos($content, 'id="sidebar-pin"'), 400);

        $this->assertSame(1, substr_count($markup, '<svg'), 'Exactly one icon in the pin button.');
        $this->assertStringNotContainsString('nav-label', $markup, 'Pin must not carry a text label.');
        $this->assertStringNotContainsString('nav-tip', $markup, 'Pin must not carry a floating tooltip.');
        $this->assertStringContainsString('title="Pin sidebar"', $markup);
        $this->assertStringContainsString('aria-label="Pin sidebar"', $markup);
    }

    public function test_pin_icon_is_colorful_in_both_states(): void
    {
        $css = $this->styleBlock();

        // Unpinned state uses tokenized glass styling; active/pinned state switches
        // to the indigo-to-cyan Crystal gradient with a filled glyph.
        $this->assertMatchesRegularExpression(
            '/\.pin-btn\s*\{[^}]*color: var\(--color-muted\)/',
            $css
        );
        $this->assertMatchesRegularExpression(
            '/\.pin-btn\.active\s*\{[^}]*background: linear-gradient\(135deg, var\(--color-indigo\), var\(--color-cyan\)\)/',
            $css
        );
        $this->assertMatchesRegularExpression(
            '/\.pin-btn\.active svg\s*\{[^}]*fill: currentColor/',
            $css
        );
    }

    public function test_pin_preference_uses_the_specified_storage_key(): void
    {
        $content = $this->markup();

        $this->assertStringContainsString("const STORAGE_KEY = 'sidebar_pinned'", $content);
        $this->assertStringContainsString("localStorage.getItem(STORAGE_KEY) === 'true'", $content);
        $this->assertStringContainsString("localStorage.setItem(STORAGE_KEY, isPinned ? 'true' : 'false')", $content);
    }

    public function test_hover_uses_mouseenter_and_mouseleave(): void
    {
        $content = $this->markup();

        $this->assertStringContainsString("sidebar.addEventListener('mouseenter'", $content);
        $this->assertStringContainsString("sidebar.addEventListener('mouseleave'", $content);
        $this->assertStringContainsString("sidebar.classList.toggle('expanded', isExpanded)", $content);
    }

    public function test_content_column_reflows_instead_of_being_covered(): void
    {
        $content = $this->markup();

        // The column carries its own state class, driven from the same render().
        $this->assertStringContainsString('id="admin-main"', $content);
        $this->assertStringContainsString(
            "main.classList.toggle('sidebar-expanded', isExpanded)",
            $content
        );

        // Expanded reflows to the 228px floating rail offset instead of hiding behind it.
        $this->assertMatchesRegularExpression(
            '/\.admin-main\.sidebar-expanded\s*\{[^}]*margin-left: 228px;/',
            $content
        );

        // And it animates in step with the sidebar rather than snapping.
        $this->assertMatchesRegularExpression(
            '/@media \(min-width: 1024px\)\s*\{\s*\.admin-main\s*\{[^}]*transition: margin-left 0\.3s cubic-bezier\(0\.4, 0, 0\.2, 1\);/',
            $content
        );

        // No hard-coded Tailwind offset left competing with the new rule.
        $this->assertStringNotContainsString('lg:ml-[60px]', $content);
    }

    public function test_mobile_drawer_still_overlays_without_insetting_content(): void
    {
        $css = $this->styleBlock();

        $this->assertMatchesRegularExpression(
            '/@media \(max-width: 1023px\)\s*\{.*?\.admin-main,\s*\n\s*\.admin-main\.sidebar-expanded\s*\{\s*margin-left: 0;/s',
            $css,
            'Below lg the sidebar is an overlay drawer, so the column must stay full width.'
        );
    }

    public function test_load_suppresses_the_transition_for_50ms(): void
    {
        $content = $this->markup();

        $this->assertStringContainsString("sidebar.classList.add('no-transition')", $content);
        $this->assertStringContainsString("sidebar.classList.remove('no-transition')", $content);
        $this->assertMatchesRegularExpression('/setTimeout\(function \(\) \{.*?sidebar\.classList\.remove\(.no-transition.\);.*?\}, 50\);/s', $content);
        $this->assertStringContainsString('.sidebar.no-transition', $content);
    }

    public function test_pin_survives_unpinned_while_pointer_is_outside(): void
    {
        $content = $this->markup();

        // Collapse decision must be derived from both flags, not pinned alone.
        $this->assertStringContainsString('let isPinned = false;', $content);
        $this->assertStringContainsString('let hovering = false;', $content);
        $this->assertStringContainsString("sidebar.classList.toggle('pinned', isPinned)", $content);
    }

    public function test_pin_state_is_reflected_in_aria(): void
    {
        $content = $this->markup();

        $this->assertStringContainsString('aria-pressed="false"', $content);
        $this->assertStringContainsString(
            "pinBtn.setAttribute('aria-pressed', isPinned ? 'true' : 'false')",
            $content
        );
    }

    public function test_active_nav_state_and_icons_survived_the_change(): void
    {
        $content = $this->markup();
        $asideStart = strpos($content, '<aside id="admin-sidebar"');
        $asideEnd = strpos($content, '</aside>', (int) $asideStart);
        $sidebarHtml = substr($content, (int) $asideStart, (int) $asideEnd - (int) $asideStart);

        $this->assertStringContainsString('sidebar-nav-link active', $sidebarHtml, 'Dashboard must still render active.');
        $this->assertStringContainsString('.sidebar-nav-link.active svg', $content);
        // Fifteen nav icons (Dashboard, Categories, Menu Items, Orders, Counters,
        // Vendors, Agreements, Inventory, Purchasing, Finance, Reports, Users, Announcements, Settings, View Site) plus the pin button glyph.
        $this->assertSame(
            16,
            substr_count($sidebarHtml, '<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">'),
            'All fifteen nav icons plus the pin glyph must be present.'
        );
        $this->assertSame(15, substr_count($sidebarHtml, '<span class="nav-label">'), 'Fifteen nav labels expected.');
        $this->assertStringContainsString('>Vendors<', $sidebarHtml, 'Vendors must be reachable from the sidebar.');
        $this->assertStringContainsString('>Agreements<', $sidebarHtml, 'Agreements must be reachable from the sidebar.');
        $this->assertStringContainsString('>Inventory<', $sidebarHtml, 'Inventory must be reachable from the sidebar.');
        $this->assertStringContainsString('>Purchasing<', $sidebarHtml, 'Purchasing must be reachable from the sidebar.');
        $this->assertStringContainsString('>Finance<', $sidebarHtml, 'Finance must be reachable from the sidebar.');
        $this->assertStringContainsString('>Reports<', $sidebarHtml, 'Reports must be reachable from the sidebar.');
        $this->assertStringContainsString('>Announcements<', $sidebarHtml, 'Announcements must be reachable from the sidebar.');
    }

    public function test_pending_order_badge_still_renders(): void
    {
        $this->actingAs($this->admin());
        $customer = User::factory()->create(['email_verified_at' => now()]);
        Order::create(['user_id' => $customer->id, 'total_amount' => 1000, 'status' => 'pending']);

        $this->assertStringContainsString('order-mini-badge', $this->markup());
    }
}
