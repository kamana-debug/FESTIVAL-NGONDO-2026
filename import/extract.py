#!/usr/bin/env python3
"""Extrait le contenu du site statique NGONDO (dépôt GitHub) vers content.json pour l'import WordPress."""
import json
import re
import sys
from pathlib import Path

from bs4 import BeautifulSoup, Comment, NavigableString, Tag

REPO = Path(sys.argv[1])
OUT = Path(sys.argv[2])

EMOJI = re.compile(
    "[\U0001F300-\U0001FAFF\U00002600-\U000027BF\U0001F000-\U0001F2FF\U00002B00-\U00002BFF️‍]+"
)
KEEP = {"h2", "h3", "h4", "p", "ul", "ol", "li", "strong", "em", "b", "i", "a", "blockquote", "figure", "img", "figcaption", "br", "table", "thead", "tbody", "tr", "th", "td"}


def clean_text(s):
    s = EMOJI.sub("", s)
    return re.sub(r"[ \t\r\n]+", " ", s)


def img_path(src):
    m = re.search(r"images/(.+)$", src or "")
    return m.group(1) if m else None


def clean_node(node, out):
    for ch in list(node.children):
        if isinstance(ch, Comment):
            continue
        if isinstance(ch, NavigableString):
            t = clean_text(str(ch))
            if t.strip() or (t == " " and out and not out[-1].endswith(">")):
                out.append(escape(t))
            continue
        if not isinstance(ch, Tag):
            continue
        cls = " ".join(ch.get("class", []))
        if ch.name in ("script", "style", "button", "nav", "svg", "form", "iframe"):
            continue
        if any(k in cls for k in ("divider", "btn", "breadcrumb", "gallery-thumb-overlay", "section-label", "canton-tag", "stats-band", "lightbox")):
            continue
        if ch.name == "img":
            p = img_path(ch.get("src"))
            if p:
                out.append('<img src="ngd-img:%s" alt="%s">' % (p, escape(clean_text(ch.get("alt", "")).strip())))
            continue
        if ch.name in KEEP:
            name = "strong" if ch.name == "b" else "em" if ch.name == "i" else ch.name
            attrs = ""
            if name == "a":
                href = ch.get("href", "")
                if href.startswith("http"):
                    attrs = ' href="%s" target="_blank" rel="noopener"' % escape(href)
                else:
                    inner = []
                    clean_node(ch, inner)
                    out.append("".join(inner))
                    continue
            inner = []
            clean_node(ch, inner)
            body = "".join(inner).strip()
            if name in ("br",):
                out.append("<br>")
            elif body or name in ("figure",):
                out.append("<%s%s>%s</%s>" % (name, attrs, body, name))
            continue
        # div, section, span… : on garde les enfants ; les blocs de texte deviennent des paragraphes
        inner = []
        clean_node(ch, inner)
        body = "".join(inner).strip()
        if not body:
            continue
        if ch.name in ("div", "section", "article") and not re.search(r"<(p|h2|h3|ul|ol|figure|img|blockquote|table)", body):
            out.append("<p>%s</p>" % body)
        else:
            out.append(body)


def escape(s):
    return s.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;").replace('"', "&quot;")


def to_html(node):
    out = []
    clean_node(node, out)
    html = "".join(out)
    html = re.sub(r"\s*(</?(?:h2|h3|h4|p|ul|ol|li|figure|blockquote|table|tr)[^>]*>)\s*", r"\1", html)
    html = re.sub(r"<p>\s*</p>", "", html)
    html = re.sub(r"(</(?:h2|h3|h4|p|ul|ol|figure|blockquote|table)>)", r"\1\n\n", html)
    return html.strip()


def soup(path):
    return BeautifulSoup(path.read_text(encoding="utf-8"), "html.parser")


def page_main(s):
    return [sec for sec in s.find_all("section") if "page-hero" not in (sec.get("class") or [])]


def hero(s):
    h = s.find("section", class_="page-hero")
    if not h:
        return {}
    d = {"title": clean_text(h.find("h1").get_text()).strip() if h.find("h1") else ""}
    lab = h.find(class_="section-label")
    d["kicker"] = clean_text(lab.get_text()).strip() if lab else ""
    p = h.find("p")
    d["lead"] = clean_text(p.get_text()).strip() if p else ""
    m = re.search(r"url\('?\.\./\.\./images/([^')]+)", h.get("style", ""))
    d["image"] = m.group(1) if m else ""
    return d


data = {"cantons": {"fr": [], "en": []}, "pages": {}, "article": {}, "home": {}}

# ---------- Cantons ----------
order_fr = []
cs = soup(REPO / "pages/fr/cantons.html")
for a in cs.select('a[href^="canton-"]'):
    slug = a["href"].replace(".html", "")
    if slug not in order_fr and slug.startswith("canton-"):
        order_fr.append(slug)
cantons_intro = {}
for lang in ("fr", "en"):
    s = soup(REPO / ("pages/%s/cantons.html" % lang))
    cantons_intro[lang] = hero(s)

