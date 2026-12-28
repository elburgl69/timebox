/*
 * Timebox
 * Copyright (C) 2026 Leo van Elburg, assisted by Claude (Anthropic)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published
 * by the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * The focus item list as a tree, flattened depth first as the server sends it (`FocusItemTree`): each row's
 * sub items follow it directly, one level deeper.
 */
export type TreeRow = {
    id: number;
    depth: number;
    /** The row it is shown under, or null at the top level of the list. */
    treeParentId: number | null;
    hasChildren: boolean;
};

/**
 * Where a focus item dragged within the list lands: before or after a row, at that row's level, or as the last
 * sub item of a row. `parentId` and `afterId` are what the server's move takes; `depth` is the level the drop
 * line shows at.
 */
export type DropTarget = {
    kind: 'before' | 'after' | 'child';
    rowId: number;
    parentId: number | null;
    afterId: number | null;
    depth: number;
};

/**
 * The ids of a row and all its sub items, at any depth.
 *
 * @param rows - The list, flattened depth first.
 * @param id - The row.
 * @returns The ids; empty when the row isn't in the list.
 */
export function subtreeIds(rows: TreeRow[], id: number): Set<number> {
    const start = rows.findIndex((row) => row.id === id);
    const ids = new Set<number>();

    if (start === -1) {
        return ids;
    }

    ids.add(id);

    for (
        let i = start + 1;
        i < rows.length && rows[i].depth > rows[start].depth;
        i++
    ) {
        ids.add(rows[i].id);
    }

    return ids;
}

/**
 * The sibling just before a row at its level, leaving one row out.
 *
 * @param rows - The list, flattened depth first.
 * @param rowId - The row.
 * @param exclude - A row to skip, such as the one being dragged.
 * @returns The sibling's id, or null when the row comes first.
 */
function previousSiblingId(
    rows: TreeRow[],
    rowId: number,
    exclude: number,
): number | null {
    const index = rows.findIndex((row) => row.id === rowId);
    const { treeParentId, depth } = rows[index];

    for (let i = index - 1; i >= 0 && rows[i].depth >= depth; i--) {
        if (
            rows[i].depth === depth &&
            rows[i].treeParentId === treeParentId &&
            rows[i].id !== exclude
        ) {
            return rows[i].id;
        }
    }

    return null;
}

/**
 * The last sub item of a row, leaving one row out.
 *
 * @param rows - The list, flattened depth first.
 * @param rowId - The row.
 * @param exclude - A row to skip, such as the one being dragged.
 * @returns The sub item's id, or null when the row has none.
 */
function lastChildId(
    rows: TreeRow[],
    rowId: number,
    exclude: number,
): number | null {
    const children = rows.filter(
        (row) => row.treeParentId === rowId && row.id !== exclude,
    );

    return children.length ? children[children.length - 1].id : null;
}

/**
 * Where a dragged item lands when it is dropped on a row: the top quarter of the row puts it before the row,
 * the bottom quarter after it, and the middle makes it the row's last sub item. After a row whose sub items
 * show, it becomes the first of those.
 *
 * @param rows - The list, flattened depth first.
 * @param rowId - The row it is dropped on.
 * @param fraction - How far down the row the pointer is, from 0 at its top to 1 at its bottom.
 * @param draggedId - The item being dragged.
 * @param isExpanded - Whether a row's sub items show.
 * @returns The target, or null when the drop wouldn't move the item or would put it inside itself.
 */
