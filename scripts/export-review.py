"""Export linked public pages from the local catalogue to GitHub Pages.

Usage: python3 scripts/export-review.py [--cache .local/snapshot]
Optional cache mirrors the source URL paths, with index.html for pages.
Requires beautifulsoup4. The seed catalogue has no transactional controls.
"""
import argparse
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
args = parser.parse_args()
root = Path(__file__).resolve().parents[1]
theme = root / "theme/precision-athlete"
origin = urlsplit(args.source).netloc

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
    shutil.copy(theme / "style.css", build / "style.css")
    queue = deque(["/"])
    seen = set()
    while queue:
        path = queue.popleft()
        if path in seen:
            continue
        seen.add(path)
        soup = BeautifulSoup(read(path), "html.parser")
        title = soup.title.get_text()
        for element in soup.select("script, link, style, noscript"):
            element.decompose()
        if soup.select_one("main form"):
            raise ValueError(f"Review requires a catalogue page without a live form: {path}")
        soup.head.clear()
        for tag, attrs in [
            ("meta", {"charset": "utf-8"}),
            ("meta", {"name": "viewport", "content": "width=device-width, initial-scale=1"}),
            ("meta", {"name": "robots", "content": "noindex,nofollow"}),
            ("link", {"rel": "icon", "href": relative("/assets/emblem.png", path)}),
            ("link", {"rel": "stylesheet", "href": relative("/style.css", path)}),
        ]:
            soup.head.append(soup.new_tag(tag, attrs=attrs))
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
        script = soup.new_tag("script", src=relative("/assets/navigation.js", path))
        soup.body.append(script)
        for comment in soup.find_all(string=lambda s: type(s).__name__ == "Comment"):
            comment.extract()
        file = build / path.strip("/") / "index.html"
        file.parent.mkdir(parents=True, exist_ok=True)
        file.write_text(str(soup), encoding="utf-8")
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
