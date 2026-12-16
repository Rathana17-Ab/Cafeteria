<?php

namespace App\Http\Controllers;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * One search box across the three things an admin looks things up by.
 *
 * Each section is capped rather than paginated: this is a jump-to-thing box, so
 * a result past the eighth row is a sign the query is too broad, not a page to
 * turn. The full lists stay where they already live.
 */
class SearchController extends Controller
{
    /** Rows per section. */
    private const PER_SECTION = 8;

    public function __invoke(Request $request): View
    {
        $term = trim((string) $request->query('q', ''));

        return view('search.results', [
            'term' => $term,
            'menuItems' => $term === '' ? collect() : $this->menuItems($term),
            'orders' => $term === '' ? collect() : $this->orders($term),
            'users' => $term === '' ? collect() : $this->users($term),
        ]);
    }

    /**
     * The columns a term may be matched against.
     *
     * An allowlist rather than a variable interpolated into SQL: the column
     * names are fixed here, so nothing a caller passes can reach the statement.
     *
     * @return literal-string
     */
    private function column(string $column): string
    {
        return match ($column) {
            'name' => "name LIKE ? ESCAPE '\\'",
            'email' => "email LIKE ? ESCAPE '\\'",
            'description' => "description LIKE ? ESCAPE '\\'",
            'reference_no' => "reference_no LIKE ? ESCAPE '\\'",
            default => throw new InvalidArgumentException("Not searchable: {$column}"),
        };
    }

    /**
     * Narrow a query to rows whose column contains the term.
     *
     * The term is escaped before it reaches LIKE: unescaped, a lone "%" is a
     * wildcard that matches every row, so a stray keystroke would dump the
     * whole table into the results page.
     *
     * @param  Builder<covariant Model>  $query
     */
    private function whereContains(Builder $query, string $column, string $term): void
    {
        $query->whereRaw($this->column($column), ['%'.addcslashes($term, '\\%_').'%']);
    }

    /**
     * @return Collection<int, MenuItem>
     */
    private function menuItems(string $term): Collection
    {
        return MenuItem::query()
            ->where(function (Builder $query) use ($term): void {
                $this->whereContains($query, 'name', $term);
                $query->orWhere(fn (Builder $or) => $this->whereContains($or, 'description', $term));
            })
            ->with('category:id,name')
            ->orderBy('name')
            ->limit(self::PER_SECTION)
            ->get();
    }

    /**
     * @return Collection<int, Order>
     */
    private function orders(string $term): Collection
    {
        return Order::query()
            ->where(function (Builder $query) use ($term): void {
                $this->whereContains($query, 'reference_no', $term);

                $query->orWhereHas('user', fn (Builder $user) => $user
                    ->where(fn (Builder $inner) => $this->whereContains($inner, 'name', $term))
                    ->orWhere(fn (Builder $inner) => $this->whereContains($inner, 'email', $term)));
            })
            ->with('user:id,name')
            ->latest()
            ->limit(self::PER_SECTION)
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function users(string $term): Collection
    {
        return User::query()
            ->where(function (Builder $query) use ($term): void {
                $this->whereContains($query, 'name', $term);
                $query->orWhere(fn (Builder $or) => $this->whereContains($or, 'email', $term));
            })
            ->orderBy('name')
            ->limit(self::PER_SECTION)
            ->get();
    }
}
