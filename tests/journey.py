"""Chromium pilot on a disposable, schema-only pgr_v3_test. Leaves synthetic fixtures."""
import os
import secrets
import subprocess
from pathlib import Path

from playwright.sync_api import sync_playwright

if not __debug__ or os.getenv("PGR_ISOLATED") != "yes":
    raise SystemExit("Use an isolated installation with assertions enabled.")
base = os.getenv("PGR_BASE", "http://localhost/peakgear").rstrip("/")
assert base in ("http://localhost/peakgear","http://localhost:8181/peakgear")
port = int(os.getenv("PGR_PORT", "3306"))
config = Path(".env").read_text().splitlines()
assert "database.default.database = pgr_v3_test" in config
assert "database.default.hostname = 127.0.0.1" in config
assert f"database.default.port = {port}" in config
assert f"app.baseURL = '{base}/'" in config


def sql(statement):
    return subprocess.check_output([
        "mysql", "--host=127.0.0.1", f"--port={port}", "--user=" + os.environ["PGR_DB_USER"],
        "-N", "-B", "pgr_v3_test", "-e", statement,
    ], text=True).strip()


assert sql("SELECT DATABASE(), @@port") == f"pgr_v3_test\t{port}"
for table in ("users", "rentals", "rental_items", "equipment_items", "stock_adjustments"):
    assert sql("SELECT COUNT(*) FROM " + table) == "0", "Requires empty schema"

pw = secrets.token_hex(12)
problems = []


def page():
    t = browser.new_page(viewport={"width": 390, "height": 840})
    t.set_default_timeout(12000)
    t.on("dialog", lambda d: d.accept())
    t.on("pageerror", lambda e: problems.append(str(e)))
    return t


def visit(t, path):
    response = t.goto(base + path)
    assert response.status == 200 and t.url.startswith(base + "/"), (path, response.status)
    assert t.evaluate("""() => [...document.querySelectorAll('a[href],form[action],img[src],script[src],link[href]')]
      .every(el => new URL(el.getAttribute('href') || el.getAttribute('action') || el.getAttribute('src'), document.baseURI).href.startsWith(location.origin + '/peakgear/'))"""), path
    assert t.evaluate("document.documentElement.scrollWidth <= innerWidth"), path


def fill(t, **fields):
    for key, value in fields.items():
        t.locator(f'[name="{key}"]').first.fill(value)


def submit(t, selector="form.fields button.btn-green"):
    with t.expect_navigation():
        t.locator(selector).first.click()


def login(t, email, password=pw):
    visit(t, "/login")
    fill(t, email=email, password=password)
    submit(t)


def account(t, admin=False):
    email = secrets.token_hex(6) + "@example.invalid"
    visit(t, "/register")
    fill(t, fullname="Pilot staff" if admin else "Pilot hiker", email=email,
         phone="0123456789", emergency="0123456789", password=pw, confirm=pw)
    submit(t)
    assert t.url.endswith("/login")
    assert sql(f"SELECT role FROM users WHERE email='{email}'") == "hiker"
    if admin:
        sql(f"UPDATE users SET role='admin' WHERE email='{email}'")
    login(t, email)
    return email


def add(t, item):
    visit(t, "/equipment/" + str(item))
    t.click("[data-add]")
    t.wait_for_selector("#cart-popup[open]")
    t.keyboard.press("Escape")


def book(t):
    visit(t, "/cart")
    submit(t, "#group-booking button.btn-green")
    assert "Review your booking" in t.locator("main").inner_text()
    submit(t, 'form[action$="/checkout/confirm"] button')
    assert t.url.endswith("/pay") and "Test checkout" in t.content(), (t.url,t.locator("body").inner_text()[:500])
    return t.url.split("/")[-2]


def pay_fixture(page, rental):
    assert "Test checkout" in page.content()
    state = Path("writable/cache/payment-fixture")
    state.write_text("paid")
    try:
        page.click("form[data-payment] button")
        page.wait_for_url("**/payments/*")
        assert sql(f"SELECT status FROM payments WHERE rental_id={rental}") == "paid"
    finally:
        state.unlink(missing_ok=True)


