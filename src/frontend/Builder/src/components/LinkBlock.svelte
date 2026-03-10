<script lang="ts">
	import type { Snippet } from 'svelte';

	interface Props {
		href?: string;
		target?: string;
		htmlAttributes?: Record<string, string>;
		children?: Snippet;
	}

	let { href = '#', target = '', htmlAttributes = {}, children }: Props = $props();
</script>

<a href={href || '#'} target={target || undefined} {...htmlAttributes}>
	{@render children?.()}
</a>
