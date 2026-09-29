#!/usr/bin/env python3
"""
Builds the Agri-Resilient Agency website into ../html/.

Every page in pages/ is a body fragment. The first line is a JSON comment with
page settings, e.g.

    <!-- {"title": "About us", "nav": "about", "hero": {...}} -->

The build wraps each page with the shared head, header, footer and scripts in
partials/, so a change to the menu or footer only has to be made once.

Usage:  python3 site-src/build.py
Then upload the contents of html/ to public_html on Truehost.
"""
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent
OUT = ROOT.parent / "html"
SITE_URL = "https://agri-resilient.africa"

# ---- site-wide details: change them here --------------------------------
SITE = {
    "site_name": "Agri-Resilient Agency",
    "phone1": "0720 107 137",
    "phone1_intl": "+254720107137",
    "phone2": "0799 569 395",
    "phone2_intl": "+254799569395",
    "phone3": "0106 801 640",
    "phone3_intl": "+254106801640",
    "phone4": "0743 094 507",
    "phone4_intl": "+254743094507",
    "whatsapp": "254720107137",
    "email": "agrisilient89@gmail.com",
    "facebook": "https://www.facebook.com/profile.php?id=61555764148696",
    "instagram": "https://www.instagram.com/agri_resilient/",
    "sat2farm_play": "https://play.google.com/store/apps/details?id=com.satyukt.myfarmapp",
}

# ---- main menu ------------------------------------------------------------
NAV = [
    ("home", "Home", "index.html", []),
    ("schools", "Schools", "schools.html", []),
    ("services", "Services", "services.html", [
        ("All services", "services.html"),
        ("Cone gardens", "cone-gardens.html"),
        ("Moist bed gardens", "moist-beds.html"),
        ("Zai pits", "zai-pits.html"),
        ("Farmer training", "farmer-training.html"),
    ]),
    ("sat2farm", "Sat2Farm", "sat2farm.html", []),
    ("gallery", "Gallery", "gallery.html", []),
    ("about", "About", "about-us.html", [
        ("About us &amp; team", "about-us.html"),
        ("FAQ", "faq.html"),
    ]),
    ("contact", "Contact", "contact.html", []),
]

# the service pages share a sidebar menu
SERVICE_SIDEBAR = [
    ("All services", "services.html"),
    ("Food gardens for schools", "schools.html"),
    ("Cone gardens", "cone-gardens.html"),
    ("Moist bed gardens", "moist-beds.html"),
    ("Zai pits", "zai-pits.html"),
    ("Farmer training", "farmer-training.html"),
    ("Sat2Farm precision farming", "sat2farm.html"),
]


def read(name):
    return (ROOT / "partials" / name).read_text(encoding="utf-8")


def render_nav(active):
    out = []
    for key, label, href, children in NAV:
        cls = ' class="active"' if key == active else ""
        if children:
            sub = "\n".join(
                f'                                            <li><a href="{h}">{l}</a></li>' for l, h in children
            )
            out.append(
                f'                                    <li{cls}>\n'
                f'                                        <a href="{href}">{label}</a>\n'
                f'                                        <ul>\n{sub}\n                                        </ul>\n'
                f'                                    </li>'
            )
        else:
            out.append(f'                                    <li{cls}><a href="{href}">{label}</a></li>')
    return "\n".join(out)


def render_sidebar(current):
    items = []
    for label, href in SERVICE_SIDEBAR:
        cls = "list-group-item active" if href == current else "list-group-item"
        items.append(f'                                    <a class="{cls}" href="{href}">{label}</a>')
    return "\n".join(items)


def render_hero(hero, crumb_title):
    if not hero:
        return ""
    crumbs = ['<a class="breadcrumb-item" href="index.html">Home</a>']
    for label, href in hero.get("crumbs", []):
        crumbs.append(f'<a class="breadcrumb-item" href="{href}">{label}</a>')
    crumbs.append(f'<span class="breadcrumb-item active">{crumb_title}</span>')
    style = ""
    if hero.get("image"):
        style = f' style="background-image: url(\'{hero["image"]}\');"'
    return (
        read("page_header.html")
        .replace("{{hero_style}}", style)
        .replace("{{hero_title}}", hero["title"])
        .replace("{{hero_caption}}", hero.get("caption", ""))
        .replace("{{crumbs}}", "\n                                ".join(crumbs))
    )


def fill(text, values):
    # {{> partial.html}} includes
    text = re.sub(r"\{\{>\s*([\w.-]+)\s*\}\}", lambda m: read(m.group(1)), text)
    for k, v in values.items():
        text = text.replace("{{" + k + "}}", str(v))
    return text


def build():
    pages = sorted((ROOT / "pages").glob("*.html"))
    built = []
    for page in pages:
        raw = page.read_text(encoding="utf-8")
        m = re.match(r"\s*<!--\s*(\{.*?\})\s*-->\s*", raw, re.S)
        if not m:
            raise SystemExit(f"{page.name}: first line must be a JSON settings comment")
        meta = json.loads(m.group(1))
        body = raw[m.end():]
        slug = page.name
        url = SITE_URL + ("/" if slug == "index.html" else "/" + slug)
        title = meta["title"]
        full_title = title if slug == "index.html" else f"{title} | Agri-Resilient Agency"
        values = dict(SITE)
        values.update(
            {
                "title": full_title,
                "description": meta["description"],
                "canonical": url,
                "og_image": SITE_URL + "/" + meta.get("og_image", "img/ara/cone-garden-shade-net.jpg"),
                "nav": render_nav(meta.get("nav", "")),
                "sidebar": render_sidebar(slug),
                "hero": render_hero(meta.get("hero"), meta.get("crumb", title)),
                "extra_scripts": meta.get("extra_scripts", ""),
                "base_tag": '        <base href="/" />\n' if meta.get("base_root") else "",
                "form_id": "visit",
                "form_name": meta.get("form_name", "Site visit request"),
                "form_button": meta.get("form_button", "Book a site visit"),
            }
        )
        html = read("layout.html").replace("{{body}}", body)
        # two passes so partials used inside the body get filled too
        html = fill(fill(html, values), values)
        leftover = re.findall(r"\{\{[^}]+\}\}", html)
        if leftover:
            raise SystemExit(f"{slug}: unfilled placeholders {leftover}")
        (OUT / slug).write_text(html, encoding="utf-8")
        built.append((slug, url, meta.get("sitemap", True)))

    # sitemap.xml
    entries = "\n".join(
        f"  <url><loc>{u}</loc></url>" for s, u, inc in built if inc
    )
    (OUT / "sitemap.xml").write_text(
        '<?xml version="1.0" encoding="UTF-8"?>\n'
        '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n'
        f"{entries}\n</urlset>\n",
        encoding="utf-8",
    )
    print(f"Built {len(built)} pages into {OUT}")


if __name__ == "__main__":
    build()
