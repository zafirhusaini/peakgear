"""Booking-level handover regression on a disposable seeded pgr_v3_test only."""
import os
import json
import time
import hmac
import secrets
import subprocess
from pathlib import Path
from urllib.parse import urlsplit

from playwright.sync_api import sync_playwright, expect

base = os.getenv("PGR_BASE", "http://localhost/peakgear").rstrip("/")
port = int(os.getenv("PGR_PORT", "3306"))
config = Path(".env").read_text().splitlines()
if not __debug__ or os.getenv("PGR_ISOLATED") != "yes":
    raise SystemExit("Requires a disposable local installation with assertions enabled.")
assert urlsplit(base).hostname in ("localhost", "127.0.0.1")
assert f"app.baseURL = '{base}/'" in config
assert "database.default.database = pgr_v3_test" in config
assert "database.default.hostname = 127.0.0.1" in config
assert f"database.default.port = {port}" in config


def sql(query):
    return subprocess.check_output([
        "mysql", "--no-defaults", "-h127.0.0.1", f"-P{port}", "-u" + os.environ["PGR_DB_USER"],
        "-N", "-B", "pgr_v3_test", "-e", query
    ], text=True).strip()


def visit(page, path):
    response = page.goto(base + path)
    assert response.status == 200 and "/login" not in page.url, (page.url, response.status)
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), path


def account(name, admin=False):
    page = browser.new_page(viewport={"width": 1366 if admin else 390, "height": 860})
    page.on("dialog", lambda dialog: dialog.accept())
    page.on("pageerror", lambda error: problems.append(str(error)))
    page.set_default_timeout(6000)
    email = secrets.token_hex(8) + "@example.invalid"
    password = "Pilot!7" + secrets.token_hex(9)
    visit(page, "/register")
    for field, value in dict(fullname=name, email=email, phone="123456789", emergency="123456788",
                             password=password, confirm=password).items():
        page.fill(f"[name={field}]", value)
    page.click(".account-submit")
    page.wait_for_url("**/login")
    if admin:
        sql(f"UPDATE users SET role='admin' WHERE email='{email}'")
    page.fill("[name=email]", email)
    page.fill("[name=password]", password)
    page.click(".account-submit")
    page.wait_for_url(base + ("/management" if admin else "/"))
    return page


def book():
    for item in items:
        visit(hiker, "/equipment/" + item)
        hiker.click("[data-add]")
        hiker.wait_for_selector("#cart-popup[open]")
        hiker.keyboard.press("Escape")
    visit(hiker, "/cart")
    hiker.click("#group-booking .btn-green")
    hiker.click("#review-confirm button")
    hiker.wait_for_url("**/pay")
    rental = hiker.url.split("/")[-2]
    assert rental.isdigit()
    return rental


fixture = Path("writable/cache/payment-fixture")


def post(page, path, **fields):
    token = page.locator('input[name="csrf_test_name"]').first.input_value()
    return page.request.post(base + path, form={"csrf_test_name": token, **fields}, max_redirects=0)


def webhook(pid, stale=False):
    ref, sid = sql(f"SELECT transaction_reference,session_id FROM payments WHERE id={pid}").split("\t")
    body = json.dumps({"type": "checkout.session.completed", "livemode": False,
                       "data": {"object": {"id": sid, "client_reference_id": ref}}})
    stamp = str(int(time.time()) - (600 if stale else 0))
    mac = hmac.digest(("whsec_"+"y"*32).encode(), (stamp+"."+body).encode(), "sha256").hex()
    return guest.request.post(base + "/stripe/webhook", data=body,
        headers={"Content-Type": "application/json", "Stripe-Signature": f"t={stamp},v1={mac}"}).status


def begin(rental, method="card"):
    fixture.write_text("open")
    path = "/bookings/"+rental+"/pay"
    visit(hiker, path)
    assert "Test checkout" in hiker.content()
    assert hiker.locator("[name=method]").count() == 3
    response = post(hiker, path, method=method)
    assert response.headers.get("location","").startswith("https://checkout.stripe.com/"), response.headers.get("location")
    return sql(f"SELECT id FROM payments WHERE rental_id={rental} AND status='pending'")


def verify_all():
    checks = staff.locator("#verification input[type=checkbox]")
    assert checks.count() == len(items)
    for check in checks.all():
        check.check()


