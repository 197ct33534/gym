"""Opt-in live run with the public Evan-Amos Banana-Single.jpg fixture only."""
from hashlib import sha256
import os
from pathlib import Path
import re
from playwright.sync_api import sync_playwright, expect

base = os.environ["FIT_URL"]
assert re.fullmatch(r"http://127\.0\.0\.1:\d+", base)
out = Path(os.environ["FIT_OUT"])
photo = Path(os.environ["FIT_TOOLS"]) / "Banana-Single.jpg"
digest = "fe23c58652b3da3471fd86bf333aa27b45f2d9238ad03b42f4dfc795acf3954c"
if sha256(photo.read_bytes()).hexdigest() != digest:
    raise ValueError("Unexpected image. Use the pinned public banana fixture.")


def submit(selector):
    with p.expect_navigation(timeout=120000) as navigation:
        p.locator(selector).first.tap(timeout=120000)
    assert navigation.value.ok


def empty_diary():
    tab = p.context.new_page()
    assert tab.goto(base + "/diary").ok
    expect(tab.locator("section.tile details")).to_have_count(0)
    expect(tab.locator("main")).to_contain_text("Chưa ghi món trong ngày")
    tab.close()


def shot(name):
    p.wait_for_load_state("load")
    p.evaluate("document.fonts.ready")
    p.screenshot(path=out / (name + ".png"), full_page=True, scale="css")
    assert p.evaluate("document.documentElement.scrollWidth <= innerWidth + 1")


def run():
    p.goto(base + "/login")
    p.fill("[name=email]", "iphone@example.test")
    p.fill("[name=password]", os.environ["FIT_PASS"])
    submit("button.primary")
    assert p.evaluate("getComputedStyle(document.body).getPropertyValue('--surface').trim()")
    empty_diary()
    p.goto(base + "/recognitions")
    p.set_input_files("[name=photo]", photo)
    p.check("[name=consent]")
    submit("main form button.primary")
    p.locator("#portions, main .text-amber-300, main a[href='/diary#add']").first.wait_for(timeout=110000)
    shot("proposal")
    expect(p.locator("main")).to_contain_text("AI ước tính")
    expect(p.locator("main section").first).to_contain_text(re.compile("chuối", re.I))
    print("Gemini identified banana", flush=True)
    empty_diary()
    p.fill("[name=detail]", "100 g chuối tươi đã bỏ vỏ, không thêm gì.")
    while p.locator("#rows fieldset").count() > 1:
        p.locator("#rows fieldset button").last.tap()
    option = p.locator('#rows option').filter(has_text="Chuối").first
    p.select_option("#rows [data-key=food_id]", option.get_attribute("value"))
    p.select_option("#rows [data-key=unit]", "g")
    for key in ("min", "amount", "max"):
        p.fill(f"#rows [data-key={key}]", "100")
    submit("#portions button.primary")
    expect(p.locator("#preview")).to_contain_text("89 kcal")
    shot("preview")
    empty_diary()
    print("No meal before confirmation", flush=True)
    p.check("#preview [name=confirmed]")
    submit("#preview button.primary")
    p.goto(base + "/diary")
    expect(p.locator("section.tile details")).to_have_count(1)
    expect(p.locator("main")).to_contain_text("AI ước tính · đã duyệt")
    expect(p.locator("main")).to_contain_text("89 kcal")
    shot("diary")
    print("Confirmed once, 89 kcal", flush=True)
    p.goto(base + "/conversations")
    p.fill("[name=question]", "Tôi đã ăn bao nhiêu kcal và còn bao nhiêu kcal, đạm hôm nay?")
    p.check("[name=consent]")
    submit("main form button.primary")
    p.locator("main article.mr-6 .whitespace-pre-line, main article.mr-6 .text-amber-300").first.wait_for(timeout=110000)
    shot("reply")
    reply = p.locator("main article").last
    print(reply.inner_text()[:350], flush=True)
    expect(reply).to_contain_text("Đã ghi 89 kcal")
    expect(reply).to_contain_text("Còn 2311 kcal")
    expect(reply).to_contain_text("158.91 g")


with sync_playwright() as pw:
    browser = pw.chromium.launch()
    context = browser.new_context(viewport={"width": 360, "height": 800}, has_touch=True, is_mobile=True, locale="vi-VN")
    p = context.new_page()
    p.set_default_timeout(9000)
    try:
        run()
    except Exception:
        p.screenshot(path=out / "failure.png", full_page=True)
        print(p.url, p.locator("main").inner_text()[:350], flush=True)
        raise
    finally:
        browser.close()
