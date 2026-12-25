<?php

namespace App\Support;

use App\Models\FocusItem;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * A user's focus item list as a tree: the items they are assigned to or created, each under its parent when the
 * user sees that too, and otherwise at the top level. Top-level items follow the user's own order
 * (`focus_item_list_positions`, items without one last), sub items their parent's (`position`).
 */
final readonly class FocusItemTree
{
    /**
     * @param  list<array{item: FocusItem, depth: int, treeParentId: int|null, hasChildren: bool}>  $rows
     */
    private function __construct(private array $rows) {}

    /**
     * Build the user's tree with two queries.
     */
    public static function for(User $user): self
    {
        $items = $user->visibleFocusItems()->with(['parent', 'user:id,name'])->get()->keyBy('id');
        $listPositions = $user->focusItemListPositions()->pluck('position', 'focus_item_id');

        /** @var array<int, list<FocusItem>> $children */
        $children = [];
        $roots = [];

        foreach ($items as $item) {
            if ($item->parent_id !== null && $items->has($item->parent_id)) {
                $children[$item->parent_id][] = $item;
            } else {
                $roots[] = $item;
            }
        }

        $rows = [];
        $visited = [];

        $visit = function (FocusItem $item, int $depth, ?int $treeParentId) use (&$visit, &$rows, &$visited, $children): void {
            if (isset($visited[$item->id])) {
                return;
            }

            $visited[$item->id] = true;
            $rows[] = ['item' => $item, 'depth' => $depth, 'treeParentId' => $treeParentId, 'hasChildren' => isset($children[$item->id])];

            foreach (self::sorted($children[$item->id] ?? [], fn (FocusItem $child): int => $child->position) as $child) {
                $visit($child, $depth + 1, $item->id);
            }
        };

        foreach (self::sorted($roots, fn (FocusItem $root): int => $listPositions->get($root->id, PHP_INT_MAX)) as $root) {
            $visit($root, 0, null);
        }

        return new self($rows);
    }

    /**
     * The focus items top to bottom, with their depth, the parent they are shown under, and whether they have
     * sub items in the list.
     *
     * @return list<array{item: FocusItem, depth: int, treeParentId: int|null, hasChildren: bool}>
     */
    public function rows(): array
    {
        return $this->rows;
    }

    /**
     * The ids of the top-level items, top to bottom.
     *
     * @return list<int>
     */
    public function topLevelIds(): array
    {
        return array_values(array_map(
            fn (array $row): int => $row['item']->id,
            array_filter($this->rows, fn (array $row): bool => $row['treeParentId'] === null),
        ));
    }

    /**
     * The items by the given position, then by id.
     *
     * @param  list<FocusItem>  $items
     * @param  callable(FocusItem): int  $position
     * @return Collection<int, FocusItem>
     */
    private static function sorted(array $items, callable $position): Collection
    {
        return collect($items)->sortBy([
            fn (FocusItem $a, FocusItem $b): int => $position($a) <=> $position($b),
            fn (FocusItem $a, FocusItem $b): int => $a->id <=> $b->id,
        ])->values();
    }
}
