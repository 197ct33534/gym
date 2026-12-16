"""Regression checks in two exact Chrome mobile viewports, with a simulated keyboard inset."""
import os
import re
from pathlib import Path
from urllib.parse import urlsplit

from playwright.sync_api import expect, sync_playwright

base = os.environ["FIT_URL"]
out = Path(os.environ["FIT_OUT"])
assert base.startswith("http://127.0.0.1:")


def test_size(browser, width, height):
    p = browser.new_page(viewport={"width": width, "height": height},
                         is_mobile=True, has_touch=True, locale="en-US", device_scale_factor=2)
    p.set_default_timeout(9000)
    errors = []
    p.on("pageerror", lambda error: errors.append(str(error)))
    p.on("response", lambda r: errors.append(r.status) if r.status >= 400 else None)
    cdp = p.context.new_cdp_session(p)

    def viewport(inset=0):
        cdp.send("Emulation.setDeviceMetricsOverride", dict(width=width, height=height-inset,
                 screenWidth=width, screenHeight=height, deviceScaleFactor=2, mobile=True))
        p.wait_for_function("size => innerWidth === size[0] && innerHeight === size[1]",
                            arg=[width, height-inset])

    def shot(name):
        assert p.evaluate("document.documentElement.scrollWidth <= innerWidth"), name
        p.screenshot(path=out / f"{width}x{height}-{name}.png", scale="css")

    def targets(selector):
        bad = p.locator(selector).evaluate_all("""els => els.flatMap(el=>{
            const r=el.getBoundingClientRect();
            return r.width && r.height && (r.width<44 || r.height<44)
                ? [[el.outerHTML.slice(0,65),r.width,r.height]] : [];
        })""")
        assert not bad, bad

    def tap(selector):
        p.locator(selector).first.tap()

    def go(path):
        assert p.goto(base + path).ok
        assert urlsplit(p.url).path == path

    def submit(selector):
        with p.expect_navigation() as nav:
            tap(selector)
        assert nav.value.ok

    go("/login")
    viewport()
    p.fill("[name=email]", "desktop@example.test")
    p.fill("[name=password]", os.environ["FIT_PASS"])
    submit("button.primary")
    go("/")
    shot("landing")
    go("/dashboard")
    print("Verified viewport", width, height, flush=True)
    shot("dashboard")
    tap("#menu-trigger")
    expect(p.locator("#menu nav a")).to_have_count(11)
    targets("#menu a, #menu button, #menu-trigger, .daytools a")
    shot("drawer")
    tap("#menu-trigger")
    expect(p.locator("#menu")).to_be_hidden()
    go("/diary")
    field = p.locator("#add input[type=search]")
    options = p.locator(".ingredient-options button")
    expect(options).to_have_count(6)
    for method in ["backspace", "search", "change", "button"]:
        field.fill("xyzqqq123")
        p.get_by_text("Không có món phù hợp.").wait_for()
        if method == "backspace":
            field.select_text()
            field.press("Backspace")
        elif method == "button":
            targets(".clear-query")
            tap(".clear-query")
        else:
            field.evaluate("(el,type)=>{el.value='';el.dispatchEvent(new Event(type,{bubbles:true}))}", method)
        expect(options).to_have_count(6)
        expect(field).to_have_value("")
        print(width, method, "restored 6", flush=True)

    def slow(route):
        result = route.fetch()
        p.wait_for_timeout(750)
        route.fulfill(response=result)

    p.route("**/livewire/update", slow)
    with p.expect_request("**/livewire/update"):
        field.fill("xyzqqq123")
    field.fill("")
    p.wait_for_timeout(2400)
    expect(options).to_have_count(6)
    expect(field).to_have_value("")
    p.unroute_all(behavior="wait")
    shot("restored")
    go("/foods")
    p.fill("input[type=search]", "uc ga")
    expect(p.locator(".catalog article")).to_have_count(1)
    assert p.locator(".catalog article").evaluate("el=>el.clientWidth>=el.parentNode.clientWidth-2")
    shot("one-food")
    go("/profile")
    p.fill("[name=height_cm]", "180,25")
    submit('form[action="/profile"] button.primary')
    expect(p.locator("[name=height_cm]")).to_have_value("180,25")
    expect(p.locator(".photo-name")).to_have_text("Chưa chọn ảnh")
    p.set_input_files("[name=avatar]", "public/icons/fit90-192-v2.png")
    expect(p.locator(".photo-name")).to_have_text("fit90-192-v2.png")
    go("/habits")
    time = p.locator('form[action="/tracking/water"] [name=drank_at]')
    expect(time).to_have_attribute("type", "text")
    expect(time).to_have_value(re.compile(r"[0-2][0-9]:[0-5][0-9]"))
    time.fill("2460")
    p.fill('form[action="/tracking/water"] [name=volume_ml]', "200")
    tap('form[action="/tracking/water"] button')
    expect(p.locator(".field-error")).to_contain_text("23:59")
    time.fill("")
    time.press_sequentially("1501")
    expect(time).to_have_value("15:01")
    shot("water")
    submit('form[action="/tracking/water"] button')
    row = p.locator("main details").filter(has_text="15:01").first
    row.locator("summary").tap()
    expect(row.locator("[name=drank_at]")).to_have_value("15:01")
    go("/workout-plans")
    tap('form[action="/workouts"] button')
    accept = "dialog button[data-accept]"
    submit(accept)
    tap("[data-rest]")
    targets(".set-editor input, .set-editor button, [data-rest], #stop-rest")
    expect(p.locator("[name=reps]").first).to_have_attribute("placeholder", "—")
    p.locator("#elapsed").evaluate("e=>e.dataset.start=Math.floor(Date.now()/1000)-5400")
    expect(p.locator("#long-session")).to_be_visible()
    shot("active")
    tap("#stop-rest")
    entry = p.locator("[name=reps]").first
    entry.tap()
    viewport(300)
    cdp.send("Input.imeSetComposition", {"text": "12", "selectionStart": 2, "selectionEnd": 2})
    cdp.send("Input.insertText", {"text": "12"})
    expect(entry).to_have_value("12")
    p.wait_for_timeout(300)
    rect = entry.bounding_box()
    timer = p.locator(".timer-bar").bounding_box()
    assert timer["y"] + timer["height"] <= rect["y"] and rect["y"] + rect["height"] <= height-300, (timer, rect)
    p.screenshot(path=out / f"{width}x{height}-reduced-height.png", scale="css",
                 clip={"x": 0, "y": 0, "width": width, "height": height-300})
    viewport()
    tap("button.text-red-300")
    submit(accept)
    assert not errors, errors
    p.close()


with sync_playwright() as pw:
    browser = pw.chromium.launch()
    for w, h in [(390, 844), (360, 800)]:
        test_size(browser, w, h)
    browser.close()