export function dropTarget(
    rows: TreeRow[],
    rowId: number,
    fraction: number,
    draggedId: number,
    isExpanded: (id: number) => boolean,
): DropTarget | null {
    const row = rows.find((candidate) => candidate.id === rowId);
    const dragged = rows.find((candidate) => candidate.id === draggedId);

    if (!row || !dragged || subtreeIds(rows, draggedId).has(rowId)) {
        return null;
    }

    let target: DropTarget;

    if (fraction < 0.25) {
        target = {
            kind: 'before',
            rowId,
            parentId: row.treeParentId,
            afterId: previousSiblingId(rows, rowId, draggedId),
            depth: row.depth,
        };
    } else if (fraction > 0.75 && row.hasChildren && isExpanded(rowId)) {
        target = {
            kind: 'after',
            rowId,
            parentId: rowId,
            afterId: null,
            depth: row.depth + 1,
        };
    } else if (fraction > 0.75) {
        target = {
            kind: 'after',
            rowId,
            parentId: row.treeParentId,
            afterId: rowId,
            depth: row.depth,
        };
    } else {
        target = {
            kind: 'child',
            rowId,
            parentId: rowId,
            afterId: lastChildId(rows, rowId, draggedId),
            depth: row.depth + 1,
        };
    }

    const staysPut =
        target.parentId === dragged.treeParentId &&
        target.afterId === previousSiblingId(rows, draggedId, draggedId);

    return staysPut ? null : target;
}

/**
 * Where a dragged item lands when it is dropped below the last row: at the end of the top level.
 *
 * @param rows - The list, flattened depth first.
 * @param draggedId - The item being dragged.
 * @returns The target, or null when the item is already the last one at the top level.
 */
export function dropAtEnd(
    rows: TreeRow[],
    draggedId: number,
): DropTarget | null {
    const topLevel = rows.filter((row) => row.treeParentId === null);
    const last = topLevel.filter((row) => row.id !== draggedId).at(-1);

    // Already the last top-level item: nothing to move.
    if (!last || topLevel.at(-1)?.id === draggedId) {
        return null;
    }

    return {
        kind: 'after',
        rowId: rows[rows.length - 1].id,
        parentId: null,
        afterId: last.id,
        depth: 0,
    };
}

/**
 * The list with the dragged item and its sub items moved to the target, as the server will save it, to show at
 * once before the server has answered.
 *
 * @param rows - The list, flattened depth first.
 * @param draggedId - The item being moved.
 * @param target - Where it goes, from dropTarget() or dropAtEnd().
 * @returns A new list; the rows passed in are left as they are.
 */
export function moveInTree<Row extends TreeRow>(
    rows: Row[],
    draggedId: number,
    target: DropTarget,
): Row[] {
    const moving = subtreeIds(rows, draggedId);
    const block = rows.filter((row) => moving.has(row.id));
    const rest = rows.filter((row) => !moving.has(row.id));
    const shift = target.depth - block[0].depth;
    const oldParentId = block[0].treeParentId;

    const moved = block.map((row, index) => ({
        ...row,
        depth: row.depth + shift,
        treeParentId: index === 0 ? target.parentId : row.treeParentId,
    }));

    // Behind the anchor and its sub items, or first under the parent (right after it, or at the very top).
    let insertAt: number;

    if (target.afterId !== null) {
        const anchor = subtreeIds(rest, target.afterId);
        insertAt =
            rest.findIndex((row) => row.id === target.afterId) + anchor.size;
    } else {
        insertAt =
            target.parentId === null
                ? 0
                : rest.findIndex((row) => row.id === target.parentId) + 1;
    }

    const result = [
        ...rest.slice(0, insertAt),
        ...moved,
        ...rest.slice(insertAt),
    ];

    return result.map((row) =>
        row.id === target.parentId
            ? { ...row, hasChildren: true }
            : row.id === oldParentId
              ? {
                    ...row,
                    hasChildren: result.some(
                        (other) => other.treeParentId === row.id,
                    ),
                }
              : row,
    );
}

/**
 * The rows that show when the given rows are collapsed: their sub items, at any depth, are hidden.
 */
export function visibleRows<Row extends TreeRow>(
    rows: Row[],
    isExpanded: (id: number) => boolean,
): Row[] {
    const visible: Row[] = [];
    let hiddenBelow: number | null = null;

    for (const row of rows) {
        if (hiddenBelow !== null && row.depth > hiddenBelow) {
            continue;
        }

        hiddenBelow = row.hasChildren && !isExpanded(row.id) ? row.depth : null;
        visible.push(row);
    }

    return visible;
}
