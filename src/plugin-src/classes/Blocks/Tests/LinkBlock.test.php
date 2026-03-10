<?php
/**
 * LinkBlock tests.
 *
 * @package DgInterview
 */

declare(strict_types=1);

namespace DgInterview\Blocks\Tests;

use DgInterview\Blocks\BlockRegistry;
use DgInterview\Blocks\HeadingBlock;
use DgInterview\Blocks\HtmlElementDto;
use DgInterview\Blocks\LinkBlock;
use DgInterview\Blocks\ParagraphBlock;
use WP_UnitTestCase;

/**
 * Tests for the LinkBlock class.
 */
class LinkBlockTest extends WP_UnitTestCase {

	/**
	 * The block instance.
	 *
	 * @var LinkBlock
	 */
	private LinkBlock $block;

	/**
	 * Registry with child blocks registered for serialization tests.
	 *
	 * @var BlockRegistry
	 */
	private BlockRegistry $registry;

	/**
	 * Set up test fixtures.
	 *
	 * @return void
	 */
	public function setUp(): void {
		parent::setUp();
		$this->block    = new LinkBlock();
		$this->registry = new BlockRegistry();
		$this->registry->register( new ParagraphBlock() );
		$this->registry->register( new HeadingBlock() );
	}

	/**
	 * Renders the default href when attributes are omitted.
	 *
	 * @test
	 */
	public function renders_default_href_when_attributes_are_omitted(): void {
		$result = $this->block->render( array(), '' );

		$this->assertSame( '<a href="#"></a>', $result );
	}

	/**
	 * Renders explicit href and target attributes.
	 *
	 * @test
	 */
	public function renders_explicit_href_and_target_attributes(): void {
		$result = $this->block->render(
			array(
				'href'   => '/about',
				'target' => '_blank',
			),
			'About us'
		);

		$this->assertSame( '<a href="/about" target="_blank">About us</a>', $result );
	}

	/**
	 * Renders generic html attributes separately from href and target.
	 *
	 * @test
	 */
	public function renders_generic_html_attributes_separately_from_href_and_target(): void {
		$result = $this->block->render(
			array(
				'href'           => '/about',
				'htmlAttributes' => array(
					'id'     => 'cta-link',
					'class'  => 'button',
					'href'   => '/wrong',
					'target' => '_self',
				),
			),
			'About us'
		);

		$this->assertStringContainsString( 'href="/about"', $result );
		$this->assertStringContainsString( 'id="cta-link"', $result );
		$this->assertStringContainsString( 'class="button"', $result );
		$this->assertSame( 1, substr_count( $result, 'href="' ) );
		$this->assertSame( 0, substr_count( $result, 'target="' ) );
	}

	/**
	 * Preserves raw expressions in href and target during render.
	 *
	 * @test
	 */
	public function preserves_raw_expressions_in_href_and_target_during_render(): void {
		$result = $this->block->render(
			array(
				'href'   => '{this.slug}',
				'target' => '{this.title}',
			),
			'Link'
		);

		$this->assertSame( '<a href="{this.slug}" target="{this.title}">Link</a>', $result );
	}

	/**
	 * Serializes href and target as first-class block attributes.
	 *
	 * @test
	 */
	public function serializes_href_and_target_as_first_class_block_attributes(): void {
		$element = new HtmlElementDto(
			'a',
			'<p>About us</p>',
			'About us',
			array(
				'href'   => '/about',
				'target' => '_blank',
			)
		);

		$result = $this->block->serialize_from_html( $element, $this->registry );

		$this->assertStringContainsString( '"href":"\/about"', $result );
		$this->assertStringContainsString( '"target":"_blank"', $result );
		$this->assertStringNotContainsString( '"htmlAttributes":{"href"', $result );
	}

	/**
	 * Serializes non-special html attributes into the generic attributes bag.
	 *
	 * @test
	 */
	public function serializes_non_special_html_attributes_into_the_generic_attributes_bag(): void {
		$element = new HtmlElementDto(
			'a',
			'<p>About us</p>',
			'About us',
			array(
				'href'  => '/about',
				'id'    => 'cta-link',
				'class' => 'button',
			)
		);

		$result = $this->block->serialize_from_html( $element, $this->registry );

		$this->assertStringContainsString( '"href":"\/about"', $result );
		$this->assertStringContainsString( '"htmlAttributes":{"id":"cta-link","class":"button"}', $result );
		$this->assertStringNotContainsString( '"htmlAttributes":{"href"', $result );
	}

	/**
	 * Serializes nested child blocks inside the link.
	 *
	 * @test
	 */
	public function serializes_nested_child_blocks_inside_the_link(): void {
		$element = new HtmlElementDto(
			'a',
			'<h3>Title</h3><p>Body</p>',
			'TitleBody',
			array( 'href' => '/about' )
		);

		$result = $this->block->serialize_from_html( $element, $this->registry );

		$this->assertStringContainsString( '<!-- wp:dg-interview/link {"href":"\/about"} -->', $result );
		$this->assertStringContainsString( '<!-- wp:dg-interview/heading {"content":"Title","level":3} /-->', $result );
		$this->assertStringContainsString( '<!-- wp:dg-interview/paragraph {"content":"Body"} /-->', $result );
		$this->assertStringContainsString( '<!-- /wp:dg-interview/link -->', $result );
	}

	/**
	 * Omits default-valued attributes when they are absent.
	 *
	 * @test
	 */
	public function omits_default_valued_attributes_when_they_are_absent(): void {
		$element = new HtmlElementDto( 'a', '<p>About us</p>', 'About us' );

		$result = $this->block->serialize_from_html( $element, $this->registry );

		$this->assertStringNotContainsString( '"href"', $result );
		$this->assertStringNotContainsString( '"target"', $result );
	}

	/**
	 * Preserves raw expressions in href and target during serialization.
	 *
	 * @test
	 */
	public function preserves_raw_expressions_in_href_and_target_during_serialization(): void {
		$element = new HtmlElementDto(
			'a',
			'<p>Dynamic link</p>',
			'Dynamic link',
			array(
				'href'   => '{this.slug}',
				'target' => '{this.title}',
			)
		);

		$result = $this->block->serialize_from_html( $element, $this->registry );

		$this->assertStringContainsString( '"href":"{this.slug}"', $result );
		$this->assertStringContainsString( '"target":"{this.title}"', $result );
	}
}
