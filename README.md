# Agri-Resilient Agency website

Live at **https://agri-resilient.africa**. Static HTML site (Bootstrap + jQuery), hosted on Truehost cPanel.

## Folders

| Folder | What it is |
| --- | --- |
| `html/` | **The website.** Upload the contents of this folder to `public_html` on Truehost. |
| `site-src/` | Source for the pages. `pages/` has each page's content; `partials/` has the shared header, footer, menu and form. |
| `html/css/ara.css` | ARA colours and styles, layered on top of the template's `style.css`. |
| `html/img/ara/` | ARA photos and logo (`thumbs/` = small versions for grids). |

## Editing

1. Change a page in `site-src/pages/`, or the header/footer/menu in `site-src/partials/`.
   Phone numbers, email and social links are set once at the top of `site-src/build.py`.
2. Rebuild: `python3 site-src/build.py` (writes the finished pages into `html/`, plus `sitemap.xml`).
3. Upload the changed files from `html/` to Truehost.

Don't edit the `.html` files in `html/` directly; the next build will overwrite them.

## Contact form

`html/sendemail.php` emails enquiries to agrisilient89@gmail.com using PHP `mail()`.
For reliable delivery, create the mailbox `noreply@agri-resilient.africa` in cPanel → Email Accounts.

## Deploying to Truehost

1. cPanel → File Manager → `public_html` → back up or remove the old site files.
2. Upload `ara-website.zip` (the contents of `html/`) and Extract. Make sure `.htaccess` is included (enable "Show hidden files").
3. cPanel → SSL/TLS Status → run AutoSSL so https works.
4. If the domain's DNS currently points to Firebase, change the A record back to the Truehost server IP
   (cPanel → Zone Editor, or the Truehost client area → Domains → Manage DNS).
