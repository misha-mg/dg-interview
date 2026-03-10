<?php
/**
 * LinkBlock — server-side rendering for the link block.
 *
 * @package DgInterview
 */

declare(strict_types=1);

namespace DgInterview\Blocks;

/**
 * Registers and renders the dg-interview/link block.
 */
class LinkBlock implements Block {

	use RendersHtmlAttributes;

	/**
	 * Attributes handled as first-class block properties.
	 *
	 * @var string[]
	 */
	private const RESERVED_ATTRIBUTES = array( 'href', 'target' );

	/**
	 * Hook into WordPress.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Register the block type.
	 *
	 * @return void
	 */
	public function register_block(): void {
		register_block_type(
			$this->block_name(),
			array(
				'api_version'     => '3',
				'attributes'      => array(
					'href'           => array(
						'type'    => 'string',
						'default' => '#',
					),
					'target'         => array(
						'type'    => 'string',
						'default' => '',
					),
					'htmlAttributes' => array(
						'type'    => 'object',
						'default' => array(),
					),
				),
				'supports'        => array( 'html' => false ),
				'render_callback' => array( $this, 'render' ),
			)
		);
	}

	/**
	 * Render the block on the front end.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @param string               $content    Inner block content.
	 * @return string The rendered HTML.
	 */
	public function render( array $attributes, string $content ): string {
		$href = '#';
		if ( isset( $attributes['href'] ) && is_string( $attributes['href'] ) && '' !== $attributes['href'] ) {
			$href = $attributes['href'];
		}

		$target = '';
		if ( isset( $attributes['target'] ) && is_string( $attributes['target'] ) ) {
			$target = $attributes['target'];
		}

		$attr_string  = $this->render_html_attributes( $this->filter_reserved_html_attributes( $attributes ) );
		$href_attr    = sprintf( ' href="%s"', esc_attr( $href ) );
		$target_attr  = '' !== $target ? sprintf( ' target="%s"', esc_attr( $target ) ) : '';

		return sprintf( '<a%s%s%s>%s</a>', $href_attr, $target_attr, $attr_string, $content );
	}

	/**
	 * The Gutenberg block name.
	 *
	 * @return string
	 */
	public function block_name(): string {
		return self::PREFIX . '/link';
	}

	/**
	 * HTML tags this block handles.
	 *
	 * @return string[]
	 */
	public function html_tags(): array {
		return array( 'a' );
	}

	/**
	 * Serialize an HTML link back into a Gutenberg block comment.
	 *
	 * @param HtmlElementDto $element  The parsed HTML element data.
	 * @param BlockRegistry  $registry The registry, used to process inner blocks.
	 * @return string The Gutenberg block comment.
	 */
	public function serialize_from_html( HtmlElementDto $element, BlockRegistry $registry ): string {
		$block_attrs  = array();
		$inner_blocks = $registry->serialize_inner_html( $element->inner_html );

		$href = $element->attributes['href'] ?? '#';
		if ( is_string( $href ) && '#' !== $href && '' !== $href ) {
			$block_attrs['href'] = $href;
		}

		$target = $element->attributes['target'] ?? '';
		if ( is_string( $target ) && '' !== $target ) {
			$block_attrs['target'] = $target;
		}

		$html_attributes = array_diff_key( $element->attributes, array_flip( self::RESERVED_ATTRIBUTES ) );
		if ( ! empty( $html_attributes ) ) {
			$block_attrs['htmlAttributes'] = $html_attributes;
		}

		$attrs_json = ! empty( $block_attrs ) ? ' ' . wp_json_encode( $block_attrs ) : '';

		return sprintf(
			"<!-- wp:%1\$s%2\$s -->\n%3\$s\n<!-- /wp:%1\$s -->\n\n",
			$this->block_name(),
			$attrs_json,
			$inner_blocks
		);
	}

	/**
	 * Remove first-class attributes from the generic HTML attributes bag.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return array<string, mixed>
	 */
	private function filter_reserved_html_attributes( array $attributes ): array {
		if ( ! isset( $attributes['htmlAttributes'] ) || ! is_array( $attributes['htmlAttributes'] ) ) {
			return $attributes;
		}

		$attributes['htmlAttributes'] = array_diff_key(
			$attributes['htmlAttributes'],
			array_flip( self::RESERVED_ATTRIBUTES )
		);

		return $attributes;
	}
}
