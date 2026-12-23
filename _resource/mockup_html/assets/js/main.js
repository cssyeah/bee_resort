/* =====================================================================
   MARÉ RESORT & SPA — Interactions
   01. Header (scroll state, mobile menu)
   02. Media slider
   03. Media tabs
   04. FAQ accordion
   05. Filters (blog / gallery)
   06. Lightbox
   07. Forms (validation demo)
   08. Reveal on scroll
   ===================================================================== */
(function () {
  var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
  var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };

  /* ---------- 01. Header ---------- */
  var header = $('[data-bee-header]');
  var burger = $('[data-bee-burger]');
  var lastY = 0;

  function onScroll() {
    var y = window.scrollY;
    if (!header) return;
    header.classList.toggle('is-scrolled', y > 40);
    // Hide on scroll down, show on scroll up
    var hide = y > lastY && y > 400 && !header.classList.contains('is-open');
    header.classList.toggle('is-hidden', hide);
    lastY = y;
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  if (burger) {
    burger.addEventListener('click', function () {
      var open = header.classList.toggle('is-open');
      burger.setAttribute('aria-expanded', String(open));
      burger.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
      document.body.style.overflow = open ? 'hidden' : '';
    });
  }

  /* Dropdown menus: hover/focus handled in CSS, toggle button for click & mobile */
  var dropdowns = $$('[data-bee-dropdown]');

  function closeDropdowns(except) {
    dropdowns.forEach(function (dd) {
      if (dd === except) return;
      dd.classList.remove('is-open');
      $('.bee-nav-toggle', dd).setAttribute('aria-expanded', 'false');
    });
  }

  dropdowns.forEach(function (dd) {
    var toggle = $('.bee-nav-toggle', dd);
    toggle.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = dd.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', String(open));
      closeDropdowns(dd);
    });
  });

  document.addEventListener('click', function (e) {
    if (!e.target.closest('[data-bee-dropdown]')) closeDropdowns();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeDropdowns();
  });

  /* ---------- 02. Media slider ---------- */
  $$('[data-bee-slider]').forEach(function (slider) {
    var track = $('.bee-slider-track', slider);
    var prev = $('[data-bee-prev]', slider);
    var next = $('[data-bee-next]', slider);
    var count = $('.bee-slider-count', slider);
    var items = $$('.bee-slider-item', slider);
    if (!track) return;

    function step() {
      return items[0] ? items[0].getBoundingClientRect().width + 16 : track.clientWidth;
    }

    function update() {
      var max = track.scrollWidth - track.clientWidth - 2;
      if (prev) prev.disabled = track.scrollLeft <= 2;
      if (next) next.disabled = track.scrollLeft >= max;
      if (count && items.length) {
        var i = Math.round(track.scrollLeft / step()) + 1;
        count.textContent = String(Math.min(i, items.length)).padStart(2, '0') + ' / ' + String(items.length).padStart(2, '0');
      }
    }

    if (prev) prev.addEventListener('click', function () { track.scrollBy({ left: -step() }); });
    if (next) next.addEventListener('click', function () { track.scrollBy({ left: step() }); });
    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
  });

  /* ---------- 03. Media tabs ---------- */
  $$('[data-bee-tabs]').forEach(function (tabs) {
    var buttons = $$('.bee-media-tabs-btn', tabs);
    var panels = $$('.bee-media-tabs-panel', tabs);
    var timer;

    function activate(i) {
      buttons.forEach(function (b, j) {
        b.classList.toggle('is-active', i === j);
        b.setAttribute('aria-selected', String(i === j));
      });
      panels.forEach(function (p, j) { p.classList.toggle('is-active', i === j); });
    }

    function auto() {
      clearInterval(timer);
      timer = setInterval(function () {
        var current = buttons.findIndex(function (b) { return b.classList.contains('is-active'); });
        activate((current + 1) % buttons.length);
      }, 6000);
    }

    buttons.forEach(function (b, i) {
      b.addEventListener('click', function () { activate(i); auto(); });
    });
    auto();
  });

  /* ---------- 04. FAQ accordion ---------- */
  $$('.bee-faq-question').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var item = btn.closest('.bee-faq-item');
      var open = item.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', String(open));
    });
  });

  /* ---------- 05. Filters (blog / gallery) ---------- */
  $$('[data-bee-filter]').forEach(function (group) {
    var target = $(group.getAttribute('data-bee-filter'));
    if (!target) return;
    var buttons = $$('[data-filter]', group);

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var value = btn.getAttribute('data-filter');
        buttons.forEach(function (b) { b.classList.toggle('is-active', b === btn); });
        $$('[data-category]', target).forEach(function (el) {
          var show = value === 'all' || el.getAttribute('data-category') === value;
          el.style.display = show ? '' : 'none';
        });
      });
    });
  });

  /* ---------- 06. Lightbox ---------- */
  var galleryItems = $$('[data-bee-lightbox]');
  if (galleryItems.length) {
    var box = document.createElement('div');
    box.className = 'bee-lightbox';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-modal', 'true');
    box.innerHTML = '<button class="bee-lightbox-close" type="button">Close ✕</button><img alt="">';
    document.body.appendChild(box);
    var boxImg = $('img', box);

    function close() { box.classList.remove('is-open'); }

    galleryItems.forEach(function (item) {
      item.addEventListener('click', function () {
        var img = $('img', item);
        boxImg.src = img.src.replace(/w=\d+/, 'w=1800');
        boxImg.alt = img.alt;
        box.classList.add('is-open');
      });
    });

    box.addEventListener('click', function (e) { if (e.target !== boxImg) close(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
  }

  /* ---------- 07. Forms (demo validation, no backend) ---------- */
  $$('[data-bee-form]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var valid = true;
      $$('[required]', form).forEach(function (input) {
        var field = input.closest('.bee-field');
        var ok = input.type === 'checkbox' ? input.checked : input.value.trim() !== '' && input.checkValidity();
        if (field) field.classList.toggle('is-invalid', !ok);
        if (!ok) valid = false;
      });
      if (valid) {
        form.classList.add('is-sent');
        form.reset();
      }
    });
  });

  $$('[data-bee-newsletter]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var input = $('input', form);
      if (input.checkValidity() && input.value) {
        input.value = '';
        input.placeholder = 'Thank you — see you on the island.';
      } else {
        input.focus();
      }
    });
  });

  /* ---------- 08. Reveal on scroll ---------- */
  var reveals = $$('.bee-reveal');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          io.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    reveals.forEach(function (el) { io.observe(el); });
  } else {
    reveals.forEach(function (el) { el.classList.add('is-visible'); });
  }
})();
