"""Read-only Playwright smoke checks for the public storefront and home interactions."""
import os
from urllib.parse import urlsplit

from playwright.sync_api import expect, sync_playwright

base = os.getenv("PGR_BASE", "http://localhost/peakgear").rstrip("/") + "/"
if not __debug__ or urlsplit(base).hostname not in ("localhost", "127.0.0.1"):
    raise SystemExit("Use a local installation with assertions enabled.")


def visit(page, path):
    response = page.goto(base + path)
    assert response.status == 200, (path, response.status)
    page.evaluate("document.fonts.ready")
    expect(page.locator("main h1")).to_be_visible()
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), path


with sync_playwright() as playwright:
    browser = playwright.chromium.launch(executable_path=os.getenv("CHROMIUM"))
    errors = []
    for width in (320, 390, 768, 1051, 1366):
        page = browser.new_page(viewport={"width": width, "height": 860})
        page.on("pageerror", lambda error: errors.append(str(error)))
        for route in ("equipment", "about", "how-it-works", "gear-guide", "faq", "contact",
                      "rental-policy", "terms", "privacy", "login", "register", ""):
            visit(page, route)
        if width < 1051:
            page.locator(".menu").click()
            expect(page.locator("#public-nav.show")).to_be_visible()
            page.keyboard.press("Escape")
            expect(page.locator("#public-nav")).to_be_hidden()
        if width == 1366:
            panel = page.locator(".home-portal-left")
            start = panel.bounding_box()["x"]
            for y in (700, 0):
                page.evaluate("y => scrollTo({top:y, behavior:'instant'})", y)
                page.wait_for_function("y => scrollY === y", arg=y)
                page.evaluate("new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))")
                travel = abs(panel.bounding_box()["x"] - start)
                assert (travel > 100 if y else travel < 1), (y, travel)
        featured = page.locator(".home-featured")
        if featured.count():
            button = featured.locator("header a").bounding_box()
            first = featured.locator("article").first.bounding_box()
            assert first["y"] - button["y"] - button["height"] >= 22
            if width == 1366:
                assert not featured.locator("article[inert]").count()
            deck = page.locator(".home-deck.is-deck")
            if deck.count():
                deck.press("ArrowRight")
                expect(page.locator("[data-deck-status]")).to_have_text(
                    f"2 / {deck.locator('article').count()}")
                page.locator("[data-deck-prev]").click()
                expect(deck.locator("article").first).not_to_have_attribute("inert", "")
        page.close()

    for mode in ({"reduced_motion": "reduce"}, {"java_script_enabled": False}):
        page = browser.new_page(viewport={"width": 390, "height": 844}, **mode)
        visit(page, "")
        expect(page.locator(".home-portal-panel").first).to_be_hidden()
        if "java_script_enabled" in mode:
            expect(page.locator("#public-nav a").first).to_be_visible()
            visit(page, "equipment")
            expect(page.locator("#filters button")).to_be_visible()
    assert not errors, errors
    browser.close()
    print("Storefront checks passed.")
