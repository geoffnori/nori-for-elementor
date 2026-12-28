/*! Nori: Slide-Fade-Blur. One-shot staggered entrance when a .slide-fade-blur-np container enters the viewport. */
(function (w, d) {
	'use strict';
	var N = w.NoriFE;
	if (!N) { return; }

	var opts = N.settings('slide-fade-blur', { duration: 650, stagger: 80, triggerOffset: 180, replay: false });
	var STEP = Number(opts.stagger);       // ms between children.
	var DURATION = Number(opts.duration);  // ms, matches --nori-sfb-duration.

	function children(parent) {
		var marked = parent.querySelectorAll('.cascade-item-np');
		if (marked.length) { return Array.prototype.slice.call(marked); }
		// Every direct child: Atomic widgets are bare tags, classic ones are .elementor-element wrappers.
		return Array.prototype.filter.call(parent.children, function (el) {
			return !el.classList.contains('cascade-ignore-np');
		});
	}

	function reveal(parent) {
		var items = children(parent);
		parent.classList.add('is-animating-np');
		items.forEach(function (el, i) { el.style.transitionDelay = (i * STEP) + 'ms'; });
		w.requestAnimationFrame(function () { parent.classList.add('is-visible-np'); });
		// Remove the delay and transition afterwards so hover effects are never slowed down.
		w.setTimeout(function () {
			items.forEach(function (el) { el.style.removeProperty('transition-delay'); });
			parent.classList.remove('is-animating-np');
		}, items.length * STEP + DURATION + 50);
	}

	N.start(function () {
		var still = N.reducedMotion() || !('IntersectionObserver' in w);
		var offset = Number(opts.triggerOffset);
		var waiting = []; // Containers that haven't come in yet.
		var queued = false;

		var io = still ? null : new w.IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					if (!opts.replay) { io.unobserve(entry.target); }
					if (!entry.target.classList.contains('is-visible-np')) { reveal(entry.target); }
				} else if (opts.replay && entry.boundingClientRect.top > 0) {
					// Scrolled back above it: hide again so it replays next time.
					entry.target.classList.remove('is-visible-np');
				}
			});
		}, { threshold: opts.replay ? 0 : 0.15, rootMargin: '0px 0px -' + offset + 'px 0px' });

		// Some containers can never have 15% showing above the trigger line, and would stay invisible: one
		// several screens tall (or any, on a screen hardly taller than the offset), and one at the very end
		// of the page. The first come in once they fill half of the space above the line, the last ones when
		// the page is scrolled to its end. Every other container is left to the observer.
		function check() {
			queued = false;
			if (!waiting.length) { return; }
			var vh = w.innerHeight, line = Math.max(vh - offset, vh / 4), atEnd = N.atPageEnd(), now = [];
			waiting = waiting.filter(function (p) {
				if (p.classList.contains('is-visible-np') || p.classList.contains('is-animating-np')) { return false; }
				var r = p.getBoundingClientRect();
				if (!r.height) { return true; } // Hidden for now (a closed tab or popup).
				var showing = Math.min(r.bottom, line) - Math.max(r.top, 0);
				var stuck = r.height * 0.15 > line / 2 || line > vh - offset;
				var seen = stuck && showing >= Math.min(r.height * 0.15, line / 2);
				var last = atEnd && r.top < vh && r.bottom > 0;
				if (seen || last) { now.push(p); return false; }
				return true;
			});
			now.forEach(function (p) {
				if (!opts.replay) { io.unobserve(p); }
				reveal(p);
			});
		}
		function schedule() {
			if (!queued) { queued = true; w.requestAnimationFrame(check); }
		}

		function add() {
			d.querySelectorAll('.slide-fade-blur-np').forEach(function (p) {
				if (p.noriSfb) { return; }
				p.noriSfb = true;
				if (still) { p.classList.add('is-visible-np'); return; }
				waiting.push(p);
				io.observe(p);
			});
			if (!still) { schedule(); }
		}

		add();
		if (!still) {
			w.addEventListener('scroll', schedule, { passive: true });
			w.addEventListener('resize', schedule, { passive: true });
			w.addEventListener('load', schedule);
		}
		// Containers added later (load more, a popup, a filter) are hidden by the CSS too: pick them up.
		if (w.MutationObserver) {
			var found = false;
			new w.MutationObserver(function () {
				if (found) { return; }
				found = true;
				w.requestAnimationFrame(function () { found = false; add(); });
			}).observe(d.body, { childList: true, subtree: true });
		}
	});
})(window, document);
