import { registerBlockType } from '@wordpress/blocks';
import {
	InnerBlocks,
	InspectorControls,
	useBlockProps,
	useInnerBlocksProps,
} from '@wordpress/block-editor';
import { PanelBody, TextControl } from '@wordpress/components';
import { BLOCK_PREFIX } from '../../block-names';
import {
	HtmlAttributesPanel,
	type HtmlAttributeField,
} from '../shared/html-attributes-panel';

interface LinkBlockAttributes {
	href: string;
	target: string;
	htmlAttributes: Record<string, string>;
}

interface EditProps {
	attributes: LinkBlockAttributes;
	setAttributes: (attrs: Partial<LinkBlockAttributes>) => void;
}

const HTML_ATTRIBUTE_FIELDS: HtmlAttributeField[] = [
	{ key: 'id', label: 'ID' },
	{ key: 'class', label: 'Class' },
	{ key: 'style', label: 'Style' },
];

const Edit = ({ attributes, setAttributes }: EditProps) => {
	const { href, target, htmlAttributes } = attributes;
	const blockProps = useBlockProps();
	const innerBlocksProps = useInnerBlocksProps(blockProps);

	return (
		<>
			<InspectorControls>
				<PanelBody title="Settings">
					<TextControl
						label="Href"
						value={href}
						onChange={(value: string) => setAttributes({ href: value || '#' })}
					/>
					<TextControl
						label="Target"
						value={target}
						onChange={(value: string) => setAttributes({ target: value })}
					/>
				</PanelBody>
				<HtmlAttributesPanel
					htmlAttributes={htmlAttributes}
					fields={HTML_ATTRIBUTE_FIELDS}
					onChange={(nextAttributes) =>
						setAttributes({ htmlAttributes: nextAttributes })
					}
				/>
			</InspectorControls>
			<a {...innerBlocksProps} href={href || '#'} target={target || undefined} />
		</>
	);
};

const Save = () => {
	return <InnerBlocks.Content />;
};

export default function registerLinkBlock() {
	registerBlockType(`${BLOCK_PREFIX}/link`, {
		apiVersion: 3,
		title: 'DG Link',
		category: 'dg-interview',
		icon: 'admin-links',
		description: 'A link block with first-class href and target attributes.',
		attributes: {
			href: {
				type: 'string' as const,
				default: '#',
			},
			target: {
				type: 'string' as const,
				default: '',
			},
			htmlAttributes: {
				type: 'object' as const,
				default: {},
			},
		},
		supports: {
			html: false,
		},
		edit: Edit,
		save: Save,
	});
}
