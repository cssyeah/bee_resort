# Maré Resort & Spa — HTML template

This static resort website copies the design system of pulsohotel.com: the same typography, colors, spacing and buttons.

## Structure

```
index.html            Home
about.html            About us
vision.html           Vision & values
blog.html             Journal (blog listing)
blog-detail.html      Blog article
contact.html          Contact us + FAQ + map
accommodations.html   Villas & suites listing
room-detail.html      Single room/villa + booking card
dining.html           Restaurants & bars
spa.html              Wellness & spa
experiences.html      Island experiences (filterable)
events.html           Weddings & events + enquiry form
offers.html           Special offers
gallery.html          Photo gallery + lightbox
assets/css/style.css  All styles, one commented block per component (bee- prefix)
assets/js/components.js  Shared header, footer, icon sprite
assets/js/main.js     Interactions (slider, tabs, FAQ, filters, lightbox, forms)
```

## Reusable parts

- **Header and footer** are written once in `components.js`. They are added to every page through placeholders:
  `<div data-bee-component="header"></div>` and `footer`.
- `<body data-page="about">` marks the active menu item. When the page is inside a dropdown, the parent item is marked active too.
- **Dropdown menus:** add `children: [{ id, label, href, desc }]` to an item in the `NAV` array in `components.js`. On desktop the menu opens on hover or keyboard focus. In the mobile menu it opens as an accordion.
- `<body data-header="solid">` gives a solid header on pages that have no image hero.
- **Section themes:** `bee-theme-light`, `bee-theme-gold`, `bee-theme-dark`, `bee-theme-white`, `bee-theme-charcoal`.
- **Layouts:** `bee-section`, `bee-container`, `bee-split`, `bee-grid is-2/3/4`, `bee-heading` (label + statement).
- **Components:** `bee-slider`, `bee-media-tabs`, `bee-room-card`, `bee-venue-card`, `bee-offer-card`, `bee-blog-card`, `bee-agenda`, `bee-features`, `bee-stats`, `bee-timeline`, `bee-values`, `bee-testimonial`, `bee-quote`, `bee-faq`, `bee-form`, `bee-gallery`, `bee-map`, `bee-cta`, `bee-table`.

## Design tokens (from Pulso)

| Token | Value |
|---|---|
| Font | "Fff Acidgrotesk" → free fallback "Hanken Grotesk" |
| Body | 16px / 1.6 / letter-spacing 1.6px, #333 on #f7f7f2 |
| H1 / H2 | 3.5rem light / 1.75rem extra-light (200) |
| Label | 14px, 600, uppercase |
| Colors | off-white #f7f7f2, gold-light #cbc0ad, green #47614d, charcoal #333, gold #d9b57d |
| Section padding | 5.5rem × 3rem |
| Button | 14px, padding .5rem 1.5rem, 1px border, square corners |

## Run locally

Open `index.html` directly in a browser, or serve the folder with:

```bash
python -m http.server 5510
```

The images are free Unsplash photos, loaded from `images.unsplash.com`.
