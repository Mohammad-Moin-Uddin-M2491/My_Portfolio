"""Exercise a real PHP release on loopback, using disposable credentials and data.

Run with Python, PHP 8.2+, Playwright and Chrome available. Browser evidence goes
in dist/review; the writable fixture is removed after the test.
"""

import hashlib
import json
import os
from pathlib import Path
import secrets
import shutil
import socket
import subprocess
import sys
import tempfile
import time
from contextlib import contextmanager
from urllib.request import urlopen
from zipfile import ZipFile

ROOT = Path(__file__).resolve().parents[1]
DIST = ROOT / "dist"
REVIEW = DIST / "review"
WIDTHS = [360, 390, 768, 1024, 1280, 1440, 1920]
sys.path.insert(0, str(DIST / "qa-deps"))
from playwright.sync_api import expect, sync_playwright


def digest(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def protected_files(web):
    return {
        path.relative_to(web).as_posix(): digest(path)
        for directory in ("storage", "assets/uploads")
        for path in (web / directory).rglob("*")
        if path.is_file() and path.name != ".htaccess"
    }


def verify_archive(archive):
    names = set(archive.namelist())
    required = {".htaccess", "storage/.htaccess", "assets/uploads/.htaccess",
                "lib/.htaccess", "content/.htaccess", "content/default.json",
                "index.php", "lib/projects.php", "assets/portfolio-preview.webp", "robots.txt", "sitemap.xml", "owner/index.php", "owner/content-fields.php",
                "owner/project-media.php", "lib/site.php", "lib/auth.php", "lib/layout.php"}
    assert required <= names, required - names
    for name in names:
        assert not name.startswith(("/", ".", "admin/", "config/", "tools/")) or name == ".htaccess", name
        assert ".." not in Path(name).parts, name
        assert not name.startswith(("storage/", "assets/uploads/")) or name.endswith("/.htaccess"), name
        assert not name.endswith((".zip", ".bak", ".env", ".log", ".ps1", ".py", ".sql", ".yml")), name
        assert name not in {"index.html", "router.php", "login.php", "setup.php"}, name
    for src in ["style.css", "script.js", "owner/owner.css"]:
        content = (ROOT / src).read_bytes()
        assert any(archive.read(name) == content for name in names if name.endswith(Path(src).suffix)), src
    for template, assets in {"index.php": ("style.css", "script.js"), "owner/index.php": ("owner/owner.css",)}.items():
        for asset in assets:
            path = Path(asset)
            fingerprint = hashlib.sha256(archive.read(asset)).hexdigest()[:16]
            versioned = path.with_name(f"{path.stem}.{fingerprint}{path.suffix}").as_posix()
            assert archive.read(versioned) == archive.read(asset)
            assert versioned.encode() in archive.read(template)
    for name in required:
        if name.endswith(".htaccess"):
            assert archive.read(name) == (ROOT / name).read_bytes(), name
    return len(names)


def deploy(archive, web):
    """Like the reverse mirror, overwrite release files and retain server-only files."""
    before = protected_files(web)
    (web / "style.css").write_text("/* previous release */")
    (web / "script.js").write_text("/* previous release */")
    previous = web / "style.0123456789abcdef.css"
    previous.write_text("/* still referenced by an older page */")
    for name in sorted(archive.namelist(), key=lambda name: name in {"owner/index.php", "index.php"}):
        archive.extract(name, web)
    assert protected_files(web) == before, "deployment changed persistent files"
    for name in archive.namelist():
        assert (web / name).read_bytes() == archive.read(name), name
    assert previous.read_text() == "/* still referenced by an older page */"
    return len(before)


def seed(web, password):
    uploads, storage = web / "assets/uploads", web / "storage"
    uploads.mkdir(parents=True)
    storage.mkdir()
    original = json.loads((ROOT / "content/default.json").read_text("utf-8"))
    picture = "assets/uploads/existing.png"
    resume = "assets/uploads/existing.pdf"
    shutil.copyfile(ROOT / "assets/profile-pic.png", web / picture)
    shutil.copyfile(ROOT / original["resume"], web / resume)
    original.update({"resume": resume, "hero_intro": "An existing owner introduction."})
    for project in original["projects"]:
        project.pop("featured", None)  # An installation predating selected projects.
    original["projects"][0]["image"] = picture
    (storage / "content.json").write_text(json.dumps(original), "utf-8")
    (storage / "runtime-sentinel").write_bytes(secrets.token_bytes(16))
    result = subprocess.run(["php", "-r", 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);'],
                            check=True, input=password, text=True, capture_output=True)
    (storage / "owner.json").write_text(json.dumps({"password_hash": result.stdout}), "utf-8")


@contextmanager
def serve(web):
    shutil.copyfile(ROOT / "router.php", web / "router.php")
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        port = sock.getsockname()[1]
    url = f"http://127.0.0.1:{port}"
    with tempfile.TemporaryFile() as log:
        php = subprocess.Popen(["php", "-d", "display_errors=0", "-S", f"127.0.0.1:{port}", "router.php"],
                               cwd=web, stdout=log, stderr=log)
        try:
            for attempt in range(50):
                try:
                    with urlopen(url, timeout=2) as response:
                        assert response.status == 200
                    break
                except OSError:
                    if php.poll() is not None or attempt == 49:
                        raise
                    time.sleep(.1)
            yield url
        finally:
            php.terminate()
            php.wait(timeout=10)
            log.seek(0)
            errors = [line for line in log.read().decode(errors="replace").splitlines()
                      if any(word in line for word in ("PHP Warning", "PHP Fatal", "PHP Notice"))]
            assert not errors, errors


def data(web):
    return json.loads((web / "storage/content.json").read_text("utf-8"))


def open_form(form):
    # Nested details are ordinary keyboard-operable disclosure controls.
    for summary in form.locator("xpath=ancestor::details[not(@open)]/summary").all():
        summary.click()


def field(form, name):
    control = form.locator(f'[name="{name}"]')
    open_form(control)
    return control


def save(page, form, button):
    with page.expect_navigation():
        form.get_by_role("button", name=button, exact=True).click()
    expect(page.locator(".alert.error")).to_have_count(0)


def responsive(page, widths):
    for width in widths:
        page.set_viewport_size({"width": width, "height": 900})
        actual = page.evaluate("document.documentElement.scrollWidth")
        assert actual <= width, (page.url, width, actual)
    page.set_viewport_size({"width": 1440, "height": 900})


def public_review(browser, url):
    """Exercise the default PHP page before seeding any owner-managed state."""
    context = browser.new_context(viewport={"width": 1440, "height": 900}, reduced_motion="reduce",
                                  device_scale_factor=1, color_scheme="light")
    page = context.new_page()
    page.set_default_timeout(5000)
    errors, responses, measurements = [], [], []
    page.on("pageerror", lambda error: errors.append(str(error)))
    page.on("console", lambda message: errors.append(message.text) if message.type == "error" else None)
    page.on("response", lambda res: responses.append((res.url, res.status, res.headers.get("content-type", ""))))
    assert page.goto(url).status == 200
    expect(page.locator("h1")).to_have_text("Mohammad Moin Uddin Moin")
    for width in WIDTHS:
        page.set_viewport_size({"width": width, "height": 900})
        hero = page.locator(".hero-copy").bounding_box()
        portrait = page.locator(".portrait").bounding_box()
        columns = page.locator(".projects").last.evaluate("el => getComputedStyle(el).gridTemplateColumns")
        assert page.evaluate("document.documentElement.scrollWidth") <= width
        if width <= 390:
            assert portrait["y"] >= hero["y"] + hero["height"] - 1
            assert len(columns.split()) == 1
        else:
            assert portrait["x"] >= hero["x"] + hero["width"] - 1
        assert portrait["width"] <= 386
        measurements.append(dict(width=width, hero_height=round(page.locator(".hero").bounding_box()["height"]),
                                 portrait_width=round(portrait["width"]), project_columns=columns))
    page.set_viewport_size({"width": 1440, "height": 900})
    def capture(name):
        page.screenshot(path=REVIEW / (name + ".png"), animations="disabled")
    capture("desktop-light")
    page.locator(".theme-toggle").click()
    page.reload()
    expect(page.locator("html")).to_have_attribute("data-theme", "dark")
    capture("desktop-dark")
    page.locator(".theme-toggle").click()
    page.locator('.actions a[href="#work"]').click()
    expect(page.locator('.nav-links a[href="#work"]')).to_have_attribute("aria-current", "location")
    capture("desktop-projects")
    page.locator(".project-art").first.click()
    expect(page.locator("dialog")).to_be_visible()
    page.keyboard.press("Escape")
    expect(page.locator("dialog")).to_be_hidden()
    page.set_viewport_size({"width": 390, "height": 844})
    page.goto(url)
    capture("mobile-home")
    skip = page.locator(".skip")
    assert skip.bounding_box()["y"] + skip.bounding_box()["height"] <= 0
    page.keyboard.press("Tab")
    expect(skip).to_be_focused()
    assert skip.bounding_box()["y"] >= 0
    page.locator(".menu-toggle").click()
    expect(page.locator(".menu-toggle")).to_have_attribute("aria-expanded", "true")
    page.keyboard.press("Escape")
    expect(page.locator(".menu-toggle")).to_be_focused()
    page.locator(".menu-toggle").click()
    page.locator('.nav-links a[href="#work"]').click()
    expect(page.locator(".menu-toggle")).to_have_attribute("aria-expanded", "false")
    capture("mobile-projects")
    assert page.locator(".hero-links a").count() == 3
    for link in page.locator(".hero-links a").all():
        assert link.get_attribute("href").startswith(("https://", "mailto:"))
    pdf = page.locator(".actions a").last.get_attribute("href")
    assert context.request.get(url + "/" + pdf).body().startswith(b"%PDF")
    for img in page.locator("main img").all():
        img.scroll_into_view_if_needed()
        expect(img).to_have_js_property("complete", True)
        assert img.evaluate("el => el.naturalWidth > 0")
    assert any(".css" in name and "text/css" in mime for name, _, mime in responses)
    assert any(".js" in name and "javascript" in mime for name, _, mime in responses)
    assert all(status < 400 for _, status, _ in responses) and not errors, (responses, errors)
    (REVIEW / "public-layout.json").write_text(json.dumps(measurements, indent=2))
    context.close()


def lifecycle(browser, url, web, archive, password):
    context = browser.new_context(viewport={"width": 1440, "height": 900}, reduced_motion="reduce")
    owner = context.new_page()
    public = context.new_page()
    errors = []
    for page in (owner, public):
        page.set_default_timeout(5000)
        page.on("pageerror", lambda error: errors.append(str(error)))
        page.on("response", lambda res: errors.append(f"{res.status} {res.url}") if res.status >= 400 else None)

    def visit():
        assert public.goto(url).status == 200

    def edit(title):
        owner.goto(url + "/owner/")
        row = owner.locator(".project-row").filter(has_text=title)
        row.get_by_role("link", name="Edit", exact=True).click()
        return owner.locator("#project-form form")

    def project_record():
        return next(p for p in data(web)["projects"] if p["title"] == title)

    owner.goto(url + "/owner/")
    owner.locator('[name="password"]').fill(password)
    owner.get_by_role("button", name="Sign in", exact=True).click()
    expect(owner.locator("#projects")).to_be_visible()
    responsive(owner, WIDTHS)
    owner.screenshot(path=REVIEW / "owner-dashboard.png", animations="disabled")
    owner.set_viewport_size({"width": 390, "height": 844})
    owner.screenshot(path=REVIEW / "owner-mobile.png", animations="disabled")
    owner.set_viewport_size({"width": 1440, "height": 900})
    title = "Release verification project"
    form = owner.locator("#project-form form")
    field(form, "title").fill(title)
    field(form, "description").fill("A temporary entry for release verification.")
    field(form, "category").fill("Test project")
    field(form, "tags").fill("PHP, JavaScript")
    field(form, "project_image").set_input_files({"name": "notes.png", "mimeType": "image/png", "buffer": b"Plain notes."})
    owner.get_by_role("button", name="Save project", exact=True).click()
    expect(owner.locator(".alert.error")).to_contain_text("JPG, PNG, or WebP")
    assert all(project["title"] != title for project in data(web)["projects"])
    field(form, "title").fill(title)
    field(form, "description").fill("A temporary entry for release verification.")
    field(form, "category").fill("Test project")
    field(form, "tags").fill("PHP, JavaScript")
    field(form, "project_image").set_input_files(ROOT / "assets/profile-pic.png")
    field(form, "gallery[]").set_input_files([ROOT / "assets/profile-pic.png", ROOT / "assets/profile-pic-2.png"])
    field(form, "new_captions").fill("First view\nSecond view")
    field(form, "position").fill("1")
    field(form, "featured").check()
    field(form, "objective").fill("Exercise editing with a private source repository.")
    save(owner, form, "Save project")
    created = project_record()
    assert created["id"] == data(web)["projects"][0]["id"]
    assert len(created["gallery"]) == 2 and created["gallery"][1]["caption"] == "Second view"
    for path in [created["image"], *(item["image"] for item in created["gallery"])]:
        assert (web / path).is_file()
    visit()
    expect(public.get_by_role("heading", name=title, exact=True)).to_be_visible()
    card = public.locator(".project").filter(has=public.get_by_role("heading", name=title, exact=True))
    card.locator("summary").filter(has_text="Gallery").click()
    card.locator(".gallery a").first.click()
    expect(public.locator("#viewer-caption")).to_contain_text("First view")
    public.keyboard.press("ArrowRight")
    expect(public.locator("#viewer-caption")).to_contain_text("Second view")
    public.keyboard.press("Escape")
    expect(card.locator(".gallery a").first).to_be_focused()
    card.locator("summary").filter(has_text="Project details").click()
    expect(card.get_by_text("Exercise editing with a private source repository.")).to_be_visible()
    form = edit(title)
    stale = context.new_page()
    stale.goto(owner.url)
    field(form, "description").fill("Revised release verification description.")
    field(form, "captions[0]").fill("Revised first caption")
    field(form, "position").fill("2")
    field(form, "visible").uncheck()
    save(owner, form, "Save project")
    assert data(web)["projects"][1]["id"] == created["id"]
    assert project_record()["gallery"][0]["caption"] == "Revised first caption"
    visit()
    expect(public.get_by_role("heading", name=title, exact=True)).to_have_count(0)
    stale.locator("#project-form").get_by_role("button", name="Save project").click()
    expect(stale.locator(".alert.error")).to_contain_text("another tab")
    stale.close()

    form = edit(title)
    field(form, "visible").check()
    field(form, "featured").uncheck()
    save(owner, form, "Save project")
    visit()
    expect(public.get_by_text("Revised release verification description.", exact=True)).to_be_visible()
    public_titles = public.locator(".project h3").all_text_contents()
    assert public_titles.index(title) > 0, public_titles

    profile = owner.locator("#profile form")
    field(profile, "hero_intro").fill("An owner-edited introduction for release verification.")
    for photo in ["hero_photo", "about_photo"]:
        field(profile, photo).set_input_files(ROOT / "assets/profile-pic-2.png")
    field(profile, "resume").set_input_files(ROOT / "assets/Mohammad_Moin_Uddin_Moin_Professional_CV.pdf")
    save(owner, profile, "Save profile")
    visit()
    expect(public.get_by_text("An owner-edited introduction for release verification.", exact=True)).to_be_visible()
    saved = data(web)
    assert saved["hero_photo"] != saved["about_photo"]
    expect(public.locator(".portrait img")).to_have_attribute("src", saved["hero_photo"])
    expect(public.locator(".about-photo")).to_have_count(0)
    resume = saved["resume"]
    assert resume.startswith("assets/uploads/") and resume != "assets/uploads/existing.pdf"
    assert context.request.get(url + "/" + resume).body() == (ROOT / "assets/Mohammad_Moin_Uddin_Moin_Professional_CV.pdf").read_bytes()
    assert public.locator(f'a[href$="{resume}"]').count() > 0
    expertise = owner.locator("#sections form").first
    field(expertise, "detail").fill("Updated expertise detail.")
    save(owner, expertise, "Save entry")
    custom = owner.locator("#custom_sections form").last
    field(custom, "title").fill("Release notes")
    field(custom, "text").fill("A temporary custom section.")
    save(owner, custom, "Save entry")
    visit()
    expect(public.get_by_text("Updated expertise detail.", exact=True)).to_be_visible()
    expect(public.get_by_text("A temporary custom section.", exact=True)).to_be_visible()

    count = deploy(archive, web)
    visit()
    expect(public.get_by_text("A temporary custom section.", exact=True)).to_be_visible()
    real_title = data(web)["projects"][0]["title"]
    form = edit(real_title)
    responsive(owner, WIDTHS)
    owner.locator("#project-form").scroll_into_view_if_needed()
    owner.evaluate("document.querySelector('#project-form').scrollIntoView({block:'start'})")
    owner.screenshot(path=REVIEW / "owner-project-edit.png", animations="disabled")

    form = edit(title)
    field(form, "description").fill("Editable after the second deployment.")
    save(owner, form, "Save project")
    visit()
    expect(public.get_by_text("Editable after the second deployment.", exact=True)).to_be_visible()
    row = owner.locator(".project-row").filter(has_text=title)
    owner.once("dialog", lambda dialog: dialog.accept())
    row.get_by_role("button", name="Delete", exact=True).click()
    custom = owner.locator("#custom_sections form").first
    open_form(custom)
    owner.once("dialog", lambda dialog: dialog.accept())
    custom.get_by_role("button", name="Delete entry").click()
    visit()
    expect(public.get_by_role("heading", name=title, exact=True)).to_have_count(0)
    expect(public.get_by_text("A temporary custom section.", exact=True)).to_have_count(0)
    password_form = owner.locator("#security form")
    replacement = secrets.token_urlsafe(24)
    field(password_form, "current_password").fill(password)
    field(password_form, "new_password").fill(replacement)
    save(owner, password_form, "Update password")
    expect(owner.locator(".alert.success")).to_contain_text("Password changed")
    assert not errors, errors
    owner.get_by_role("button", name="Sign out").click()
    expect(owner.locator('[name="password"]')).to_be_visible()
    before = digest(web / "storage/content.json")
    csrf = owner.locator('[name="csrf"]').input_value()
    refused = context.request.post(url + "/owner/", form={"csrf": csrf, "action": "project"}, max_redirects=0)
    assert refused.status in (303, 401, 403)
    assert digest(web / "storage/content.json") == before
    assert context.request.post(url + "/owner/", form={"action": "project"}).status in (400, 403)
    for path in ["/storage/content.json", "/storage/owner.json", "/content/default.json"]:
        assert context.request.get(url + path).status in (403, 404)
    owner.locator('[name="password"]').fill(replacement)
    owner.get_by_role("button", name="Sign in", exact=True).click()
    expect(owner.locator("#projects")).to_be_visible()
    context.close()
    return count


def main():
    subprocess.run([sys.executable, str(ROOT / "tools/package-deploy.py")], check=True)
    REVIEW.mkdir(exist_ok=True, parents=True)
    password = secrets.token_hex(4)  # Existing shorter passwords remain usable.
    with tempfile.TemporaryDirectory(prefix="release-check-", dir=DIST) as fixture:
        web = Path(fixture)
        saved = web / "fixture"
        saved.mkdir()
        seed(saved, password)
        with ZipFile(DIST / "portfolio-deploy.zip") as archive:
            size = verify_archive(archive)
            preview = web / "preview"
            preview.mkdir()
            deploy(archive, preview)
            first_count = deploy(archive, saved)
            with serve(saved) as url, serve(preview) as preview_url, sync_playwright() as playwright:
                browser = playwright.chromium.launch(channel=os.environ.get("PORTFOLIO_BROWSER", "chrome"))
                public_review(browser, preview_url)
                second_count = lifecycle(browser, url, saved, archive, password)
                browser.close()
    print(f"PASS: {size} release files. SHA-256 checks covered {first_count} and {second_count} persistent files.")
    print("PASS: owner CRUD, ordering, visibility, media, captions, profile, resume, expertise, custom sections,")
    print("      public rendering, stale revision, logout and authorization. Owner widths:", WIDTHS)


if __name__ == "__main__":
    main()
