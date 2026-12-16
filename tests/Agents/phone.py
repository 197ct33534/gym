"""Run the mobile-agent-testers web driver against a disposable FIT90 account."""
import os
from pathlib import Path
import re
import sys
from urllib.parse import urlsplit

from playwright.sync_api import sync_playwright

sys.path.insert(0, str(Path(os.environ["FIT_TOOLS"]) / "mobile-agent-testers/scripts/web"))
from browser import Browser

user = sys.argv[1]
device = {"android": "Pixel 5", "iphone": "iPhone 13 Mini"}[user]
base = os.environ["FIT_URL"]
assert re.fullmatch(r"http://127\.0\.0\.1:\d+", base)
out = Path(os.environ["FIT_OUT"]) / user
out.mkdir()
errors = []


def go(path):
    response = page.goto(base + path)
    assert response.status == (404 if path == "/missing-qa" else 200), path
    assert urlsplit(page.url).path == urlsplit(path).path, page.url


def tap(selector):
    page.locator(selector).first.tap()


def fill(name, text):
    page.locator(f'[name="{name}"]').first.fill(text)


def save(selector):
    with page.expect_navigation() as nav:
        tap(selector)
    assert nav.value.ok and not page.locator("main [role=alert]:visible").count(), page.url


def capture(name):
    state = phone.do("screen", [str(out / (name + ".png"))])
    assert "error" not in state
    if page.evaluate("document.documentElement.scrollWidth > innerWidth + 1"):
        errors.append("overflow " + name)
    if name != "missing-qa":
        errors.extend(e for e in state["events"] if e.startswith(("HTTP ", "page error:")))
    print(user, name, state["engine"], flush=True)


def check():
    fill("email", user + "@example.test")
    fill("password", os.environ["FIT_PASS"])
    save("button.primary")
    go("/dashboard")
    capture("home")
    box = page.locator("#menu-trigger").bounding_box()
    phone.do("tap", [str(int(box["x"] + 10)), str(int(box["y"] + 12))])
    page.locator("#menu nav").wait_for()
    capture("menu")
    assert page.locator("#menu nav a").count() == 11
    save('#menu a[href="/workout-plans"]')
    start = 'form[action="/workouts"] button'
    accept = "dialog button[data-accept]"
    tap(start)
    tap("dialog [data-dismiss]")
    tap(start)
    save(accept)
    tap("[data-rest]")
    assert "Nghỉ" in page.inner_text("#rest")
    fill("reps", "0")
    tap(".set-editor button")
    assert page.locator(".field-error").count() == 3
    capture("set-validation")
    assert page.locator(".field-error").evaluate_all("els=>els.every(e=>e.scrollWidth<=e.clientWidth+1)")
    tap("button.text-red-300")
    save(accept)
    tap(start)
    save(accept)
    for name, value in [("reps", "10"), ("load_kg", "15"), ("rest_seconds", "60")]:
        fill(name, value)
    save('.set-editor button')
    tap('form[action$="/finish"] button')
    save(accept)
    assert "Đã hoàn tất" in page.inner_text("main")
    capture("completed")
    go("/diary")
    page.fill("input[type=search]", "uc ga")
    page.wait_for_function("document.querySelectorAll('.ingredient-options button').length === 1")
    tap(".ingredient-options button")
    fill("items[0][amount]", "150")
    page.locator("#add output").first.get_by_text("15.000 g").wait_for()
    page.select_option('select[name="items[0][unit]"]', "g")
    save('form[action="/meals"] button.primary')
    assert "247,5 kcal" in page.inner_text("main")
    capture("meal")
    go("/progress")
    tap("#record button")
    assert page.locator(".field-error").count() == 1
    fill("kg", "118.2")
    fill("waist_cm", "106")
    save("#record button")
    page.locator(".apexcharts-canvas").first.wait_for()
    go("/habits")
    fill("volume_ml", "300")
    save('form[action="/tracking/water"] button')
    go("/meal-plans")
    fill("title", "Tuần thử " + user)
    save('form[action="/meal-plans"] button')
    capture("plan")
    for path in ["", "dashboard", "workout-plans", "workouts", "exercises", "workout-plans/create",
                 "foods", "foods/create", "diary", "progress", "goals", "reports", "habits",
                 "conversations", "recognitions", "meal-plans", "profile", "missing-qa"]:
        go("/" + path)
        if path in ["conversations", "recognitions"]:
            assert "API_KEY" not in page.inner_text("main")
        if path == "dashboard":
            assert page.locator(".matrix .done").count() == 1
            assert page.inner_text(".dial b") == "247,5"
            page.locator(".energy").scroll_into_view_if_needed()
            capture("nutrition")
            page.evaluate("window.scrollTo(0, 0)")
            label = page.locator(".daypicker label")
            date = page.locator(".daypicker input").input_value()
            assert label.get_attribute("data-date-display") == "/".join(reversed(date.split("-")))
            assert label.evaluate("el=>getComputedStyle(el,'::after').content") != "none"
        if path == "reports":
            save('a[href*="period=month"]')
            tap("main details summary")
        capture(path.replace("/", "-") or "landing")
    assert not errors, errors


with sync_playwright() as pw:
    phone = Browser(pw, {"WEB_DEVICE": device, "WEB_URL": base + "/login", "THEME": "dark",
                         "LOCALE": "vi-VN", "REDUCE_MOTION": "true"})
    page = phone.page
    page.set_default_timeout(9000)
    try:
        check()
    except Exception:
        page.screenshot(path=out / "failure.png")
        print(user, page.url, errors, flush=True)
        raise
    finally:
        phone.close()
