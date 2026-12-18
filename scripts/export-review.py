"""Export linked public pages from the local catalogue to GitHub Pages.

Usage: python3 scripts/export-review.py [--cache .local/snapshot]
Optional cache mirrors the source URL paths, with index.html for pages.
Requires beautifulsoup4. The public checkout simulates the local review catalogue.
"""
import argparse
import hashlib
import json
from decimal import Decimal
import posixpath
import shutil
from collections import deque
from pathlib import Path
from tempfile import TemporaryDirectory
from urllib.parse import urljoin, urlsplit
from urllib.request import urlopen

from bs4 import BeautifulSoup

parser = argparse.ArgumentParser()
parser.add_argument("--source", default="http://localhost:8293/")
parser.add_argument("--cache", type=Path)
parser.add_argument("--public-url", default="https://jianwongdesign.github.io/precision-athlete/")
args = parser.parse_args()
root = Path(__file__).resolve().parents[1]
theme = root / "theme/precision-athlete"
origin = urlsplit(args.source).netloc
public_base = args.public_url.rstrip("/") + "/"

def read(path):
    if args.cache:
        item = args.cache / path.lstrip("/")
        return (item / "index.html" if path.endswith("/") else item).read_bytes()
    with urlopen(urljoin(args.source, path), timeout=25) as response:
        return response.read()

def relative(target, page):
    result = posixpath.relpath(target.strip("/") or ".", page.strip("/") or ".")
    return result + "/" if target.endswith("/") else result

