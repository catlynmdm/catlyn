import { describe, expect, it } from 'vitest';
import { fieldNames, removedFields } from './defs';
import { moveOption } from './selectOptions';
import type { DefNode } from './types';

const f = (name: string, fieldtype = 'input', children?: DefNode[]): DefNode => ({ datatype: 'data', fieldtype, name, ...(children ? { children } : {}) });
const panel = (children: DefNode[]): DefNode => ({ datatype: 'layout', fieldtype: 'panel', name: 'root', children });

describe('definition fields', () => {
  it('lists data fields, not layout nodes, localized containers or block children', () => {
    const tree = panel([f('title'), f('localizedfields', 'localizedfields', [f('name')]), f('rows', 'block', [f('inner')])]);
    expect(fieldNames(tree)).toEqual(['title', 'name', 'rows']);
  });

  it('reports saved fields a draft dropped', () => {
    const saved = panel([f('a'), f('b'), f('c')]);
    expect(removedFields(saved, panel([f('a'), f('c'), f('d')]))).toEqual(['b']);
    expect(removedFields(saved, saved)).toEqual([]);
  });
});

describe('moveOption', () => {
  it('swaps with the neighbour and stops at the ends', () => {
    expect(moveOption(['a', 'b', 'c'], 1, -1)).toEqual(['b', 'a', 'c']);
    expect(moveOption(['a', 'b', 'c'], 1, 1)).toEqual(['a', 'c', 'b']);
    expect(moveOption(['a', 'b'], 0, -1)).toEqual(['a', 'b']);
    expect(moveOption(['a', 'b'], 1, 1)).toEqual(['a', 'b']);
  });
});
