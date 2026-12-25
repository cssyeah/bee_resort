/**
 * Bee Resort: header on scroll, sliders, slideshows, filters, lightbox, newsletter, reveal on scroll.
 * No dependency (only the slideshow uses jQuery and Owl Carousel). Texts come from the markup, the behaviour from data-* attributes.
 */
(() => {
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const smooth = calm ? 'auto' : 'smooth';

  // Header: hidden on scroll down, back on scroll up.
  const header = document.querySelector('.has-sticky-header .bee-header');

  if (header) {
    let last = scrollY;
    addEventListener('scroll', () => {
      const y = scrollY;
      if (Math.abs(y - last) < 6) return;
      header.classList.toggle('is-hidden', y > last && y > 400 && !header.contains(document.activeElement));
      last = y;
    }, { passive: true });
    header.addEventListener('focusin', () => header.classList.remove('is-hidden'));
  }

  // Sliders: native scrolling (touch, keyboard), arrows and counter.
  $$('[data-slider]').forEach((slider) => {
    const track = slider.querySelector('.br-slider-track');
    const slides = track.children;
    const [prev, next] = ['prev', 'next'].map((name) => slider.querySelector(`[data-${name}]`));
    const count = slider.querySelector('.br-slider-count');
    const rtl = getComputedStyle(track).direction === 'rtl' ? -1 : 1;
    const pad = (n) => String(n).padStart(2, '0');
    const step = () => slides[0].offsetWidth + parseFloat(getComputedStyle(track).columnGap || 0);

    const update = () => {
      const max = track.scrollWidth - track.clientWidth;
      const x = Math.abs(track.scrollLeft);
      slider.classList.toggle('is-static', max <= 2);
      prev.disabled = x <= 2;
      next.disabled = x >= max - 2;
      count.textContent = `${pad(x >= max - 2 && max > 2 ? slides.length : Math.min(Math.round(x / step()) + 1, slides.length))} / ${pad(slides.length)}`;
    };

    prev.addEventListener('click', () => track.scrollBy({ left: -step() * rtl, behavior: smooth }));
    next.addEventListener('click', () => track.scrollBy({ left: step() * rtl, behavior: smooth }));
    track.addEventListener('scroll', update, { passive: true });
    new ResizeObserver(update).observe(track);
  });

  // Slideshows: Owl Carousel (add-ons/owl-carousel), loaded after this file by the flex layout "slideshow".
  const slideshow = (track) => {
    const $ = window.jQuery;
    const o = JSON.parse(track.dataset.slideshow);
    const label = (text, sign) => `<span aria-hidden="true">${sign}</span><span class="visually-hidden">${text}</span>`;
    const dots = () => $$('.owl-dot', track);
    const ring = '<svg viewBox="0 0 36 36" aria-hidden="true"><circle cx="18" cy="18" r="16"/><circle class="br-ring" cx="18" cy="18" r="16" pathLength="1"/></svg>';
    const auto = o.autoplay && !calm;
    const holds = new Set();
    let clock;

    // Automatic change: one animation is both the timer and the line around the active dot, so they always agree.
    const start = () => {
      clock?.cancel();
      if (!auto) return;
      const line = o.progress && track.querySelector('.owl-dot.active .br-ring');
      clock = (line || track).animate(line ? [{ strokeDashoffset: 1 }, { strokeDashoffset: 0 }] : [], { duration: o.interval + o.speed, fill: 'forwards' });
      clock.onfinish = () => owl.trigger('next.owl.carousel', [o.speed]);
      if (holds.size) clock.pause();
    };
    const hold = (reason, on) => {
      holds[on ? 'add' : 'delete'](reason);
      if (clock?.playState === 'finished') return;
      if (holds.size) clock?.pause(); else clock?.play();
    };

    // Hidden slides (and the copies made for the loop) cannot take the focus.
    const update = () => {
      $$('.owl-item', track).forEach((item) => { item.inert = !item.classList.contains('active'); });
      dots().forEach((dot, i) => {
        const button = dot.matches('button') ? dot : dot.querySelector('button');
        button.removeAttribute('role');
        if (o.ring && !dot.querySelector('svg')) dot.querySelector('span').innerHTML = ring;
        if (!button.textContent.trim()) button.setAttribute('aria-label', `${o.slide} ${i + 1}`);
        button.setAttribute('aria-current', String(dot.classList.contains('active')));
      });
    };

    const owl = $(track).on('initialized.owl.carousel translated.owl.carousel refreshed.owl.carousel', () => setTimeout(update))
      .on('initialized.owl.carousel', () => setTimeout(start))
      .on('changed.owl.carousel', (event) => { if (event.property.name === 'position') setTimeout(start); })
      .on('drag.owl.carousel', () => hold('drag', true))
      .on('dragged.owl.carousel', () => hold('drag', false));
    owl.owlCarousel({
      items: 1,
      nav: o.nav,
      dots: o.dots,
      dotsData: o.dotsData,
      loop: o.loop,
      rewind: !o.loop && o.autoplay,
      mouseDrag: o.drag,
      rtl: document.documentElement.dir === 'rtl',
      smartSpeed: calm ? 1 : o.speed,
      animateOut: o.fade && !calm ? 'br-fade-out' : false,
      navElement: 'button type="button"',
      navText: [label(o.prev, '\u2190'), label(o.next, '\u2192')],
    });

    track.style.setProperty('--br-speed', `${o.speed}ms`);
    track.addEventListener('keydown', (event) => {
      const rtl = document.documentElement.dir === 'rtl';
      if (event.key === 'ArrowRight') owl.trigger(rtl ? 'prev.owl.carousel' : 'next.owl.carousel');
      if (event.key === 'ArrowLeft') owl.trigger(rtl ? 'next.owl.carousel' : 'prev.owl.carousel');
    });
    if (o.pause) {
      track.addEventListener('pointerenter', (event) => { if (event.pointerType === 'mouse') hold('hover', true); });
      track.addEventListener('pointerleave', () => hold('hover', false));
    }
    // A visitor who uses the slideshow with the keyboard is not interrupted.
    track.addEventListener('focusin', (event) => { if (event.target.matches(':focus-visible')) hold('focus', true); });
    track.addEventListener('focusout', () => hold('focus', false));
  };

  addEventListener('DOMContentLoaded', () => { if (window.jQuery?.fn.owlCarousel) $$('[data-slideshow]').forEach(slideshow); });

  // Filter buttons of a grid or gallery.
  $$('[data-filter-for]').forEach((group) => {
    const items = $$('[data-category]', document.getElementById(group.dataset.filterFor));
    const buttons = $$('[data-filter]', group);

    buttons.forEach((button) => button.addEventListener('click', () => {
      buttons.forEach((other) => {
        other.classList.toggle('is-active', other === button);
        other.setAttribute('aria-pressed', String(other === button));
      });
      items.forEach((item) => { item.hidden = button.dataset.filter !== '*' && item.dataset.category !== button.dataset.filter; });
    }));
  });

  // Lightbox: the photos of the same gallery, with arrows.
  const zooms = $$('[data-lightbox]');

  if (zooms.length) {
    const box = document.createElement('dialog');
    box.className = 'br-lightbox';
    box.innerHTML = '<img alt=""><button type="button" class="is-close" aria-label="Close">&#10005;</button>'
      + '<button type="button" class="is-prev" aria-label="Previous">&larr;</button><button type="button" class="is-next" aria-label="Next">&rarr;</button>';
    document.body.append(box);

    const image = box.querySelector('img');
    let set = [];
    let index = 0;

    const show = (i) => {
      index = (i + set.length) % set.length;
      image.src = set[index].href;
      image.alt = set[index].querySelector('img').alt;
    };

    zooms.forEach((link) => link.addEventListener('click', (event) => {
      event.preventDefault();
      const gallery = link.closest('.br-gallery, .br-room-gallery') || link.parentElement;
      set = $$('[data-lightbox]', gallery).filter((item) => item.offsetParent);
      box.classList.toggle('is-single', set.length < 2);
      show(set.indexOf(link));
      box.showModal();
    }));

    box.addEventListener('click', (event) => {
      if (event.target.closest('.is-prev')) show(index - 1);
      else if (event.target.closest('.is-next')) show(index + 1);
      else if (event.target !== image) box.close();
    });
    box.addEventListener('keydown', (event) => {
      if (event.key === 'ArrowLeft') show(index - 1);
      if (event.key === 'ArrowRight') show(index + 1);
    });
  }

  // Newsletter without a mailing service: only the thank-you message. With one: message after sending (new tab).
  $$('.br-newsletter').forEach((form) => form.addEventListener('submit', (event) => {
    if ('demoForm' in form.dataset) event.preventDefault();
    form.querySelector('.br-form-note').hidden = false;
    setTimeout(() => form.reset());
  }));

  // Reveal on scroll.
  const reveal = new IntersectionObserver((entries) => entries.forEach((entry) => {
    if (entry.isIntersecting) {
      entry.target.classList.add('is-visible');
      reveal.unobserve(entry.target);
    }
  }), { rootMargin: '0px 0px -8% 0px' });

  $$('[data-reveal]').forEach((element) => reveal.observe(element));
})();
