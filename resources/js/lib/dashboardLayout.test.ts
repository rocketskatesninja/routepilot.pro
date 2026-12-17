import { describe, expect, it } from 'vitest';
import { compactEmpty, widgetIsEmpty } from './dashboardLayout';

describe('widgetIsEmpty', () => {
    it('knows an empty list, however the widget names it', () => {
        expect(widgetIsEmpty([])).toBe(true);
        expect(widgetIsEmpty({ orders: [], open: 0 })).toBe(true);
        expect(widgetIsEmpty({ label: null, stops: [] })).toBe(true);
    });
    it('leaves lists with rows, and widgets that are not lists, alone', () => {
        expect(widgetIsEmpty([{ id: 1 }])).toBe(false);
        expect(widgetIsEmpty({ tiles: [] })).toBe(false);
        expect(widgetIsEmpty({ balance: 0 })).toBe(false);
        expect(widgetIsEmpty({ hq: null, markers: [] })).toBe(false);
        expect(widgetIsEmpty(null)).toBe(false);
        expect(widgetIsEmpty(undefined)).toBe(false);
    });
});

describe('compactEmpty', () => {
    const stack = [
        { i: 'route_map', x: 0, y: 0, w: 12, h: 6 },
        { i: 'requests', x: 0, y: 6, w: 12, h: 5 },
        { i: 'work_orders', x: 0, y: 11, w: 12, h: 5 },
    ];
    it('shrinks empty lists, keeps the map its set size, and moves the rest up', () => {
        const out = compactEmpty(stack, { route_map: { markers: [] }, requests: [], work_orders: { orders: [{ id: 1 }] } });
        expect(out.map((i) => [i.i, i.y, i.h])).toEqual([
            ['route_map', 0, 6],
            ['requests', 6, 2],
            ['work_orders', 8, 5],
        ]);
    });
    it('leaves a layout with side-by-side widgets as it is', () => {
        const sideBySide = [{ i: 'requests', x: 0, y: 0, w: 6, h: 5 }];
        expect(compactEmpty(sideBySide, { requests: [] })).toBe(sideBySide);
    });
});
