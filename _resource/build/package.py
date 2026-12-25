"""Builds _resource/dist/:
  pkg_bee_resort_<version>.zip          template + Bee plugin + flex layout module, for an existing site
  bee_resort_quickstart_<version>.zip   Joomla with the template and the demo content

    python _resource/build/package.py <Joomla full package.zip> <php executable>
"""
import io
import os
import subprocess
import sys
import zipfile

here = os.path.dirname(os.path.abspath(__file__))
root = os.path.abspath(os.path.join(here, "..", ".."))
dist = os.path.join(root, "_resource", "dist")
version = "1.0.0"
joomla, php = sys.argv[1:3]

# Written by the site itself, never shipped.
SKIP = ("templates/bee_resort/css/generated/", "plugins/system/bee/media/cache/", "templates/bee_resort/custom/")


def tree(folder):
    for base, _, files in os.walk(os.path.join(root, folder)):
        for name in sorted(files):
            path = os.path.join(base, name)
            rel = os.path.relpath(path, root).replace(os.sep, "/")
            if not rel.startswith(SKIP):
                yield path, rel


def pack(folder):
    data = io.BytesIO()
    with zipfile.ZipFile(data, "w", zipfile.ZIP_DEFLATED) as z:
        for path, rel in tree(folder):
            z.write(path, rel[len(folder) + 1:])
    return data.getvalue()


MANIFEST = f"""<?xml version="1.0" encoding="utf-8"?>
<extension type="package" method="upgrade">
    <name>Bee Resort</name>
    <packagename>bee_resort</packagename>
    <version>{version}</version>
    <creationDate>2026-12</creationDate>
    <author>Bee Framework</author>
    <authorUrl>https://www.beethemepro.com</authorUrl>
    <copyright>(C) 2026 Bee Framework</copyright>
    <license>GNU General Public License version 2 or later</license>
    <description>Bee Resort template, Bee Framework plugin and Bee Flex Layout module.</description>
    <scriptfile>script.php</scriptfile>
    <files>
        <file type="plugin" id="bee" group="system">plg_system_bee.zip</file>
        <file type="module" id="mod_bee_flex_layout" client="site">mod_bee_flex_layout.zip</file>
        <file type="template" id="bee_resort" client="site">tpl_bee_resort.zip</file>
    </files>
</extension>
"""

os.makedirs(dist, exist_ok=True)
target = os.path.join(dist, f"pkg_bee_resort_{version}.zip")
with zipfile.ZipFile(target, "w", zipfile.ZIP_DEFLATED) as z:
    z.writestr("pkg_bee_resort.xml", MANIFEST)
    # Enables the plugin after the installation.
    z.write(os.path.join(root, "administrator/manifests/packages/bee/script.php"), "script.php")
    z.writestr("plg_system_bee.zip", pack("plugins/system/bee"))
    z.writestr("mod_bee_flex_layout.zip", pack("modules/mod_bee_flex_layout"))
    z.writestr("tpl_bee_resort.zip", pack("templates/bee_resort"))
print(target, os.path.getsize(target) // 1024, "KB")

sql = subprocess.run([php, os.path.join(here, "dump.php")], capture_output=True, check=True).stdout
target = os.path.join(dist, f"bee_resort_quickstart_{version}.zip")
with open(joomla, "rb") as f, open(target, "wb") as out:
    out.write(f.read())
with zipfile.ZipFile(target, "a", zipfile.ZIP_DEFLATED) as z:
    for folder in ("templates/bee_resort", "plugins/system/bee", "modules/mod_bee_flex_layout", "administrator/manifests/packages/bee", "images/bee-resort"):
        for path, rel in tree(folder):
            z.write(path, rel)
    z.write(os.path.join(root, "administrator/manifests/packages/pkg_bee.xml"), "administrator/manifests/packages/pkg_bee.xml")
    for folder in ("language/en-GB", "administrator/language/en-GB"):
        for path, rel in tree(folder):
            if "bee" in os.path.basename(rel):
                z.write(path, rel)
    z.writestr("installation/sql/mysql/custom.sql", sql)
print(target, os.path.getsize(target) // 1024, "KB, sql", len(sql) // 1024, "KB")
