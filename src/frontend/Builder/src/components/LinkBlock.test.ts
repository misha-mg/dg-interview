import { describe, it, expect } from 'vitest';
import { render } from '@testing-library/svelte';
import { createRawSnippet } from 'svelte';
import LinkBlock from './LinkBlock.svelte';

describe('LinkBlock', () => {
	it('renders default href when no href is provided', () => {
		const { container } = render(LinkBlock);

		expect(container.querySelector('a')?.getAttribute('href')).toBe('#');
	});

	it('omits target attribute when target is empty', () => {
		const { container } = render(LinkBlock);

		expect(container.querySelector('a')?.getAttribute('target')).toBeNull();
	});

	it('renders explicit href and target values', () => {
		const { container } = render(LinkBlock, {
			props: { href: '/about', target: '_blank' },
		});

		const link = container.querySelector('a');
		expect(link?.getAttribute('href')).toBe('/about');
		expect(link?.getAttribute('target')).toBe('_blank');
	});

	it('renders generic html attributes', () => {
		const { container } = render(LinkBlock, {
			props: { htmlAttributes: { id: 'cta-link', 'data-test': 'value' } },
		});

		const link = container.querySelector('a');
		expect(link?.getAttribute('id')).toBe('cta-link');
		expect(link?.getAttribute('data-test')).toBe('value');
	});

	it('renders nested content', () => {
		const childSnippet = createRawSnippet(() => ({
			render: () => '<span>About us</span>',
		}));

		const { container } = render(LinkBlock, {
			props: { children: childSnippet },
		});

		expect(container.querySelector('a')?.innerHTML).toContain('<span>About us</span>');
	});
});