for lang in ("fr", "en"):
    for idx, slug in enumerate(order_fr, start=1):
        f = REPO / ("pages/%s/%s.html" % (lang, slug))
        if not f.exists():
            continue
        s = soup(f)
        h = hero(s)
        main = page_main(s)[0]
        stats = []
        for b in main.select(".stat-block"):
            v = b.find(class_="stat-val")
            l = b.find(class_="stat-label")
            stats.append("%s | %s" % (clean_text(v.get_text()).strip(), clean_text(l.get_text()).strip()))
        tag = main.find(class_="canton-tag")
        badge = clean_text(tag.get_text()).strip() if tag else ""
        img = main.find("img")
        chief_img = img_path(img.get("src")) if img else h.get("image")
        for rm in main.select(".editorial-section, .gallery-grid, .stats-band"):
            rm.decompose()
        # supprime le bloc de navigation entre cantons et le titre de galerie vide
        for div in main.find_all("div"):
            if div.find("a", class_="btn") and not div.find("p"):
                div.decompose()
        body = to_html(main)
        body = re.sub(r'<img src="ngd-img:[^"]+" alt="[^"]*">', "", body)
        body = re.sub(r"<h2>(Le Ngondo en images|The Ngondo in pictures|Ngondo in pictures)</h2>\s*", "", body, flags=re.I)
        fixes = {"bodiman": "Canton Bodiman01.png", "bakoko-moungo": "Canton Bakoko-Moungo01.png"}
        if slug.replace("canton-", "") in fixes:
            chief_img = fixes[slug.replace("canton-", "")]
        lead = h.get("lead", "")
        chief, _, ctitle = lead.partition("—")
        data["cantons"][lang].append({
            "slug": slug.replace("canton-", ""),
            "order": idx,
            "title": h.get("title", ""),
            "chief": chief.strip(),
            "chief_title": ctitle.strip(),
            "badge": badge,
            "stats": "\n".join(stats),
            "image": chief_img,
            "content": body.strip(),
        })

data["cantons_intro"] = cantons_intro

# ---------- Pages ----------
for key, fr, en in (("apropos", "apropos", "about"), ("programme", "programmation", "programme"), ("galerie", "galerie", "galerie")):
    for lang, name in (("fr", fr), ("en", en)):
        f = REPO / ("pages/%s/%s.html" % (lang, name))
        if not f.exists():
            continue
        s = soup(f)
        body = "\n\n".join(to_html(sec) for sec in page_main(s))
        data["pages"].setdefault(key, {})[lang] = {"hero": hero(s), "content": body}

# ---------- Article Mbam ----------
for lang in ("fr", "en"):
    s = soup(REPO / ("pages/%s/article-ngondo-fne-mbam.html" % lang))
    h = hero(s)
    sec = page_main(s)[0]
    body_div = sec.find(class_="article-body")
    lead = body_div.find(class_="article-lead")
    gallery = []
    for fig in sec.select("#article-gallery figure img"):
        gallery.append({"src": img_path(fig.get("src")), "alt": clean_text(fig.get("alt", "")).strip()})
    data["article"][lang] = {
        "hero": h,
        "lead": clean_text(lead.get_text()).strip() if lead else "",
        "content": to_html(body_div),
        "gallery": gallery,
    }

# ---------- Mot du Président (accueil) ----------
for lang in ("fr", "en"):
    s = soup(REPO / ("pages/%s/index.html" % lang))
    txt = clean_text(s.get_text(" "))
    data["home"][lang] = txt

OUT.write_text(json.dumps(data, ensure_ascii=False, indent=1), encoding="utf-8")
print("cantons fr/en:", len(data["cantons"]["fr"]), len(data["cantons"]["en"]))
print("pages:", {k: list(v) for k, v in data["pages"].items()})


# ---------- Nettoyage final ----------
def tidy(html):
    html = re.sub(r"(>)\s*([^<>\n]{1,40}?)\s*(<(?:h2|h3|img|p|figure))", lambda m: m.group(1) + "\n\n" + m.group(3) if m.group(2).strip() else m.group(0), html)
    html = re.sub(r'(<img src="ngd-img:[^"]+" alt="([^"]*)">)', r"<figure>\1<figcaption>\2</figcaption></figure>", html)
    html = re.sub(r"<figure><figure>(.*?)</figure>(.*?)</figure>", r"<figure>\1\2</figure>", html)
    html = re.sub(r"(</figure>)(<h2|<h3|<p)", r"\1\n\n\2", html)
    return html.strip()


def walk(o):
    if isinstance(o, dict):
        return {k: (tidy(v) if k == "content" and isinstance(v, str) else walk(v)) for k, v in o.items()}
    if isinstance(o, list):
        return [walk(x) for x in o]
    return o


data = walk(data)
for lang in ("fr", "en"):
    parts = re.split(r"(?=<h2>)", data["pages"]["apropos"][lang]["content"])
    data["pages"]["apropos"][lang]["parts"] = [p.strip() for p in parts if p.strip()]
OUT.write_text(json.dumps(data, ensure_ascii=False, indent=1), encoding="utf-8")
