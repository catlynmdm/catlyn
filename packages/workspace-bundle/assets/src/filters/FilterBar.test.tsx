import { describe, expect, it, vi } from 'vitest';
import { screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import type { ClassSchema } from '../api/types';
import { field, renderUi } from '../test/render';
import { FilterBar } from './FilterBar';
import './widgets';

const schema: ClassSchema = {
  class: { id: 'DEV', name: 'Device', title: 'Device', icon: null, hasLocalizedFields: true },
  locales: ['en', 'de'],
  fields: { name: field({ name: 'name', type: 'input', title: 'Name' }) },
  systemFields: { '@published': field({ name: '@published', type: 'system.published', title: 'Published', filterWidgets: ['boolean'] }) },
  filterFields: {
    'specs.Battery.capacity': field({ name: 'specs.Battery.capacity', type: 'numeric', title: 'Capacity', group: 'Specs › Battery', nested: true, filterWidgets: ['range'] }),
  },
  layout: [],
};

describe('FilterBar', () => {
  it('shows configured filters, hides "more" ones behind a menu', () => {
    renderUi(
      <FilterBar
        schema={schema}
        filters={[{ field: 'name', widget: 'text' }, { field: '@published', widget: 'boolean', more: true }]}
        value={{}}
        onChange={vi.fn()}
        onClear={vi.fn()}
        ctx={{ className: 'Device', locale: 'en' }}
      />,
    );

    expect(screen.getByRole('button', { name: /Name/ })).toBeInTheDocument();
    expect(screen.queryByRole('button', { name: /Published/ })).not.toBeInTheDocument();
    expect(screen.getByRole('button', { name: /More filters/ })).toBeInTheDocument();
  });

  it('labels nested fields with their item type and shows filters that came in by link', () => {
    renderUi(
      <FilterBar
        schema={schema}
        filters={[]}
        value={{ 'specs.Battery.capacity': { min: 4000 } }}
        onChange={vi.fn()}
        onClear={vi.fn()}
        ctx={{ className: 'Device', locale: 'en' }}
      />,
    );

    expect(screen.getByRole('button', { name: /^Battery › Capacity/ })).toHaveTextContent('≥ 4,000');
  });

  it('removes one filter or clears all', async () => {
    const user = userEvent.setup();
    const onChange = vi.fn();
    const onClear = vi.fn();
    renderUi(
      <FilterBar
        schema={schema}
        filters={[{ field: 'name', widget: 'text' }]}
        value={{ name: { op: 'contains', value: 'x' } }}
        onChange={onChange}
        onClear={onClear}
        ctx={{ className: 'Device', locale: 'en' }}
      />,
    );

    await user.click(screen.getByRole('button', { name: 'Remove filter Name' }));
    expect(onChange).toHaveBeenCalledWith('name', undefined);
    await user.click(screen.getByRole('button', { name: 'Clear filters' }));
    expect(onClear).toHaveBeenCalled();
  });

  it('applies an edited filter from the popover', async () => {
    const user = userEvent.setup();
    const onChange = vi.fn();
    renderUi(
      <FilterBar schema={schema} filters={[{ field: 'name', widget: 'text' }]} value={{}} onChange={onChange} onClear={vi.fn()} ctx={{ className: 'Device', locale: 'en' }} />,
    );

    await user.click(screen.getByRole('button', { name: /Name/ }));
    await user.type(await screen.findByRole('textbox'), 'tab');
    await user.click(screen.getByRole('button', { name: 'Apply' }));
    expect(onChange).toHaveBeenCalledWith('name', { op: 'contains', value: 'tab' });
  });
});
