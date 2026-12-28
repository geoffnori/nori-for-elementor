/*! Nori: Exit-Fade-Up. Scroll-linked fade for .exit-fade-up-np elements. */
(function (w, d) {
	'use strict';
	var N = w.NoriFE;
	if (!N) { return; }

	N.start(function () {
		var els = d.querySelectorAll('.exit-fade-up-np');
		if (!els.length || N.reducedMotion()) { return; }

		var opts = N.settings('exit-fade-up', { exitZone: 20, enterDistance: 200, exitShift: 30, enterShift: 40 });
		var ticking = false;
		var moved = []; // How far each element is shifted right now.

		function update() {
			var vh = w.innerHeight, y = w.pageYOffset, i, boxes = [];
			var exitZone = vh * Number(opts.exitZone) / 100;       // Top part of the viewport.
			var enter = Number(opts.enterDistance);                // Fully in this far above the bottom edge.
			// How much further the page can scroll (2px of slack for rounding).
			var left = Math.max(0, d.documentElement.scrollHeight - vh - y - 2);

			// Read every position first and write after, so the browser lays the page out once.
			for (i = 0; i < els.length; i++) { boxes.push(els[i].getBoundingClientRect()); }

			for (i = 0; i < els.length; i++) {
				var el = els[i], top = boxes[i].top, bottom = boxes[i].bottom, shift = moved[i] || 0;
				var exit = exitZone, span = enter, p;
				// The first things on a page start inside the exit zone, and the last ones can't scroll all the
				// way through the entrance. Their zone ends where they can get to, so they are always
				// shown in full at the very top and the very end of the page.
				var start = bottom - shift + y, reach = vh - (top - shift) + left;
				if (start > 0 && start < exitZone) { exit = start; bottom -= shift; }
				if (reach > 0 && reach < enter) { span = reach; top -= shift; }

				if (bottom < exit) {
					p = Math.max(0, Math.min(1, (exit - bottom) / exit));
					moved[i] = -Number(opts.exitShift) * p;
					el.style.opacity = String(1 - p);
					el.style.transform = 'translateY(' + moved[i] + 'px)';
				} else if (top > vh - span) {
					p = Math.max(0, Math.min(1, (vh - top) / span));
					moved[i] = Number(opts.enterShift) * (1 - p);
					el.style.opacity = String(p);
					el.style.transform = 'translateY(' + moved[i] + 'px)';
				} else {
					moved[i] = 0;
					el.style.removeProperty('opacity');
					el.style.removeProperty('transform');
				}
			}
			ticking = false;
		}

		function schedule() {
			if (!ticking) {
				ticking = true;
				w.requestAnimationFrame(update);
			}
		}

		w.addEventListener('scroll', schedule, { passive: true });
		w.addEventListener('resize', schedule, { passive: true });
		w.addEventListener('load', schedule); // Images and fonts have their real height now.
		update();
	});
})(window, document);
