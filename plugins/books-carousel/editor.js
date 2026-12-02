(function (blocks, element, blockEditor, components) {
	'use strict';

	var el = element.createElement;
	var useState = element.useState;
	var useBlockProps = blockEditor.useBlockProps || function (extra) {
		return extra || {};
	};
	var MediaUpload = blockEditor.MediaUpload;
	var MediaUploadCheck = blockEditor.MediaUploadCheck || function (props) {
		return props.children;
	};
	var TextControl = components.TextControl;
	var TextareaControl = components.TextareaControl;
	var Button = components.Button;

	function blankItem() {
		return {
			tag: '',
			price: '',
			image: '',
			imageId: 0,
			title: '',
			description: '',
			author: '',
			buttonLabel: 'Poznaj książkę',
			buttonUrl: ''
		};
	}

	function itemName(item, index) {
		var title = (item.title || '').trim();
		return (index + 1) + '. ' + (title || '(bez tytułu)');
	}

	function text(label, value, onChange, extra) {
		return el(TextControl, Object.assign({
			label: label,
			value: value || '',
			onChange: onChange,
			__nextHasNoMarginBottom: true,
			__next40pxDefaultSize: true
		}, extra || {}));
	}

	function Edit(props) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var items = Array.isArray(attributes.items) ? attributes.items : [];
		var openState = useState(null);
		var openIndex = openState[0];
		var setOpenIndex = openState[1];
		var blockProps = useBlockProps({ className: 'bf-books-editor' });

		function commit(next, open) {
			setAttributes({ items: next });
			if (open !== undefined) {
				setOpenIndex(open);
			}
		}

		function patch(index, changes) {
			setAttributes({
				items: items.map(function (item, i) {
					return i === index ? Object.assign({}, item, changes) : item;
				})
			});
		}

		function setter(index, key) {
			return function (value) {
				var changes = {};
				changes[key] = value;
				patch(index, changes);
			};
		}

		function move(index, delta) {
			var target = index + delta;
			if (target < 0 || target >= items.length) {
				return;
			}
			var next = items.slice();
			var swapped = next[target];
			next[target] = next[index];
			next[index] = swapped;
			var open = openIndex;
			if (openIndex === index) {
				open = target;
			} else if (openIndex === target) {
				open = index;
			}
			commit(next, open);
		}

		function remove(index) {
			var next = items.filter(function (_, i) {
				return i !== index;
			});
			var open = openIndex;
			if (openIndex === index) {
				open = null;
			} else if (openIndex !== null && openIndex > index) {
				open = openIndex - 1;
			}
			commit(next, open);
		}

		function add() {
			commit(items.concat([blankItem()]), items.length);
		}

		function imagePicker(item, index) {
			if (!MediaUpload) {
				return null;
			}
			return el(MediaUploadCheck, null,
				el(MediaUpload, {
					allowedTypes: ['image'],
					value: item.imageId || undefined,
					onSelect: function (media) {
						var sizes = media.sizes || {};
						var pick = sizes.large || sizes.full || media;
						patch(index, {
							image: pick.url || media.url || '',
							imageId: media.id || 0,
							title: item.title || media.title || ''
						});
					},
					render: function (o) {
						return el(Button, { variant: 'secondary', onClick: o.open },
							item.image ? 'Zmień obraz' : 'Wybierz z biblioteki');
					}
				})
			);
		}

		var children = [
			el('p', { className: 'bf-books-editor-hint', key: 'hint' }, 'Każdy kafelek to jedna książka w karuzeli. Ta lista należy tylko do tego bloku.'),
			el('div', { key: 'heading' }, text('Nagłówek (opcjonalnie)', attributes.heading, function (value) {
				setAttributes({ heading: value });
			}))
		];

		items.forEach(function (item, index) {
			var expanded = openIndex === index;
			var fields = null;
			if (expanded) {
				fields = el('div', { className: 'bf-books-editor-fields' },
					text('Tytuł', item.title, setter(index, 'title')),
					text('Autor', item.author, setter(index, 'author')),
					el('div', { className: 'bf-books-editor-row' },
						text('Etykieta (tag)', item.tag, setter(index, 'tag'), { placeholder: 'Druk' }),
						text('Cena', item.price, setter(index, 'price'), { placeholder: '35,00 zł' })
					),
					el('div', { className: 'bf-books-editor-image' },
						item.image ? el('img', { src: item.image, alt: '' }) : null,
						el('div', { className: 'bf-books-editor-image-controls' },
							text('Adres obrazu', item.image, function (value) {
								patch(index, { image: value, imageId: 0 });
							}, { placeholder: 'https://…' }),
							imagePicker(item, index)
						)
					),
					el(TextareaControl, {
						label: 'Opis',
						value: item.description || '',
						rows: 4,
						onChange: setter(index, 'description'),
						__nextHasNoMarginBottom: true
					}),
					el('div', { className: 'bf-books-editor-row' },
						text('Tekst przycisku', item.buttonLabel, setter(index, 'buttonLabel'), { placeholder: 'Poznaj książkę' }),
						text('Adres przycisku', item.buttonUrl, setter(index, 'buttonUrl'), { placeholder: 'https://… lub /strona/' })
					)
				);
			}

			children.push(el('div', { className: 'bf-books-editor-item', key: 'item-' + index },
				el('div', { className: 'bf-books-editor-bar' },
					item.image ? el('img', { className: 'bf-books-editor-thumb', src: item.image, alt: '' }) : el('span', { className: 'bf-books-editor-thumb' }),
					el('button', {
						type: 'button',
						className: 'bf-books-editor-toggle',
						'aria-expanded': expanded ? 'true' : 'false',
						onClick: function () {
							setOpenIndex(expanded ? null : index);
						}
					}, (expanded ? '▾ ' : '▸ ') + itemName(item, index)),
					el('div', { className: 'bf-books-editor-actions' },
						el(Button, {
							icon: 'arrow-up-alt2',
							label: 'W lewo / w górę',
							showTooltip: true,
							disabled: index === 0,
							onClick: function () { move(index, -1); }
						}),
						el(Button, {
							icon: 'arrow-down-alt2',
							label: 'W prawo / w dół',
							showTooltip: true,
							disabled: index === items.length - 1,
							onClick: function () { move(index, 1); }
						}),
						el(Button, {
							icon: 'no-alt',
							label: 'Usuń',
							showTooltip: true,
							isDestructive: true,
							onClick: function () { remove(index); }
						})
					)
				),
				fields
			));
		});

		children.push(el(Button, {
			key: 'add',
			variant: 'primary',
			onClick: add
		}, 'Dodaj książkę'));

		return el('div', blockProps, children);
	}

	blocks.registerBlockType('blogfeatures/books-carousel', {
		title: 'Karuzela książek',
		icon: 'book-alt',
		category: 'widgets',
		description: 'Przewijana karuzela kafelków z książkami. Każdy blok ma własną listę.',
		keywords: ['carousel', 'karuzela', 'książki', 'books', 'slider'],
		attributes: {
			heading: { type: 'string', default: '' },
			items: { type: 'array', default: [] }
		},
		supports: { html: false, align: ['wide', 'full'] },
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp.blocks, window.wp.element, window.wp.blockEditor || window.wp.editor, window.wp.components);