with sync_playwright() as p:
    args = []
    if os.getenv("PGR_HTTP_PORT"):
        args = [f"--host-resolver-rules=MAP localhost:80 127.0.0.1:{int(os.environ['PGR_HTTP_PORT'])}"]
    browser = p.chromium.launch(executable_path=os.getenv("CHROMIUM"), args=args)
    hiker, staff = page(), page()
    visit(hiker, "/")
    visit(hiker, "/equipment")
    assert "0 items found" in hiker.content()
    visit(hiker, "/register")
    fill(hiker, fullname="Pilot guest", email="guest@example.invalid", phone="0123456789",
         emergency="0123456789", password=pw, confirm=pw+"1")
    hiker.click("form.fields button.btn-green")
    assert "match" in hiker.locator("#confirm-error").inner_text()
    assert sql("SELECT COUNT(*) FROM users") == "0"
    visit(hiker, "/dashboard")
    assert hiker.url == base + "/login"
    staff_email = account(staff, admin=True)
    visit(staff, "/management?months=6")
    assert "No matching records" in staff.content()
    assert staff.evaluate("Chart.getChart('monthly').data.labels.length") == 6
    for area in ("calendar", "reports", "customers", "condition", "utilisation", "equipment"):
        visit(staff, "/management/" + area)
    print("PASS empty installation, guest redirect and staff dashboards")

    visit(staff, "/management/password")
    fill(staff, current=pw, password=pw + "1", confirm=pw + "1")
    submit(staff)
    assert "Password changed" in staff.content()
    staff.click('[aria-label="Account menu"]')
    submit(staff, '[action$="/logout"] button')
    login(staff, staff_email, pw + "1")
    assert staff.url.endswith("/management")
    print("PASS management password rotation and sign-in")

    for name, price in (("Pilot tent", "12.35"), ("Pilot pack", "3.05")):
        visit(staff, "/management/equipment/new")
        fill(staff, name=name, description="Pilot equipment", daily_rate=price, total_stock="4")
        staff.locator("[name=photo]").set_input_files("public/assets/images/dusk.webp")
        submit(staff, "button.btn-green")
        assert "Equipment saved" in staff.content()
    assert sql("SELECT COUNT(DISTINCT item_code) FROM equipment_items") == "2"
    visit(staff, "/management/equipment/1")
    fill(staff, quantity="1", reason="Pilot reserve")
    staff.select_option("[name=type]", "company_hold")
    submit(staff, 'form[action$="/adjust"] button')
    assert sql("SELECT company_hold_stock FROM equipment_items WHERE id=1") == "1"
    print("PASS equipment creation and audited hold")

    email = account(hiker)
    visit(hiker, "/profile")
    fill(hiker, fullname="   ")
    hiker.click("form.account-fields button[type=submit]")
    assert sql(f"SELECT name FROM users WHERE email='{email}'") == "Pilot hiker"
    add(hiker, 1)
    add(hiker, 2)
    visit(hiker, "/cart")
    hiker.locator("article input[type=number]").first.fill("2")
    hiker.locator("article input[type=number]").first.blur()
    hiker.wait_for_selector("#group-booking button.btn-green:enabled")
    assert "27.75" in hiker.locator("#booking-estimate").inner_text()
    hiker.route("**/cart/availability?*", lambda route: route.abort())
    visit(hiker, "/cart")
    hiker.wait_for_selector("[data-retry]:visible")
    assert hiker.locator("#group-booking button.btn-green").is_disabled()
    hiker.unroute("**/cart/availability?*")
    hiker.click("[data-retry]")
    hiker.wait_for_selector("#group-booking button.btn-green:enabled")
    rental = book(hiker)
    assert sql("SELECT total_amount FROM rentals WHERE id=" + rental) == "27.75"
    assert sql("SELECT COUNT(*) FROM rental_items WHERE rental_id=" + rental) == "2"
    hiker.reload()
    assert sql("SELECT COUNT(*) FROM rentals") == "1"
    pay_fixture(hiker, rental)
    print("PASS two-item cart, update, network recovery, billing and payment")

    path = "/management/rentals/" + rental
    visit(staff, path)
    for checkbox in staff.locator('#verification [type=checkbox]').all():
        checkbox.check()
    submit(staff, 'form[action$="/collect"] button')
    assert "Return inspection" in staff.content()
    staff.locator('[name="items[1][damaged_qty]"]').fill("1")
    staff.locator('[name="items[1][notes]"]').fill("Synthetic inspection")
    for checkbox in staff.locator('#verification [type=checkbox]').all():
        checkbox.check()
    submit(staff, 'form[action$="/return"] button')
    assert "Inspected by Pilot staff" in staff.content()
    assert sql("SELECT damaged_stock FROM equipment_items WHERE id=1") == "1"
    hiker.close()
    hiker = page()
    login(hiker, email)
    visit(hiker, "/bookings/" + rental)
    assert "Synthetic inspection" in hiker.content() and "1 damaged" in hiker.content()
    visit(hiker, "/equipment/1")
    assert "2 available" in hiker.locator("[data-stock]").inner_text()
    print("PASS collection, full inspection, damage, relogin and availability")

    add(hiker, 1)
    cancel = book(hiker)
    visit(hiker, "/bookings/" + cancel)
    submit(hiker, 'form[action$="/cancel"] button')
    visit(staff, "/management/rentals/" + cancel)
    assert "Cancelled" in staff.locator("main").inner_text()
    visit(hiker, "/equipment/1")
    assert "2 available" in hiker.locator("[data-stock]").inner_text()
    print("PASS customer cancellation and staff visibility")

    add(hiker, 2)
    missed = book(hiker)
    sql("UPDATE rentals SET pickup_date='2020-01-01',return_due_date='2020-01-01' WHERE id=" + missed)
    visit(staff, "/management")
    staff.click('main a[href$="status=missed"]')
    staff.click(f'.collection-table a[href*="/rentals/{missed}?"][href$="#cancellation"]')
    if staff.locator("#cancellation").get_attribute("open") is None:
        staff.click("#cancellation summary")
    fill(staff, reason="   ")
    staff.click('#cancellation button')
    assert staff.locator("[name=reason]").get_attribute("aria-invalid")=="true"
    assert sql("SELECT status FROM rentals WHERE id=" + missed) == "confirmed"
    assert staff.locator("details").get_attribute("open") is not None
    fill(staff, reason="Closed after follow-up")
    submit(staff, '#cancellation button')
    assert "Closed after follow-up" in staff.locator("main").inner_text()
    visit(hiker, "/bookings/" + missed)
    assert "Cancelled" in hiker.content() and "Closed after follow-up" not in hiker.content()
    print("PASS missed queue, staff cancellation and private audit note")

    values = ",".join(f"('QA{i:03d}','Pilot gear {i:03d}','Camping Tents',1.00,2)" for i in range(60))
    sql("INSERT INTO equipment_items(item_code,name,category,daily_rate,total_stock) VALUES " + values)
    visit(hiker, "/equipment?page=2")
    assert "Page 2 of 6" in hiker.content()
    visit(staff, "/management/reports?type=inventory&q=Pilot%20gear")
    assert "60 records" in staff.content() and "120 units" in staff.content()
    with staff.expect_download() as result:
        staff.click('a[href*="/reports/pdf"]')
    pdf = result.value.path()
    output = subprocess.check_output(["pdftotext", "-layout", pdf, "-"], text=True)
    assert output.count("\f") > 1 and "120 units" in output
    assert all(output.count(f"QA{i:03d}") == 1 for i in range(60))
    print("PASS inventory pagination and filtered PDF", output.count("\f"), "pages")
    visit(staff, "/management/rentals?status=returned&q=Pilot")
    assert staff.locator("main tbody tr").count() == 1
    visit(staff, "/management/rentals?status=cancelled")
    assert staff.locator("main tbody tr").count() == 2
    visit(staff, "/management/reports?type=rentals&period=custom&from=2020-01-01&until=2020-01-02")
    assert "RM 3.05" in staff.content()
    visit(staff, "/management/condition?damaged=1")
    assert staff.locator("main tbody tr").count() == 1
    visit(staff, "/management/calendar?item=1")
    assert staff.locator(".av-table tr").filter(has_text="Pilot tent").locator(".av-cell").first.inner_text().strip() == "2"
    visit(hiker, "/equipment?q=Pilot&sort=low")
    assert "Pilot gear" in hiker.locator(".product").first.inner_text()
    hiker.click(".mobile-filter")
    hiker.click("#filters .catalogue-reset a")
    assert "62 items found" in hiker.content()
    print("PASS rental and condition filters, calendar, date total and catalogue reset")
    assert not problems, problems
    browser.close()
