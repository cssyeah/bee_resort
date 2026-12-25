# Add-ons

Libraries the site can load on every page: JS libraries, fonts, icon sets...
One folder per library, with its files as they come (CSS, JS, fonts, images):

    add-ons/
    ├── swiper/
    │   ├── swiper-bundle.min.css
    │   └── swiper-bundle.min.js
    └── inter/
        ├── inter.css          (@font-face, url(fonts/...) relative to this file)
        └── fonts/...

Add one in **Advanced Settings > Add-ons**: a name, its CSS files and its JS files, one path per line
(in loading order), relative to this folder: `swiper/swiper-bundle.min.css`. The dialog lists the CSS / JS
files found here: a click adds one. A full URL (`https://...`) is loaded as it is.

Where files are looked for, the first one found wins:

1. `templates/<template>/custom/add-ons/` (your own: template updates leave `custom/` alone)
2. `templates/<template>/add-ons/` (this folder, shipped with the template)
3. the same two folders of the parent template

CSS is loaded before the template CSS (the template can style over it), JS with `defer`
(`.mjs` files as modules). With "Optimize CSS / JS" on, local files are joined like the others.
