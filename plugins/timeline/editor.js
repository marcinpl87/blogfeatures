(function (blocks, element, blockEditor, components) {
	'use strict';

	var el = element.createElement;
	var useState = element.useState;
	var useBlockProps = blockEditor.useBlockProps || function (extra) {
		return extra || {};
	};
	var TextControl = components.TextControl;
	var TextareaControl = components.TextareaControl;
	var ToggleControl = components.ToggleControl;
	var Button = components.Button;
	var Dropdown = components.Dropdown;
	var DatePicker = components.DatePicker;
	var BaseControl = components.BaseControl;
	var SelectControl = components.SelectControl;
	var PanelBody = components.PanelBody;
	var InspectorControls = blockEditor.InspectorControls;

	// Same keys and labels as timeline_categories() in timeline.php.
	var CATEGORIES = [
		{ value: '', label: '— bez kategorii —' },
		{ value: 'szkolenie', label: 'Szkolenie' },
		{ value: 'konferencja', label: 'Konferencja' },
		{ value: 'mlodziez', label: 'Młodzież i studenci' }
	];
	var DEFAULT_LEGEND = 'Wydarzenia pod patronatem Living Stream Ministry';

	// Same words and format as timeline_format_date_range() in timeline.php.
	var MONTHS = ['stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia'];
	var DAY_MS = 86400000;

	function todayString() {
		var now = new Date();
		var pad = function (n) { return (n < 10 ? '0' : '') + n; };
		return now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate());
	}

	// Same rule as timeline_event_is_past() in timeline.php: past once the last day is before today.
	function isPast(event, today) {
		if (!parseDay(event.startDate)) {
			return false;
		}
		var end = parseDay(event.endDate) && event.endDate >= event.startDate ? event.endDate : event.startDate;
		return end < today;
	}

	function parseDay(value) {
		var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
		if (!m) {
			return null;
		}
		return { y: +m[1], m: +m[2], d: +m[3] };
	}

	function formatRange(start, end, withYear) {
		var a = parseDay(start);
		var b = parseDay(end) || a;
		if (!a) {
			return '';
		}
		var yearA = withYear ? ' ' + a.y : '';
		var yearB = withYear ? ' ' + b.y : '';
		if (a.y === b.y && a.m === b.m && a.d === b.d) {
			return a.d + ' ' + MONTHS[a.m - 1] + yearA;
		}
		if (a.y === b.y && a.m === b.m) {
			return a.d + ' - ' + b.d + ' ' + MONTHS[b.m - 1] + yearB;
		}
		if (a.y === b.y) {
			return a.d + ' ' + MONTHS[a.m - 1] + ' - ' + b.d + ' ' + MONTHS[b.m - 1] + yearB;
		}
		return a.d + ' ' + MONTHS[a.m - 1] + ' ' + a.y + ' - ' + b.d + ' ' + MONTHS[b.m - 1] + ' ' + b.y;
	}

	function toUtc(value) {
		var p = parseDay(value);
		return p ? Date.UTC(p.y, p.m - 1, p.d) : NaN;
	}

	/**
	 * One calendar for the whole range. The first click sets the first day,
	 * the second click sets the last day. Clicking the same day twice gives a one-day event.
	 */
	function DateRangeField(props) {
		var start = props.start || '';
		var end = props.end || start;
		var onChange = props.onChange;
		var phaseState = useState('start');
		var phase = phaseState[0];
		var setPhase = phaseState[1];

		var marks = [];
		if (start) {
			var from = toUtc(start);
			var to = toUtc(end);
			for (var t = from; t <= to && marks.length < 120; t += DAY_MS) {
				var day = new Date(t);
				marks.push({ date: new Date(day.getUTCFullYear(), day.getUTCMonth(), day.getUTCDate()) });
			}
		}

		function pick(value) {
			var day = (value || '').slice(0, 10);
			if (phase === 'start' || !start || toUtc(day) < toUtc(start)) {
				onChange(day, day);
				setPhase('end');
				return;
			}
			onChange(start, day);
			setPhase('start');
		}

		var summary = start ? formatRange(start, end, true) : 'Wybierz daty';
		var single = start && start === end;

		return el(BaseControl, {
			label: 'Data',
			help: props.legacy && !start ? 'Poprzednia data (tekst): ' + props.legacy + '. Wybierz daty w kalendarzu.' : null,
			__nextHasNoMarginBottom: true
		},
			el(Dropdown, {
				className: 'bf-timeline-range',
				contentClassName: 'bf-timeline-range-popover',
				popoverProps: { placement: 'bottom-start' },
				onToggle: function (open) {
					if (open) {
						setPhase('start');
					}
				},
				renderToggle: function (o) {
					return el(Button, {
						variant: 'secondary',
						icon: 'calendar-alt',
						onClick: o.onToggle,
						'aria-expanded': o.isOpen
					}, summary + (single ? ' (1 dzień)' : ''));
				},
				renderContent: function (o) {
					return el('div', { className: 'bf-timeline-range-body' },
						el('p', { className: 'bf-timeline-range-step' },
							phase === 'start'
								? 'Kliknij pierwszy dzień wydarzenia.'
								: 'Kliknij ostatni dzień. Ten sam dzień = wydarzenie jednodniowe.'),
						el(DatePicker, {
							currentDate: start ? start + 'T12:00:00' : undefined,
							onChange: pick,
							events: marks,
							startOfWeek: 1
						}),
						el('div', { className: 'bf-timeline-range-footer' },
							el('strong', null, start ? formatRange(start, end, true) : '—'),
							el('div', null,
								start && !single ? el(Button, {
									variant: 'tertiary',
									onClick: function () {
										onChange(start, start);
										setPhase('start');
									}
								}, 'Tylko 1 dzień') : null,
								el(Button, { variant: 'primary', onClick: o.onClose }, 'Gotowe')
							)
						)
					);
				}
			})
		);
	}

	function blankEvent() {
		return {
			title: '',
			url: '',
			newTab: true,
			highlighted: false,
			category: '',
			place: '',
			inPoland: false,
			online: false,
			description: '',
			startDate: '',
			endDate: ''
		};
	}

	function eventName(event, index) {
		var title = (event.title || '').trim();
		var date = event.startDate ? formatRange(event.startDate, event.endDate, false) : (event.date || '').trim();
		return (index + 1) + '. ' + (title || '(bez tytułu)') + (date ? ' — ' + date : '');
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

	function toggle(label, help, checked, onChange) {
		return el(ToggleControl, {
			label: label,
			help: help,
			checked: !!checked,
			onChange: onChange,
			__nextHasNoMarginBottom: true
		});
	}

	function Edit(props) {
		var attributes = props.attributes;
		var setAttributes = props.setAttributes;
		var events = Array.isArray(attributes.events) ? attributes.events : [];
		var openState = useState(null);
		var openIndex = openState[0];
		var setOpenIndex = openState[1];
		var blockProps = useBlockProps({ className: 'bf-timeline-editor' });

		function commit(next, open) {
			setAttributes({ events: next });
			if (open !== undefined) {
				setOpenIndex(open);
			}
		}

		function patch(index, changes) {
			setAttributes({
				events: events.map(function (event, i) {
					return i === index ? Object.assign({}, event, changes) : event;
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
			if (target < 0 || target >= events.length) {
				return;
			}
			var next = events.slice();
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
			var next = events.filter(function (_, i) {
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
			commit(events.concat([blankEvent()]), events.length);
		}

		var today = todayString();
		var children = [
			el('p', { className: 'bf-timeline-editor-hint', key: 'hint' }, 'Każde wydarzenie to jeden kafelek. Na stronie wydarzenia są pogrupowane latami i miesiącami według daty rozpoczęcia, niezależnie od kolejności tej listy. Zakończone wydarzenia są ukryte, chyba że w ustawieniach bloku (panel boczny) włączysz „Pokazuj zakończone”. Ta lista należy tylko do tego bloku.')
		];

		events.forEach(function (event, index) {
			var expanded = openIndex === index;
			var fields = null;
			if (expanded) {
				fields = el('div', { className: 'bf-timeline-editor-fields' },
					text('Tytuł', event.title, setter(index, 'title')),
					el(DateRangeField, {
						start: event.startDate,
						end: event.endDate,
						legacy: event.date,
						onChange: function (startDate, endDate) {
							patch(index, { startDate: startDate, endDate: endDate });
						}
					}),
					el(SelectControl, {
						label: 'Kategoria',
						help: 'Etykieta na kafelku i filtr na stronie.',
						value: event.category || '',
						options: CATEGORIES,
						onChange: setter(index, 'category'),
						__nextHasNoMarginBottom: true,
						__next40pxDefaultSize: true
					}),
					text('Miejsce', event.place, setter(index, 'place'), { placeholder: 'np. Warszawa (online), Anaheim, USA' }),
					toggle('W Polsce', 'Pokazuj w filtrze „W Polsce”.', event.inPoland, setter(index, 'inPoland')),
					toggle('Online', 'Pokazuj w filtrze „Online”.', event.online, setter(index, 'online')),
					text('Link w tytule (opcjonalnie)', event.url, setter(index, 'url'), { placeholder: 'https://…', type: 'url' }),
					event.url ? toggle('Otwieraj link w nowej karcie', null, event.newTab, setter(index, 'newTab')) : null,
					el(TextareaControl, {
						label: 'Dodatkowe informacje (opcjonalnie)',
						help: 'Np. e-mail do zapisów. Każda linia to osobny wiersz. Można użyć <a href="…">, <strong> i <em>.',
						value: event.description || '',
						rows: 4,
						onChange: setter(index, 'description'),
						__nextHasNoMarginBottom: true
					}),
					toggle('Wydarzenie LSM (wyróżnione)', 'Jasnoniebieskie tło kafelka, objaśnione legendą nad listą.', event.highlighted, setter(index, 'highlighted'))
				);
			}

			var past = isPast(event, today);
			children.push(el('div', {
				className: 'bf-timeline-editor-item' + (event.highlighted ? ' is-highlighted' : '') + (past ? ' is-past' : ''),
				key: 'event-' + index
			},
				el('div', { className: 'bf-timeline-editor-bar' },
					el('button', {
						type: 'button',
						className: 'bf-timeline-editor-toggle',
						'aria-expanded': expanded ? 'true' : 'false',
						onClick: function () {
							setOpenIndex(expanded ? null : index);
						}
					}, (expanded ? '▾ ' : '▸ ') + eventName(event, index),
						past ? el('span', { className: 'bf-timeline-editor-past' }, attributes.showPast ? 'Zakończone – wyszarzone na stronie' : 'Zakończone – niewidoczne na stronie') : null
					),
					el('div', { className: 'bf-timeline-editor-actions' },
						el(Button, {
							icon: 'arrow-up-alt2',
							label: 'W górę',
							showTooltip: true,
							disabled: index === 0,
							onClick: function () { move(index, -1); }
						}),
						el(Button, {
							icon: 'arrow-down-alt2',
							label: 'W dół',
							showTooltip: true,
							disabled: index === events.length - 1,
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
		}, 'Dodaj wydarzenie'));

		var settings = el(InspectorControls, { key: 'settings' },
			el(PanelBody, { title: 'Ustawienia kalendarium' },
				toggle('Pokazuj zakończone', 'Zakończone wydarzenia zostają na stronie, wyszarzone, z etykietą „Zakończone”.', attributes.showPast, function (value) {
					setAttributes({ showPast: value });
				}),
				el('div', { style: { height: 16 } }),
				text('Legenda wyróżnionych wydarzeń', attributes.legend, function (value) {
					setAttributes({ legend: value });
				}, { help: 'Tekst obok jasnoniebieskiego kwadratu nad listą. Pusty = bez legendy.' })
			)
		);

		return el('div', blockProps, [settings].concat(children));
	}

	blocks.registerBlockType('blogfeatures/timeline', {
		title: 'Kalendarium (oś czasu)',
		icon: 'calendar-alt',
		category: 'widgets',
		description: 'Kalendarium wydarzeń pogrupowane latami i miesiącami, z filtrami. Każdy blok ma własną listę wydarzeń.',
		keywords: ['timeline', 'kalendarium', 'oś czasu', 'wydarzenia', 'events'],
		attributes: {
			events: { type: 'array', default: [] },
			showPast: { type: 'boolean', default: false },
			legend: { type: 'string', default: DEFAULT_LEGEND }
		},
		supports: { html: false, align: ['wide', 'full'] },
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp.blocks, window.wp.element, window.wp.blockEditor || window.wp.editor, window.wp.components);
