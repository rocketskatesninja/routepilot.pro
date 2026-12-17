export interface LayoutItem {
    i: string;
    x: number;
    y: number;
    w: number;
    h: number;
}

/** A list widget's rows, whatever its data calls them. */
const LIST_KEYS = ['stops', 'orders', 'items', 'top', 'pools'] as const;

/** A list widget with nothing in it (it shows one line saying so). Widgets that aren't lists (the maps too: they still show the office) are never empty. */
export function widgetIsEmpty(data: unknown): boolean {
    if (Array.isArray(data)) return data.length === 0;
    if (data === null || typeof data !== 'object') return false;
    const list = LIST_KEYS.map((key) => (data as Record<string, unknown>)[key]).find(Array.isArray);
    return list !== undefined && list.length === 0;
}

const EMPTY_ROWS = 2;

/**
 * The phone dashboard is one column, so a widget with nothing to show needn't
 * keep its full height: empty ones drop to two rows and the rest move up. A
 * layout that isn't a plain full-width stack is left as it is.
 */
export function compactEmpty(layout: LayoutItem[], widgets: Record<string, unknown>): LayoutItem[] {
    if (layout.some((item) => item.x !== 0 || item.w !== 12)) return layout;
    let y = 0;
    return [...layout]
        .sort((a, b) => a.y - b.y)
        .map((item) => {
            const h = widgetIsEmpty(widgets[item.i]) ? Math.min(item.h, EMPTY_ROWS) : item.h;
            const placed = { ...item, y, h };
            y += h;
            return placed;
        });
}
