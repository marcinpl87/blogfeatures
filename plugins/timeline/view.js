/* Calendar filters and the "Najbliższe wydarzenie" countdown. The page is complete without
   this script: every event is listed and the filter bars stay hidden. */
(function () {
	'use strict';

	function each(list, fn) {
		Array.prototype.forEach.call(list, fn);
	}

	function setupCalendar(root) {
		var nav = root.querySelector('.bf-kal-nav');
		if (!nav) {
			return;
		}
		var cards = root.querySelectorAll('.bf-kal-card');
		var monthsRow = nav.querySelector('.bf-kal-months');
		var state = { year: 0, month: -1, filter: 'all' };

		function matches(card, anyMonth) {
			if (state.year && +card.getAttribute('data-year') !== state.year) {
				return false;
			}
			if (state.filter !== 'all' && (' ' + card.getAttribute('data-tags') + ' ').indexOf(' ' + state.filter + ' ') < 0) {
				return false;
			}
			return anyMonth || state.month < 0 || card.getAttribute('data-month') === String(state.month);
		}

		function draw() {
			each(nav.querySelectorAll('[data-kal-year]'), function (b) {
				b.setAttribute('aria-pressed', +b.getAttribute('data-kal-year') === state.year ? 'true' : 'false');
			});
			each(nav.querySelectorAll('[data-kal-filter]'), function (b) {
				b.setAttribute('aria-pressed', b.getAttribute('data-kal-filter') === state.filter ? 'true' : 'false');
			});
			monthsRow.hidden = monthsRow.hasAttribute('data-needs-year') && !state.year;
			each(monthsRow.querySelectorAll('[data-kal-month]'), function (b) {
				var month = b.getAttribute('data-kal-month');
				var count = 0;
				each(cards, function (card) {
					if (card.getAttribute('data-month') === month && matches(card, true)) {
						count++;
					}
				});
				b.setAttribute('aria-pressed', month === String(state.month) ? 'true' : 'false');
				b.classList.toggle('has-events', count > 0);
				b.querySelector('.bf-kal-month-count').textContent = count ? count + ' wyd.' : '–';
			});

			var any = false;
			each(cards, function (card) {
				card.hidden = !matches(card, false);
				any = any || !card.hidden;
			});
			each(root.querySelectorAll('.bf-kal-month, .bf-kal-year'), function (group) {
				group.hidden = !group.querySelector('.bf-kal-card:not([hidden])');
			});
			root.querySelector('.bf-kal-empty').hidden = any;
		}

		nav.addEventListener('click', function (e) {
			var b = e.target.closest('button');
			if (!b) {
				return;
			}
			if (b.hasAttribute('data-kal-year')) {
				state.year = +b.getAttribute('data-kal-year');
				state.month = -1;
			} else if (b.hasAttribute('data-kal-month')) {
				var month = +b.getAttribute('data-kal-month');
				state.month = state.month === month ? -1 : month;
			} else if (b.hasAttribute('data-kal-filter')) {
				state.filter = b.getAttribute('data-kal-filter');
				state.month = -1;
			}
			draw();
		});

		nav.hidden = false;
		draw();
	}

	function parseDay(value) {
		var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
		return m ? new Date(+m[1], +m[2] - 1, +m[3]) : null;
	}

	// Same rule as timeline_countdown() in timeline.php.
	function updateCountdown(box) {
		var start = parseDay(box.getAttribute('data-start'));
		var end = parseDay(box.getAttribute('data-end'));
		var when = box.querySelector('.bf-kal-next-when');
		if (!start || !end || !when) {
			return;
		}
		var now = new Date();
		var today = new Date(now.getFullYear(), now.getMonth(), now.getDate());
		if (end < today) {
			return; // A cached page from before the event ended; leave the server's text.
		}
		var days = Math.round((start - today) / 864e5);
		when.textContent = days > 1 ? 'za ' + days + ' dni' : days === 1 ? 'jutro' : 'trwa';
	}

	function init() {
		each(document.querySelectorAll('.bf-kal'), setupCalendar);
		each(document.querySelectorAll('.bf-kal-next[data-start]'), updateCountdown);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
