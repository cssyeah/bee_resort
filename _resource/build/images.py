"""Downloads the Unsplash photos of the mockup into images/bee-resort/ and writes images.json:
photo id => {size: file}. Files already there are kept. When images.json exists, only the files it lists are downloaded
(the sizes the demo content uses); delete it to start again with all sizes.

    python _resource/build/images.py
"""
import concurrent.futures as cf
import glob
import html
import json
import os
import re
import unicodedata
import urllib.request

here = os.path.dirname(os.path.abspath(__file__))
root = os.path.abspath(os.path.join(here, "..", ".."))
out = os.path.join(root, "images", "bee-resort")
os.makedirs(out, exist_ok=True)

text = ""
for name in sorted(glob.glob(os.path.join(here, "..", "mockup_html", "*.html"))) + [os.path.join(here, "seed.php")]:
    with open(name, encoding="utf-8") as f:
        text += html.unescape(f.read())

alts, used = {}, set()
for tag in re.findall(r"<img[^>]*>", text):
    photo = re.search(r"unsplash\.com/(photo-[\w-]+)", tag)
    alt = re.search(r'alt="([^"]+)"', tag)
    if photo and alt:
        alts.setdefault(photo[1], alt[1])
photos = sorted(set(re.findall(r"unsplash\.com/(photo-[\w-]+)", text)))


def slug(value):
    value = unicodedata.normalize("NFKD", value.replace("đ", "d")).encode("ascii", "ignore").decode().lower()
    return re.sub(r"[^a-z0-9]+", "-", value).strip("-")[:48].strip("-")


mapping, jobs = {}, []
for photo in photos:
    name = slug(alts.get(photo, "")) or "resort"
    base, n = name, 1
    while name in used:
        n += 1
        name = f"{base}-{n}"
    used.add(name)
    mapping[photo] = {}
    for size in (600, 1000, 1800):
        file = f"{name}-{size}.jpg"
        mapping[photo][size] = "images/bee-resort/" + file
        jobs.append((f"https://images.unsplash.com/{photo}?fm=jpg&fit=crop&w={size}&q=75", os.path.join(out, file)))

listed = os.path.join(here, "images.json")
if os.path.exists(listed):
    with open(listed, encoding="utf-8") as f:
        mapping = json.load(f)
    jobs = [(f"https://images.unsplash.com/{photo}?fm=jpg&fit=crop&w={size}&q=75", os.path.join(root, file)) for photo, sizes in mapping.items() for size, file in sizes.items()]


def get(job):
    url, path = job
    if os.path.exists(path):
        return None
    try:
        with urllib.request.urlopen(urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0"}), timeout=25) as r:
            data = r.read()
    except Exception as e:
        return f"{url} {e}"
    if data[:3] != b"\xff\xd8\xff":
        return f"{url} not a JPEG"
    with open(path, "wb") as f:
        f.write(data)


with cf.ThreadPoolExecutor(8) as pool:
    errors = [e for e in pool.map(get, jobs) if e]
with open(os.path.join(here, "images.json"), "w", encoding="utf-8", newline="\n") as f:
    json.dump(mapping, f, indent=1)
print(len(photos), "photos,", len(jobs), "files, errors:", errors)
