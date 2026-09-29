# Agri-Resilient Agency (ARA) website

Live at https://agri-resilient.africa, hosted on Truehost shared cPanel hosting (Apache + PHP 8.0).
Static HTML site built on the ZenGarden template (Bootstrap 4 + jQuery plugins), with ARA content.

## How the site is built

- `site-src/pages/*.html` hold each page's body. The first line of every page is a JSON comment with
  settings: `title`, `description`, `nav` (active menu key), `hero` (page header title/caption/image/crumbs),
  optional `og_image`, `form_name`, `form_button`, `sitemap: false`, `base_root: true` (404 only).
- `site-src/partials/` holds the shared layout, header, footer, page header, service sidebar and the
  "Book a site visit" form. Include a partial in a page with `{{> name.html}}`.
- `site-src/build.py` fills everything in and writes the finished pages to `html/`, plus `html/sitemap.xml`.
  Phone numbers, email, social links, WhatsApp number, the main menu (`NAV`) and the service sidebar
  (`SERVICE_SIDEBAR`) are defined once at the top of `build.py`. Placeholders look like `{{phone1}}`.
- Run `python3 site-src/build.py` (or `python site-src/build.py` on Windows) after any change in `site-src/`.
  The build fails loudly if a `{{placeholder}}` is left unfilled.
- **Never edit `html/*.html` directly**: the next build overwrites them. Edit `site-src/` instead.
  Files in `html/css`, `html/js`, `html/img`, `html/sendemail.php` and `html/.htaccess` are edited directly.

## Styling

- ARA brand green is `#008000` (from the logo). The template's lime green was replaced throughout
  `html/css/style.css`.
- All ARA-specific styles go in `html/css/ara.css`, loaded last. Don't edit `style.css` for new work.
- Photos are in `html/img/ara/` (full size, max 1920px) and `html/img/ara/thumbs/` (600x450 crops for grids).
  Optimise new photos the same way before adding them.
- Icons: Font Awesome 4.7 (`fa fa-*`) and the template's iconcrafts set (`craftico-*`, see `html/css/iconcrafts.css`).

## Content rules

- Schools come first: ARA installs climate-smart food-growing systems (cone gardens, moist beds, Zai pits)
  in schools and institutions, plus farmer training, organic farming services and Sat2Farm (partner:
  Satyukt Analytics).
- Contact numbers, all four must stay: 0720 107 137, 0799 569 395, 0106 801 640, 0743 094 507.
  WhatsApp button uses 0720 107 137. Email: agrisilient89@gmail.com.
- Sat2Farm Premium: KES 1,500 per acre, valid until the end of January 2027. M-PESA Paybill 400200,
  account 847221.
- School maintenance plans: Sustain KES 18,000/yr, Grow KES 36,000/yr, Thrive KES 60,000/yr. Leave as is.
- Team: Moses Ooko (CEO & Founder, photo pending, shows "MO" placeholder), Phylis Andambi (Co-Founder &
  Professional Advisor), Michael Kimeu (CTO).
- Don't invent statistics, testimonials, client logos or claims. Only use facts the owner has confirmed.

## Pending

- Moses Ooko's photo for the team section (`site-src/pages/about-us.html`, replace the `.ara-team-placeholder`).
- Shop address and map (Contact page and home page "Reach Us" section) once the shop is set up.
  Use a Google Maps embed iframe (no API key needed).

## Contact form

- `html/js/ara.js` posts `form.ara-form` to `html/sendemail.php`, which returns JSON `{ok, error}`.
- **Truehost disables PHP `mail()`.** `sendemail.php` logs in to `noreply@agri-resilient.africa` over SMTP
  (tries mail.agri-resilient.africa:465 SSL, then :587 STARTTLS, then localhost) using a small built-in
  SMTP client. Don't switch back to `mail()` and don't add Composer/PHPMailer.
- The mailbox password is read from `/home/iiaalbeg/ara-mail-config.php` (outside `public_html`):
  `<?php return ["password" => "..."];`. It is gitignored. Never commit it or put the password in the repo.
- Failures are logged to `public_html/error_log` as lines starting with `ARA contact form:`.
- Keep the honeypot field (`website`) and the header-injection-safe input cleaning.

## Hosting / deploy (Truehost cPanel)

- Deploy = upload the changed files from `html/` into `public_html` via cPanel File Manager
  (Upload with "Overwrite existing files" ticked). For big changes, zip `html/` (exclude `scss/`), upload and Extract.
- `public_html` also contains **`discoverKenya/`, `cgi-bin/` and `.well-known/`**. They are not ours; never
  delete or overwrite them.
- `html/.htaccess` must keep: the generic https redirect (it also covers the discoverKenya site), the
  www → bare-domain redirect scoped to agri-resilient.africa only, and the cPanel PHP 8.0 handler block
  (`ea-php80`). Old React routes (/about-us, /services, /contact-us, /photoworks, /videoworks) 301 to the new pages.
- DNS uses Truehost nameservers (cloudoon); no DNS changes are needed to deploy.
- The previous React site is backed up in `/home/iiaalbeg/old-site` on the server.

## Previewing locally

- `cd html && python -m http.server 8000`, then open http://localhost:8000. The form won't send locally
  (no PHP/SMTP); test it on the live site.
- Check desktop and phone widths (390px) before deploying.