def export(build):
    shutil.copytree(theme / "assets", build / "assets")
    css_version = hashlib.sha256((theme / "style.css").read_bytes()).hexdigest()[:12]
    shutil.copy(theme / "style.css", build / "style.css")
    versions = {}
    for name in ["commerce.js", "content-guard.js"]:
        source = root / "scripts/review" / name
        shutil.copy(source, build / "assets")
        versions[name] = "?v=" + hashlib.sha256(source.read_bytes()).hexdigest()[:12]
    catalogue = {}
    currency = None
    delivery = None
    screens = {"/my-account/": ("Member portal", "account"), "/store-credit/": ("Athlete Club rewards", "credit"), "/cart/": ("Cart", "cart"), "/checkout/": ("Checkout", "checkout"), "/order-confirmation/": ("Order confirmation", "confirmation")}
    queue = deque(["/", *screens])
    seen = set()
    while queue:
        path = queue.popleft()
        if path in seen:
            continue
        seen.add(path)
        soup = BeautifulSoup(read("/cart/" if path in screens else path), "html.parser")
        title = soup.title.get_text()
        for element in soup.select("script, link, style, noscript"):
            element.decompose()
        item = soup.select_one(".purchase-action[data-product]")
        if item:
            image = urlsplit(soup.select_one(".detail-gallery img")["src"]).path
            cap = int(item["data-max"])
            currency = item["data-currency"]
            available = item["data-available"] == "yes"
            catalogue[item["data-product"]] = {
                "name": soup.select_one("main h1").get_text(strip=True),
                "url": path.lstrip("/"), "image": image.replace("/wp-content/uploads/", "media/"),
                "price": int(Decimal(item["data-price"]) * 100), "available": available,
                "max": cap if cap >= 0 else 9999,
            }
            item.clear()
            if available:
                form = soup.new_tag("form", attrs={"class":"cart", "data-demo-form":""})
                label = soup.new_tag("label", attrs={"class":"quantity"})
                label.string = "Quantity "
                label.append(soup.new_tag("input", attrs={"type":"number","min":"1","max":str(catalogue[item["data-product"]]["max"]),"value":"1","name":"quantity","required":""}))
                form.append(label)
                button = soup.new_tag("button", attrs={"type":"submit","class":"review-button","disabled":""})
                button.string = "Add to cart"
                form.append(button)
                item.append(form)
                item.append(soup.new_tag("p",attrs={"role":"status"}))
        if path in screens:
            heading, screen = screens[path]
            title = heading + " – Precision Athlete"
            main = soup.select_one(".purchase-page")
            delivery = int(Decimal(main["data-demo-delivery"]) * 100)
            main.clear()
            back = soup.new_tag("a", href=urljoin(args.source, "shop/"), attrs={"class":"back"})
            back.string = "← Continue shopping"
            main.append(back)
            h1 = soup.new_tag("h1")
            h1.string = heading
            main.append(h1)
            note = soup.new_tag("p", attrs={"class":"review-note"})
            note.string = "Store preview · Sample prices and stock. Test orders only."
            main.append(note)
            main.append(soup.new_tag("div",attrs={"data-review-screen":screen}))
            if screen == "account":
                # Reuse the theme layout without exporting login links, nonces or live controls.
                club = BeautifulSoup(read(path), "html.parser").select_one(".club-page")
                club.select_one(".club-login").decompose()
                club.select_one("form").decompose()
                template = soup.new_tag("template", id="club-preview")
                template.append(club)
                main.append(template)
        if soup.select_one("main form:not([data-demo-form])"):
            raise ValueError(f"Review requires a catalogue page without a live form: {path}")
        social = {m["property"]: m["content"] for m in soup.head.select('meta[property^="og:"]')}
        image_path = urlsplit(social["og:image"]).path
        asset_prefix = "/wp-content/themes/precision-athlete/assets/"
        if not image_path.startswith(asset_prefix):
            raise ValueError(f"Unrecognised social image: {image_path}")
        social["og:image"] = urljoin(public_base, "assets/" + image_path.removeprefix(asset_prefix))
        social["og:url"] = urljoin(public_base, path.lstrip("/"))
        if path in screens:
            social["og:title"] = title
            social["og:description"] = {
                "/my-account/": "Open your Precision Athlete member portal to see welcome points, store credit and your demo orders.",
                "/store-credit/": "Become an exclusive insider for 50 welcome points. Try redeeming points and earning store credit on a sample order.",
                "/cart/": "Review the products in your Precision Athlete demo cart.",
                "/checkout/": "Try the Precision Athlete checkout with a sample order in Singapore dollars.",
                "/order-confirmation/": "View the confirmation step for a Precision Athlete test order.",
            }[path]
        soup.head.clear()
        for tag, attrs in [
            ("meta", {"charset": "utf-8"}),
            ("meta", {"name": "viewport", "content": "width=device-width, initial-scale=1"}),
            ("meta", {"name": "robots", "content": "noindex,nofollow"}),
            ("link", {"rel": "icon", "href": relative("/assets/club-emblem.png", path)}),
            ("link", {"rel": "stylesheet", "href": relative("/style.css", path) + "?v=" + css_version}),
        ]:
            soup.head.append(soup.new_tag(tag, attrs=attrs))
        for key, value in social.items():
            soup.head.append(soup.new_tag("meta", attrs={"property": key, "content": value}))
        soup.head.append(soup.new_tag("meta", attrs={"name": "twitter:card", "content": "summary_large_image"}))
        title_tag = soup.new_tag("title")
        title_tag.string = title
        soup.head.append(title_tag)
        for link in soup.select("a[href]"):
            href = link["href"]
            if href.startswith("#"):
                continue
            url = urlsplit(urljoin(urljoin(args.source, path), href))
            if url.netloc != origin:
                continue
            if not url.path.endswith("/") or url.query:
                raise ValueError(f"Unexpected dynamic link on {path}: {href}")
            queue.append(url.path)
            link["href"] = relative(url.path, path) + (f"#{url.fragment}" if url.fragment else "")
        for img in soup.select("img[src]"):
            source = urlsplit(img["src"]).path
            if source.startswith("/wp-content/themes/precision-athlete/assets/"):
                dest = "/assets/" + source.rsplit("/", 1)[-1]
            elif source.startswith("/wp-content/uploads/"):
                dest = "/media/" + source.removeprefix("/wp-content/uploads/")
                file = build / dest.lstrip("/")
                if not file.exists():
                    file.parent.mkdir(parents=True, exist_ok=True)
                    file.write_bytes(read(source))
            else:
                raise ValueError(f"Unexpected image: {source}")
            img["src"] = relative(dest, path)
            for attr in ["srcset", "sizes"]:
                img.attrs.pop(attr, None)
        for asset in ["navigation.js", "brand-motion.js", "catalogue.js", "commerce.js", "content-guard.js"]:
            soup.body.append(soup.new_tag("script", src=relative("/assets/" + asset, path) + versions.get(asset, "")))
        for comment in soup.find_all(string=lambda s: type(s).__name__ == "Comment"):
            comment.extract()
        file = build / path.strip("/") / "index.html"
        file.parent.mkdir(parents=True, exist_ok=True)
        file.write_text(str(soup), encoding="utf-8")
    if not catalogue or not currency or delivery is None:
        raise ValueError("Missing WooCommerce review data")
    data = {"products":catalogue, "currency":currency, "delivery":delivery}
    (build / "assets/catalogue.js").write_text("window.precisionReview = " + json.dumps(data) + ";\n")
    (build / ".nojekyll").touch()
    print(f"Exported {len(seen)} linked pages.")

with TemporaryDirectory(dir=root) as tmp:
    build = Path(tmp) / "docs"
    build.mkdir()
    export(build)
    shutil.copytree(build, root / "docs", dirs_exist_ok=True)
    for path in sorted((root / "docs").rglob("*"), reverse=True):
        if not (build / path.relative_to(root / "docs")).exists():
            path.rmdir() if path.is_dir() else path.unlink()
