<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin palette is a jump-to-thing box, so these cover it finding each kind
 * of thing and staying inside the admin area.
 */
class AdminSearchTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->forceFill(['is_admin' => true])->save();

        return $user->fresh();
    }

    private function item(string $name, string $description = ''): MenuItem
    {
        $category = Category::create(['name' => 'Mains', 'slug' => 'mains-'.uniqid()]);

        return MenuItem::create([
            'category_id' => $category->id,
            'name' => $name,
            'description' => $description,
            'price' => 5000,
            'is_available' => true,
        ]);
    }

    public function test_guests_cannot_search(): void
    {
        $this->get(route('admin.search'))->assertRedirect(route('login'));
    }

    public function test_a_non_admin_cannot_search(): void
    {
        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('admin.search'))
            ->assertForbidden();
    }

    public function test_an_empty_search_prompts_for_a_term(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.search'))
            ->assertOk()
            ->assertSee('Type something to search', false);
    }

    public function test_it_finds_a_menu_item_by_name(): void
    {
        $this->actingAs($this->admin());
        $item = $this->item('Tom Kha Gai');

        $this->get(route('admin.search', ['q' => 'Tom Kha']))
            ->assertOk()
            ->assertSee($item->name)
            ->assertSee(route('admin.menu-items.edit', $item), false);
    }

    public function test_it_finds_a_menu_item_by_description(): void
    {
        $this->actingAs($this->admin());
        $item = $this->item('Mystery Dish', 'Slow braised short rib');

        $this->get(route('admin.search', ['q' => 'braised']))
            ->assertOk()
            ->assertSee($item->name);
    }

    public function test_it_finds_an_order_by_reference(): void
    {
        $this->actingAs($this->admin());

        $order = Order::create([
            'user_id' => User::factory()->create()->id,
            'total_amount' => 5000,
            'status' => 'pending',
        ]);

        $this->get(route('admin.search', ['q' => $order->reference_no]))
            ->assertOk()
            ->assertSee($order->reference_no);
    }

    public function test_it_finds_an_order_by_the_students_name(): void
    {
        $this->actingAs($this->admin());

        $student = User::factory()->create(['name' => 'Nokkura Prasert']);
        $order = Order::create([
            'user_id' => $student->id,
            'total_amount' => 5000,
            'status' => 'pending',
        ]);

        $this->get(route('admin.search', ['q' => 'Nokkura']))
            ->assertOk()
            ->assertSee($order->reference_no);
    }

    public function test_it_finds_a_student_by_name_or_email(): void
    {
        $this->actingAs($this->admin());
        $student = User::factory()->create([
            'name' => 'Arisa Wattanakul',
            'email' => 'arisa@example.test',
        ]);

        $this->get(route('admin.search', ['q' => 'Wattanakul']))
            ->assertOk()
            ->assertSee($student->name);

        $this->get(route('admin.search', ['q' => 'arisa@example.test']))
            ->assertOk()
            ->assertSee($student->name);
    }

    public function test_it_reports_when_nothing_matches(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.search', ['q' => 'zzzznotathing']))
            ->assertOk()
            ->assertSee('Nothing matched', false);
    }

    public function test_wildcards_in_the_term_are_treated_as_text(): void
    {
        $this->actingAs($this->admin());
        $this->item('Tom Kha Gai');

        // A bare % would otherwise match every row in the table.
        $this->get(route('admin.search', ['q' => '%']))
            ->assertOk()
            ->assertSee('Nothing matched', false);
    }

    public function test_the_command_palette_goes_to_the_search_page(): void
    {
        $content = $this->actingAs($this->admin())->get('/admin')->assertOk()->getContent();

        // The palette used to submit back to the current page, which only ever
        // filtered whichever table you happened to be on. It now builds a URL
        // to the search page; @json escapes the slashes, so match the encoded
        // form rather than the raw route.
        $this->assertStringContainsString('admin\\/search', $content);
        $this->assertStringContainsString("'?q=' + encodeURIComponent", $content);
        $this->assertStringNotContainsString('admin-search-form', $content);
    }
}