def repeat_operation(rental, kind):
    token = staff.locator('input[name="csrf_test_name"]').first.input_value()
    data = {"csrf_test_name": token, **{f"verified[{item}]": "1" for item in items}}
    if kind == "return":
        data.update({f"items[{item}][damaged_qty]": "1" for item in items})
    result = staff.request.post(base + f"/management/rentals/{rental}/{kind}", form=data)
    assert result.status == 200
    assert "Rental is ineligible" in result.text(), result.status


def state(rental):
    return sql(f"SELECT status FROM rentals WHERE id={rental}")


def action(rental, phase, label):
    code = sql(f"SELECT rental_code FROM rentals WHERE id={rental}")
    visit(staff, f"/management/collections?q={code}&status={phase}")
    if phase in ("returned", "cancelled"):
        staff.locator(f'main a[href$="/rentals/{rental}"]').click()
        assert "/rentals/" + rental in staff.url
        return
    expect(staff.locator(".collection-table tbody tr")).to_have_count(1)
    staff.get_by_role("link", name=label + " for " + code).click()
    assert "/rentals/" + rental in staff.url


assert sql("SELECT DATABASE(),@@port") == f"pgr_v3_test\t{port}"
items = sql("SELECT id FROM equipment_items WHERE is_active=1 AND total_stock>5 ORDER BY id LIMIT 2").splitlines()
assert len(items) == 2
problems = []
with sync_playwright() as playwright:
    browser = playwright.chromium.launch(executable_path=os.getenv("CHROMIUM"))
    staff = account("Pilot Inspector", True)
    hiker = account("Pilot Walker")
    guest = browser.new_page()
    guest.goto(base + "/management/collections")
    assert guest.url.endswith("/login")
    assert hiker.goto(base + "/management/collections").status == 403
    rental = book()
    path = "/bookings/" + rental
    manage = "/management/rentals/" + rental
    visit(hiker, path)
    assert not hiker.locator("#verification").count()
    for operation in ("collect", "return"):
        token = hiker.locator('input[name="csrf_test_name"]').first.input_value()
        response = hiker.request.post(base + manage + "/" + operation, form={"csrf_test_name": token})
        assert response.status == 403
        visit(hiker, path)
    assert state(rental) == "confirmed"
    print("PASS guest and hiker restrictions")

    visit(staff, manage)
    assert not staff.locator("#verification").count()
    repeat = post(staff, manage+"/collect", **{f"verified[{item}]": "1" for item in items})
    assert state(rental) == "confirmed" and repeat.status in (302,303)
    visit(hiker, path+"/pay")
    assert post(hiker, path+"/pay", method="card", amount="0.01").status == 400
    assert not sql(f"SELECT id FROM payments WHERE rental_id={rental}")
    attempt = begin(rental)
    visit(hiker, "/payments/"+attempt)
    assert hiker.request.get(base+"/payments/"+attempt+"/receipt").status == 404
    assert post(hiker, path+"/pay", method="card").headers["location"].startswith("https://checkout.stripe.com/")
    assert sql(f"SELECT COUNT(*) FROM payments WHERE rental_id={rental}") == "1"
    visit(hiker, "/payments/"+attempt)
    with hiker.expect_navigation():
        hiker.click("form[action$='/close'] button")
    assert "Retry payment" in hiker.content(), (hiker.url, hiker.locator("body").inner_text()[:700])
    assert sql(f"SELECT status FROM payments WHERE id={attempt}") == "failed"
    pid = begin(rental,"fpx")
    fixture.write_text("mismatch")
    assert webhook(pid,True) == 400
    assert guest.request.post(base+"/stripe/webhook",data="{}").status == 400
    assert webhook(pid) == 503
    assert sql(f"SELECT status FROM payments WHERE id={pid}") == "pending"
    fixture.write_text("paid")
    assert webhook(pid) == 204 and webhook(pid) == 204
    assert sql(f"SELECT status FROM payments WHERE id={pid}") == "paid"
    visit(hiker, "/payments/"+pid)
    assert "Booking confirmed" in hiker.content()
    assert hiker.request.get(base+"/payments/"+pid+"/receipt").body().startswith(b"%PDF")
    assert post(hiker,"/management/payments/"+pid+"/refund").status == 403
    other = account("Pilot Other")
    for suffix in ("", "/receipt", "/return"):
        assert other.request.get(base+"/payments/"+pid+suffix).status == 404
    assert other.request.get(base+path+"/pay").status == 404
    assert other.request.get(base+"/management/payments").status == 403
    assert "No transactions" in other.request.get(base+"/payments").text()
    visit(staff, "/management/payments/"+pid)
    assert not staff.locator("[action$='/refund']").count()
    assert staff.request.get(base+"/management/payments/pdf?status=paid").body().startswith(b"%PDF")
    assert staff.request.get(base+"/management/payments/"+pid+"/receipt").body().startswith(b"%PDF")
    for page, prefix in ((hiker,""),(staff,"/management")):
        for width in (320,390,768,1366):
            page.set_viewport_size({"width":width,"height":870})
            visit(page,prefix+"/payments?status=paid")
            visit(page,prefix+"/payments/"+pid)
    visit(staff, "/management")
    assert "Net revenue · RM 0.00" in staff.locator("main").inner_text()
    visit(staff, "/management/reports?type=rentals")
    assert "RM 0.00 net revenue" in staff.locator("main").inner_text()
    assert staff.request.get(base+"/management/reports/pdf?type=rentals").body().startswith(b"%PDF")
    danger = "/management/danger-zone"
    assert hiker.goto(base + danger).status == 403
    visit(staff, danger + "?q=" + sql(f"SELECT rental_code FROM rentals WHERE id={rental}"))
    staff.locator(f'input[name="selected[]"][value="{rental}"]').check()
    staff.click("#danger-review")
    expect(staff.locator(".alert-danger")).to_contain_text("payment history")
    staff.click(".danger-reset button")
    expect(staff.locator(".alert-danger")).to_contain_text("payment history")
    assert state(rental) == "confirmed"
    print("PASS financial retention for individual deletion and reset")
    print("PASS unpaid collection blocked, amount validation, checkout retry, signed callbacks, ownership, receipts, exports and test revenue")
    action(rental, "awaiting", "Record pickup")
    staff.locator("#verification input[type=checkbox]").first.check()
    staff.eval_on_selector("#verification", "f => f.submit()")
    staff.wait_for_selector(".alert-danger")
    assert state(rental) == "confirmed"
    verify_all()
    staff.click("#verification button")
    assert state(rental) == "picked_up"
    expect(staff.locator("main")).to_contain_text("Collected by Pilot Inspector")
    stamp = sql(f"SELECT actual_pickup_date FROM rentals WHERE id={rental}")
    repeat_operation(rental, "collect")
    assert state(rental) == "picked_up"
    assert sql(f"SELECT actual_pickup_date FROM rentals WHERE id={rental}") == stamp
    visit(hiker, "/bookings?status=collected")
    hiker.click(".booking-progress summary")
    expect(hiker.locator(".rental-timeline")).to_contain_text("Actual collection")
    assert "Pilot Inspector" not in hiker.content()
    print("PASS incomplete verification rejected and collection recorded")

    sql(f"UPDATE rentals SET pickup_date='2020-01-01',return_due_date='2020-01-02',actual_pickup_date='2020-01-01 10:00:00' WHERE id={rental}")
    visit(hiker, path)
    expect(hiker.locator(".rental-phase[class*=' phase-']")).to_have_text("Overdue")
    action(rental, "overdue", "Record return")
    verify_all()
    damage = staff.locator('[name$="[damaged_qty]"]').first
    damage.fill("2")
    staff.eval_on_selector("#verification", "f => f.submit()")
    staff.wait_for_selector(".alert-danger")
    assert state(rental) == "picked_up"
    verify_all()
    damage.fill("1")
    staff.locator('[name$="[notes]"]').first.fill("Broken clasp")
    staff.click("#verification button")
    assert state(rental) == "returned"
    snapshot = sql(f"SELECT id,damaged_stock FROM equipment_items WHERE id IN ({','.join(items)}) ORDER BY id")
    repeat_operation(rental, "return")
    assert sql(f"SELECT id,damaged_stock FROM equipment_items WHERE id IN ({','.join(items)}) ORDER BY id") == snapshot
    action(rental, "returned", "View inspection")
    assert "Broken clasp" in staff.content() and "Inspected by Pilot Inspector" in staff.content()
    assert not staff.locator("#verification").count()
    visit(hiker, path)
    assert "Pilot Inspector" not in hiker.content()
    expect(hiker.locator(".rental-phase[class*=' phase-']")).to_have_text("Returned")
    print("PASS overdue, damaged return, inspection history and staff privacy")

    cancelled = book()
    payment = begin(cancelled,"grabpay")
    fixture.write_text("paid")
    visit(hiker, "/payments/"+payment+"/return")
    visit(hiker, "/bookings/"+cancelled)
    hiker.click("form[action$='/cancel'] button")
    assert state(cancelled)=="cancelled"
    refundpath="/management/payments/"+payment
    visit(staff, "/management/payments?status=refund_due")
    assert staff.locator(f"main a[href$='/payments/{payment}']").count() > 0
    visit(staff, refundpath)
    post(staff,refundpath+"/refund")
    assert sql(f"SELECT COUNT(*) FROM payment_refunds WHERE payment_id={payment}")=="0"
    visit(staff, refundpath)
    confirmation = staff.locator("[name=refund_reference]")
    reference = confirmation.input_value()
    confirmation.check()
    staff.click("form[action$='/refund'] button")
    assert sql(f"SELECT status FROM payments WHERE id={payment}")=="refunded"
    post(staff,refundpath+"/refund",refund_reference=reference)
    assert sql(f"SELECT COUNT(*) FROM payment_refunds WHERE payment_id={payment}")=="1"
    visit(hiker, "/payments/"+payment)
    assert "Refunded" in hiker.content() and "Pilot Inspector" not in hiker.content()
    abandoned = book()
    active = begin(abandoned)
    visit(hiker, "/bookings/"+abandoned)
    hiker.click("form[action$='/cancel'] button")
    assert state(abandoned)=="cancelled"
    assert sql(f"SELECT status FROM payments WHERE id={active}")=="failed"
    expired = book()
    sql(f"UPDATE rentals SET payment_due_at=DATE_SUB(NOW(),INTERVAL 1 MINUTE) WHERE id={expired}")
    visit(hiker,"/bookings/"+expired)
    assert state(expired)=="cancelled"
    print("PASS cancellation, refund, duplicate refund rejection and expiry")
    missed = book()
    sql(f"UPDATE rentals SET pickup_date='2020-01-01',return_due_date='2020-01-01' WHERE id={missed}")
    visit(hiker, "/bookings?status=missed")
    expect(hiker.locator(".rental-phase[class*=' phase-']")).to_have_text("Missed collection")
    action(missed, "missed", "Cancel booking")
    assert not staff.locator("#verification").count()
    staff.fill("#cancellation textarea", "No pickup")
    staff.click("#cancellation button")
    assert state(missed) == "cancelled"
    action(missed, "cancelled", "View details")
    assert "No pickup" in staff.content()
    visit(hiker, "/bookings/" + missed)
    assert "No pickup" not in hiker.content()
    print("PASS missed collection and cancellation")
    future = book()
    sql(f"UPDATE rentals SET pickup_date=DATE_ADD(CURDATE(),INTERVAL 2 DAY),return_due_date=DATE_ADD(CURDATE(),INTERVAL 3 DAY) WHERE id={future}")
    action(future, "awaiting", "View details")
    assert not staff.locator("#verification").count()
    token = staff.locator('input[name="csrf_test_name"]').first.input_value()
    result = staff.request.post(base + f"/management/rentals/{future}/collect",
                                form={"csrf_test_name": token, **{f"verified[{item}]": "1" for item in items}})
    assert "Outside collection period" in result.text()
    assert state(future) == "confirmed"
    scheduled = sql(f"SELECT pickup_date FROM rentals WHERE id={future}")
    visit(staff, "/management/collections?tab=upcoming&date=" + scheduled + "&q=Pilot+Walker")
    assert staff.locator(".collection-table tbody tr").count() >= 1
    assert staff.locator(".rental-tab.is-active .rental-tab-count").inner_text() == str(
        sql(f"SELECT COUNT(*) FROM rentals r JOIN users u ON u.id=r.user_id WHERE u.name='Pilot Walker' AND r.status='confirmed' AND r.pickup_date='{scheduled}'"))
    for w in (320, 390, 768, 1024, 1366):
        staff.set_viewport_size({"width": w, "height": 860})
        visit(staff, "/management/collections")
    visit(staff, "/management/collections?date=invalid")
    expect(staff.locator(".alert-danger")).to_be_visible()
    print("PASS duplicate transitions, future pickup, filter counts and responsive collection list")
    assert not problems, problems
    fixture.unlink(missing_ok=True)
    browser.close()
