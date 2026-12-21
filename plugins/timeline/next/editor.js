/* "Najbliższe wydarzenie": the editor preview reads the calendar blocks of the post being
   edited, so it follows unsaved changes. The page itself is rendered by
   timeline_next_block_render() in ../timeline.php with the same rules. */
(function (blocks, element, blockEditor, data) {
	'use strict';

	var el = element.createElement;
	var useBlockProps = blockEditor.useBlockProps;
	var useSelect = data.useSelect;
	var GEN = ['stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia'];

	function parseDay(value) {
		var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
		return m ? { y: +m[1], m: +m[2], d: +m[3], s: value, date: new Date(+m[1], +m[2] - 1, +m[3]) } : null;
	}

	function collect(list, out) {
		list.forEach(function (block) {
			if (block.name === 'blogfeatures/timeline' && Array.isArray(block.attributes.events)) {
				out.push.apply(out, block.attributes.events);
			}
			if (block.innerBlocks && block.innerBlocks.length) {
				collect(block.innerBlocks, out);
			}
		});
		return out;
	}

	// Same as timeline_full_date() in timeline.php.
	function fullDate(a, b) {
		if (a.s === b.s) {
			return a.d + ' ' + GEN[a.m - 1] + ' ' + a.y;
		}
		if (a.y === b.y && a.m === b.m) {
			return a.d + '–' + b.d + ' ' + GEN[a.m - 1] + ' ' + a.y;
		}
		if (a.y === b.y) {
			return a.d + ' ' + GEN[a.m - 1] + ' – ' + b.d + ' ' + GEN[b.m - 1] + ' ' + b.y;
		}
		return a.d + ' ' + GEN[a.m - 1] + ' ' + a.y + ' – ' + b.d + ' ' + GEN[b.m - 1] + ' ' + b.y;
	}

	function findNext(events) {
		var now = new Date();
		var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
		var best = null;
		events.forEach(function (event) {
			var start = parseDay(event.startDate);
			if (!start) {
				return;
			}
			var end = parseDay(event.endDate);
			if (!end || end.s < start.s) {
				end = start;
			}
			if (end.date < today || (best && best.start.s <= start.s)) {
				return;
			}
			best = { event: event, start: start, end: end };
		});
		if (best) {
			var days = Math.round((best.start.date - today) / 864e5);
			best.when = days > 1 ? 'za ' + days + ' dni' : days === 1 ? 'jutro' : 'trwa';
		}
		return best;
	}

	function Edit() {
		var events = useSelect(function (select) {
			return collect(select('core/block-editor').getBlocks(), []);
		}, []);
		var next = findNext(events);

		if (!next) {
			return el('div', useBlockProps({ className: 'bf-kal-next is-empty' }),
				'Najbliższe wydarzenie: brak nadchodzących wydarzeń w blokach Kalendarium na tej stronie. Na stronie ten blok będzie wtedy niewidoczny.');
		}
		var place = (next.event.place || '').trim();
		return el('div', useBlockProps({ className: 'bf-kal-next' }),
			el('p', { className: 'bf-kal-next-label' }, 'Najbliższe wydarzenie · ', el('span', { className: 'bf-kal-next-when' }, next.when)),
			el(next.event.url ? 'a' : 'span', {
				className: 'bf-kal-next-title',
				href: next.event.url || undefined,
				onClick: function (e) { e.preventDefault(); }
			}, next.event.title || '(bez tytułu)'),
			el('p', { className: 'bf-kal-next-meta' }, fullDate(next.start, next.end) + (place ? ' · ' + place : ''))
		);
	}

	blocks.registerBlockType('blogfeatures/timeline-next', {
		edit: Edit,
		save: function () {
			return null;
		}
	});
})(window.wp.blocks, window.wp.element, window.wp.blockEditor, window.wp.data);
