/* =====================================================================
   MARÉ RESORT & SPA — Shared components
   Header, footer and icon sprite are defined once here
   and injected into every page through placeholders:
     <div data-bee-component="header"></div>
     <div data-bee-component="footer"></div>
   The active nav item is taken from <body data-page="...">.
   <body data-header="solid"> renders the header without transparency.
   ===================================================================== */
(function () {
  document.documentElement.classList.add('js');

  /* Items with `children` render a dropdown menu */
  var NAV = [
    {
      id: 'about', label: 'Resort', href: 'about.html',
      children: [
        { id: 'about', label: 'About us', href: 'about.html', desc: 'Our story and the people behind Maré' },
        { id: 'vision', label: 'Vision & values', href: 'vision.html', desc: 'Sustainability and our goals for 2030' },
        { id: 'gallery', label: 'Gallery', href: 'gallery.html', desc: 'A glimpse of days at Maré' }
      ]
    },
    {
      id: 'stay', label: 'Stay', href: 'accommodations.html',
      children: [
        { id: 'stay', label: 'Villas & suites', href: 'accommodations.html', desc: 'Six categories, fifty-two keys' },
        { id: 'room', label: 'Jungle Pool Villa', href: 'room-detail.html', desc: 'Our most private hideaway' },
        { id: 'offers', label: 'Special offers', href: 'offers.html', desc: 'Packages and best direct rates' }
      ]
    },
    {
      id: 'dining', label: 'Dining', href: 'dining.html',
      children: [
        { id: 'ember', label: 'Ember', href: 'dining.html#ember', desc: 'Wood-fire kitchen on the sand' },
        { id: 'courtyard', label: 'The Courtyard', href: 'dining.html#courtyard', desc: 'Garden café, breakfast & lunch' },
        { id: 'cloud-bar', label: 'Cloud Bar', href: 'dining.html#cloud-bar', desc: 'Rooftop sunset cocktails' }
      ]
    },
    { id: 'spa', label: 'Spa', href: 'spa.html' },
    {
      id: 'experiences', label: 'Experiences', href: 'experiences.html',
      children: [
        { id: 'experiences', label: 'Island experiences', href: 'experiences.html', desc: 'Sea, land and culture' },
        { id: 'events', label: 'Weddings & events', href: 'events.html', desc: 'Spaces for 10 to 240 guests' }
      ]
    },
    { id: 'blog', label: 'Journal', href: 'blog.html' },
    { id: 'contact', label: 'Contact', href: 'contact.html' }
  ];

  var page = document.body.getAttribute('data-page') || '';

  function isActive(item) {
    if (item.id === page) return true;
    return (item.children || []).some(function (child) { return child.id === page; });
  }

  /* ---------- Logo ---------- */
  var logo =
    '<a href="index.html" class="bee-header-logo" aria-label="Maré Resort & Spa — home">' +
      '<span class="bee-header-logo-mark">MARÉ</span>' +
      '<span class="bee-header-logo-sub">Resort &amp; Spa</span>' +
    '</a>';

  /* ---------- Header ---------- */
  function header() {
    var links = NAV.map(function (item, i) {
      var active = isActive(item) ? ' is-active' : '';
      var link = '<a href="' + item.href + '" class="bee-nav-link' + active + '"' +
        (item.id === page ? ' aria-current="page"' : '') + '>' + item.label + '</a>';

      if (!item.children) {
        return '<div class="bee-nav-item">' + link + '</div>';
      }

      var sub = item.children.map(function (child) {
        var current = child.id === page ? ' is-active" aria-current="page' : '';
        return (
          '<li><a href="' + child.href + '" class="bee-dropdown-link' + current + '">' +
            '<span class="bee-dropdown-title">' + child.label.replace('&', '&amp;') + '</span>' +
            '<span class="bee-dropdown-desc">' + child.desc + '</span>' +
          '</a></li>'
        );
      }).join('');

      return (
        '<div class="bee-nav-item has-dropdown" data-bee-dropdown>' +
          link +
          '<button class="bee-nav-toggle" type="button" aria-expanded="false" aria-controls="bee-dd-' + i + '" aria-label="Show ' + item.label + ' submenu"></button>' +
          '<div class="bee-dropdown" id="bee-dd-' + i + '">' +
            '<ul class="bee-dropdown-list">' + sub + '</ul>' +
          '</div>' +
        '</div>'
      );
    }).join('');

    var solid = document.body.getAttribute('data-header') === 'solid' ? ' is-solid' : '';

    return (
      '<header class="bee-header' + solid + '" data-bee-header>' +
        '<div class="bee-header-inner">' +
          logo +
          '<nav class="bee-nav" id="bee-nav" aria-label="Main">' + links + '</nav>' +
          '<div class="bee-header-actions">' +
            '<a href="accommodations.html#rooms" class="bee-button">Book</a>' +
            '<button class="bee-burger" type="button" aria-label="Open menu" aria-controls="bee-nav" aria-expanded="false" data-bee-burger>' +
              '<span></span><span></span><span></span>' +
            '</button>' +
          '</div>' +
        '</div>' +
      '</header>'
    );
  }

  /* ---------- Footer ---------- */
  function footer() {
    var year = new Date().getFullYear();
    return (
      '<footer class="bee-footer">' +
        '<div class="bee-container">' +
          '<div class="bee-footer-top">' +
            '<div class="bee-footer-brand">' + logo +
              '<p class="bee-statement bee-footer-tagline">A barefoot sanctuary on the quiet coast of Phu Quoc.</p>' +
            '</div>' +
            '<div class="bee-footer-newsletter">' +
              '<span class="bee-label">Newsletter</span>' +
              '<p>Receive seasonal stories, private offers and island news from Maré.</p>' +
              '<form class="bee-newsletter-form" data-bee-newsletter novalidate>' +
                '<label class="bee-sr-only" for="bee-news-email">Email</label>' +
                '<input id="bee-news-email" class="bee-input" type="email" placeholder="Your email address" required>' +
                '<button type="submit" class="bee-button is-gold">Subscribe</button>' +
              '</form>' +
            '</div>' +
          '</div>' +
          '<div class="bee-footer-grid">' +
            '<div class="bee-footer-col">' +
              '<span class="bee-label">More about Maré</span>' +
              '<ul>' +
                '<li><a href="about.html">Who we are</a></li>' +
                '<li><a href="vision.html">Vision &amp; sustainability</a></li>' +
                '<li><a href="offers.html">Special offers</a></li>' +
                '<li><a href="gallery.html">Gallery</a></li>' +
                '<li><a href="contact.html#faq">FAQ</a></li>' +
              '</ul>' +
            '</div>' +
            '<div class="bee-footer-col">' +
              '<span class="bee-label">Address</span>' +
              '<p>Bai Dai, Ganh Dau<br>Phu Quoc, Kien Giang<br>Vietnam</p>' +
              '<p><a href="contact.html#location" class="bee-link">View on map</a></p>' +
            '</div>' +
            '<div class="bee-footer-col">' +
              '<span class="bee-label">Reservation center</span>' +
              '<p><a href="tel:+842973999888">+84 297 3999 888</a></p>' +
              '<p><a href="mailto:stay@mareresort.vn">stay@mareresort.vn</a></p>' +
              '<p><a href="mailto:events@mareresort.vn">events@mareresort.vn</a></p>' +
            '</div>' +
            '<div class="bee-footer-col">' +
              '<span class="bee-label">Reception</span>' +
              '<p>Open 24 hours</p>' +
              '<p><a href="tel:+842973999000">+84 297 3999 000</a></p>' +
              '<p><a href="mailto:hello@mareresort.vn">hello@mareresort.vn</a></p>' +
            '</div>' +
          '</div>' +
          '<div class="bee-footer-bottom">' +
            '<span>© ' + year + ' Maré Resort &amp; Spa. Demo template.</span>' +
            '<div class="bee-social">' +
              '<a href="#" aria-label="Instagram">Instagram</a>' +
              '<a href="#" aria-label="Facebook">Facebook</a>' +
              '<a href="#" aria-label="WhatsApp">WhatsApp</a>' +
            '</div>' +
          '</div>' +
        '</div>' +
      '</footer>'
    );
  }

  /* ---------- Icon sprite (used by feature lists) ---------- */
  var sprite =
    '<svg xmlns="http://www.w3.org/2000/svg" style="display:none">' +
      '<symbol id="i-wave" viewBox="0 0 32 32"><path d="M2 12c3 0 3-3 6-3s3 3 6 3 3-3 6-3 3 3 6 3 3-3 4-3M2 19c3 0 3-3 6-3s3 3 6 3 3-3 6-3 3 3 6 3 3-3 4-3M2 26c3 0 3-3 6-3s3 3 6 3 3-3 6-3 3 3 6 3 3-3 4-3"/></symbol>' +
      '<symbol id="i-sun" viewBox="0 0 32 32"><circle cx="16" cy="16" r="6"/><path d="M16 2v5M16 25v5M2 16h5M25 16h5M6 6l3.5 3.5M22.5 22.5L26 26M6 26l3.5-3.5M22.5 9.5L26 6"/></symbol>' +
      '<symbol id="i-leaf" viewBox="0 0 32 32"><path d="M6 26C6 12 14 5 27 5c0 13-7 21-21 21zM6 26l12-12"/></symbol>' +
      '<symbol id="i-spa" viewBox="0 0 32 32"><path d="M16 6c3 4 3 9 0 13-3-4-3-9 0-13zM16 19c-4-5-9-6-12-5 1 6 6 10 12 10s11-4 12-10c-3-1-8 0-12 5z"/></symbol>' +
      '<symbol id="i-dish" viewBox="0 0 32 32"><path d="M4 22h24M6 22a10 10 0 0 1 20 0M16 12v-2M3 26h26"/></symbol>' +
      '<symbol id="i-glass" viewBox="0 0 32 32"><path d="M9 4h14l-7 12zM16 16v11M11 28h10"/></symbol>' +
      '<symbol id="i-boat" viewBox="0 0 32 32"><path d="M4 21h24l-3 6H7zM16 4v17M16 5l9 12h-9"/></symbol>' +
      '<symbol id="i-yoga" viewBox="0 0 32 32"><circle cx="16" cy="6" r="3"/><path d="M16 10v9M8 14l8 3 8-3M6 26c3-3 7-4 10-4s7 1 10 4"/></symbol>' +
      '<symbol id="i-bed" viewBox="0 0 32 32"><path d="M3 24V8M3 18h26v6M29 18v-4a3 3 0 0 0-3-3H14v7M7 15a2 2 0 1 0 0-.1"/></symbol>' +
      '<symbol id="i-wifi" viewBox="0 0 32 32"><path d="M3 12a19 19 0 0 1 26 0M7 17a13 13 0 0 1 18 0M11 22a7 7 0 0 1 10 0"/><circle cx="16" cy="26" r="1"/></symbol>' +
      '<symbol id="i-car" viewBox="0 0 32 32"><path d="M4 20l3-8h18l3 8v6H4zM4 20h24"/><circle cx="9" cy="23" r="1.5"/><circle cx="23" cy="23" r="1.5"/></symbol>' +
      '<symbol id="i-heart" viewBox="0 0 32 32"><path d="M16 27S4 20 4 11a6 6 0 0 1 12-1 6 6 0 0 1 12 1c0 9-12 16-12 16z"/></symbol>' +
    '</svg>';

  /* ---------- Mount ---------- */
  var templates = { header: header, footer: footer };

  document.body.insertAdjacentHTML('afterbegin', sprite);

  document.querySelectorAll('[data-bee-component]').forEach(function (slot) {
    var name = slot.getAttribute('data-bee-component');
    if (templates[name]) {
      slot.outerHTML = templates[name]();
    }
  });

})();
