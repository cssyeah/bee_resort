"""Writes style.json and palettes.json as default values of the template options (templateDetails.xml),
so that the template looks the same when it is installed alone, without the quickstart.

    python _resource/build/defaults.py
"""
import json
import os
import re
from xml.sax.saxutils import escape

here = os.path.dirname(os.path.abspath(__file__))
xml = os.path.join(here, "..", "..", "templates", "bee_resort", "templateDetails.xml")


def load(name):
    with open(os.path.join(here, name), encoding="utf-8") as f:
        return json.load(f)


def font(*weights):
    return json.dumps({"family": "Hanken Grotesk", "category": "sans-serif", "weights": list(weights)})


values = load("style.json")
values.pop("logo_text")  # the site name is used
values.pop("logo_slogan")
values["font_body"] = font(300, 400, 500, 600, 700)
values["font_heading"] = font(200, 300, 600, 700)
values["colors"] = json.dumps(load("palettes.json"))

with open(xml, encoding="utf-8") as f:
    text = f.read()

for name, value in values.items():
    value = escape(value, {'"': "&quot;"})
    tag = re.search(r'<field\s[^>]*?name="%s"[^>]*>' % name, text)

    if not tag:
        print("missing", name)
        continue

    old = tag.group(0)
    if re.search(r'\sdefault="[^"]*"', old):
        new = re.sub(r'\sdefault="[^"]*"', lambda m: ' default="%s"' % value, old, count=1)
    else:
        new = old.replace('name="%s"' % name, 'name="%s" default="%s"' % (name, value))
    text = text.replace(old, new, 1)

with open(xml, "w", encoding="utf-8", newline="\n") as f:
    f.write(text)
print(len(values), "defaults")
