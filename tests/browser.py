from playwright.sync_api import sync_playwright
import secrets, subprocess, os
from pathlib import Path
from urllib.parse import urlsplit

# This script creates local fixtures, including a temporary administrator.
if os.getenv("PGR_ISOLATED") != "yes":
    raise SystemExit("Run only on an isolated pgr_v3_test installation.")
if not __debug__:
    raise SystemExit("Assertions must be enabled.")
errors = []

base = os.getenv("PGR_BASE", "http://127.0.0.1:8088").rstrip("/")
origin = urlsplit(base)
if origin.scheme != "http" or origin.hostname not in ("localhost", "127.0.0.1") or origin.path not in ("", "/peakgear"):
    raise SystemExit("Expected local test URL")


def sql(q):
    return subprocess.check_output(
        [
            "mysql",
            "--host=127.0.0.1",
            "--port=" + os.getenv("PGR_PORT", "3306"),
            "--user=" + os.environ["PGR_DB_USER"],
            "-N",
            "pgr_v3_test",
            "-e",
            q,
        ],
        text=True,
    ).strip()


config = Path(".env").read_text().splitlines()
if not {
    "database.default.database = pgr_v3_test",
    "database.default.hostname = 127.0.0.1",
    "database.default.port = " + os.getenv("PGR_PORT", "3306"),
    f"app.baseURL = '{base}/'",
}.issubset(config):
    raise SystemExit("Verify that the isolated database, port and base URL match .env")


if sql("SELECT database(), @@port") != "pgr_v3_test\t" + os.getenv("PGR_PORT", "3306"):
    raise SystemExit("Test database mismatch")


def go(path):
    r = t.goto(base + path)
    assert r.status == 200, (path, r.status)


def submit(selector="form.fields button.btn-green"):
    if selector == "[data-add]":
        t.locator(selector).click()
        t.wait_for_selector("#cart-popup[open]")
        selector = "#cart-popup a"
    if selector == "[data-days] button":
        submit("#group-booking button")
        selector = 'form[action$="/checkout/confirm"] button'
    with t.expect_navigation():
        t.locator(selector).first.click()


def fill(**fields):
    for k, v in fields.items():
        t.locator(f'[name="{k}"]').first.fill(str(v))


def login(email):
    go("/login")
    fill(email=email, password=pw)
    submit()


def register():
    email = secrets.token_hex(5) + "@example.invalid"
    go("/register")
    fill(
        fullname="QA Hiker",
        email=email,
        password=pw,
        confirm=pw,
        phone="0123456789",
        emergency="0123456789",
    )
    submit()
    assert t.url.endswith("login"), t.locator("body").inner_text()[:300]
    return email


def create():
    global t
    t = b.new_page()
    t.set_default_timeout(8500)
    t.on("pageerror", lambda e: errors.append(str(e)))
    t.on("dialog", lambda d: d.accept())
    t.on(
        "response",
        lambda r: errors.append((r.status, r.url)) if r.status >= 400 else None,
    )


def page():
    print(t.url)


pw = secrets.token_hex(10)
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
    b = p.chromium.launch(executable_path=os.getenv("CHROMIUM"))
    create()
    email = register()
    login(email)
    page()
    for expired in ("/checkout", "/checkout/confirm"):
        go(expired)
        assert t.url == base + "/cart" and "expired" in t.content()
    go("/equipment/1")
    fill(quantity=2)
    submit("button.btn-outline-green")
    assert t.url.endswith("/equipment/1?quantity=2")
    submit("[data-add]")
    page()
    submit("[data-days] button")
    page()
    ref = t.url.split("/")[-2]
    path = "/bookings/" + ref
    pay_fixture(t, ref)

    def pdf(url):
        r = t.request.get(base + url)
        assert r.body().startswith(b"%PDF"), (r.status, url)

    pdf(path + "/pdf")
    assert t.request.get(base + "/management").status == 403
    assert "payment-demo" not in t.content()
    assert t.request.get(base + path + "/payment-demo").status == 404
    go(path + "/confirmed")
    go(path + "/receipt")
    go("/bookings")
    go("/profile")
    fill(fullname="QA Updated")
    submit()
    assert "Profile updated" in t.content()
    owner = t
    create()
    other = register()
    login(other)
    for u in [
        path,
        path + "/pdf",
        path + "/confirmed",
        path + "/receipt",
        path + "/payment-demo",
    ]:
        assert t.request.get(base + u).status == 404
    go("/bookings")
    token = t.locator("input[name=csrf_test_name]").first.input_value()
    denied = t.request.post(
        base + path + "/cancel", form={"csrf_test_name": token}, max_redirects=0
    )
    assert (
        denied.status == 404
        and sql("select status from rentals where id=" + ref) == "confirmed"
    )
    assert t.request.get(base + "/management/reports/pdf").status == 403
    go("/equipment/2")
    submit("[data-add]")
    submit("[data-days] button")
    cancel = t.url.split("/")[-2]
    go("/bookings/" + cancel)
    submit("[data-confirm] button")
    assert sql("select status from rentals where id=" + cancel) == "cancelled"
    print("Ownership and cancellation passed")
    go("/password")
    fill(current=pw, password=pw + "2", confirm=pw + "2")
    submit()
    assert "Password changed" in t.content()
    t.click('[aria-label="Account menu"]')
    submit('[action$="/logout"] button')
    assert t.url == base + "/"
    admin = register()
    sql("update users set role='admin' where email='" + admin + "'")
    login(admin)
    page()
    go("/management/rentals/" + ref)
    pdf("/management/rentals/" + ref + "/pdf")
    for check in t.locator('#verification [type=checkbox]').all():
        check.check()
    submit("#verification button")
    t.locator("#verification input[type=number]").first.fill("1")
    for check in t.locator('#verification [type=checkbox]').all():
        check.check()
    submit("#verification button")
    assert sql("select status from rentals where id=" + ref) == "returned"
    print("Inspection passed")
    for typ in ["rentals", "inventory", "adjustments"]:
        go("/management/reports?type=" + typ)
        pdf("/management/reports/pdf?type=" + typ)
    print("PDFs passed")
    for url in [
        "calendar",
        "customers",
        "condition",
        "utilisation",
        "rentals?overdue=1",
        "rentals?customer=1",
        "reports?type=adjustments&action=damaged",
        "equipment",
        "equipment/new",
        "equipment/1",
    ]:
        go("/management/" + url)
        nav = t.locator("nav a[aria-current=page]")
        assert nav.count() == 1
        if url == "rentals?overdue=1":
            assert nav.get_attribute("aria-label") == "Booking Records"
        if url.startswith("reports?type=adjustments"):
            assert nav.get_attribute("aria-label") == "Reports"
    pdf("/management/utilisation/pdf")
    go("/management/reports?type=rentals&q=missing-ref-xyz")
    assert "0 records" in t.locator("main").inner_text()
    go("/management/reports?type=rentals")
    expected = sql("select coalesce(sum(amount),0) from payments where environment='live' and status='paid'")
    assert f"RM {float(expected):,.2f}" in t.locator("main").inner_text()
    assert "Choose valid start and end dates" in t.request.get(base + "/management/reports?from=2028-02-30").text()
    assert t.request.get(base + "/equipment?q%5B%5D=1").status == 400
    go("/equipment?min=99999999")
    assert "No equipment found" in t.content()
    print("Operations passed")
    adminpage = t
    create()
    guest = t
    for path_part in ("/", "/equipment", "/equipment/1", "/login", "/register", "/gear-guide",
                      "/about", "/how-it-works", "/contact", "/faq", "/privacy", "/terms", "/rental-policy"):
        assert t.request.head(base + path_part).status == 200
    print("Public HEAD routes passed")
    for who, urls in [
        (
            guest,
            [
                "/",
                "/equipment",
                "/equipment/1",
                "/how-it-works",
                "/about",
                "/gear-guide",
                "/faq",
                "/terms",
                "/privacy",
                "/rental-policy",
                "/contact",
                "/login",
                "/register",
            ],
        ),
        (owner, ["/dashboard", "/profile", "/password", "/bookings", path, path + "/receipt", path + "/confirmed", "/cart"]),
        (
            adminpage,
            [
                "/management",
                "/management/password",
                "/management/equipment/new",
                "/management/rentals",
                "/management/calendar",
                "/management/equipment",
                "/management/equipment/1",
                "/management/customers",
                "/management/condition",
                "/management/utilisation",
                "/management/reports",
                "/management/rentals/" + ref,
            ],
        ),
    ]:
        t = who
        t.on(
            "console",
            lambda msg: errors.append(msg.text[:100]) if msg.type == "error" else None,
        )
        if t == owner:
            go("/equipment/2")
            submit("[data-add]")
        for u in urls:
            go(u)
            t.evaluate("document.fonts.ready")
            if u == "/cart":
                t.wait_for_selector("#group-booking button.btn-green:enabled")
            assert t.evaluate("""async () => {
              const images = Array.from(document.images);
              images.forEach(i=>i.loading='eager');
              await Promise.all(images.map(i=>i.decode()));
              return images.every(i=>i.naturalWidth>0)
            }"""), u
            for width in (360, 390, 768, 1024, 1440):
                t.set_viewport_size({"width": width, "height": 900})
                overflow = t.evaluate(
                    "document.documentElement.scrollWidth - innerWidth"
                )
                assert not overflow, (u, width, overflow)
                if (
                    os.getenv("CAPTURE")
                    and width in [360, 1440]
                    and u in ["/", "/dashboard", "/management", "/equipment", "/cart"]
                ):
                    t.screenshot(
                        path=os.getenv("CAPTURE")
                        + "/"
                        + (u[1:] or "home")
                        + str(width)
                        + ".png"
                    )
    print("Viewport checks completed")
    t = guest
    t.set_viewport_size({"width": 360, "height": 740})
    go("/")
    t.focus("button.menu")
    t.keyboard.press("Enter")
    t.wait_for_selector("#public-nav a:visible")
    t.locator("#public-nav a").nth(1).click()
    assert t.url.endswith("equipment")
    t.click(".mobile-filter")
    assert t.locator("#filters").is_visible()
    print("Mobile nav passed")
    import concurrent.futures as cf, urllib.request as http, urllib.parse as parse, threading

    def payload():
        return (
            t.evaluate(
                "Object.fromEntries(new FormData(document.querySelector('form[action$=confirm]')))"
            ),
            "; ".join(c["name"] + "=" + c["value"] for c in t.context.cookies()),
        )

    def race(carts):
        barrier = threading.Barrier(2)

        def post(pair):
            fields, cookies = pair
            req = http.Request(
                base + "/checkout/confirm",
                parse.urlencode(fields).encode(),
                {"Cookie": cookies, "Referer": base + "/cart"},
            )
            barrier.wait()
            with http.urlopen(req, timeout=8) as r:
                return r.url

        with cf.ThreadPoolExecutor(2) as pool:
            print(list(pool.map(post, carts)))

    def item():
        key = secrets.token_hex(5)
        return sql(
            f"insert into equipment_items(item_code,name,category,daily_rate,total_stock) values ('{key}','QA gear','Camping Tents',5.11,1); select last_insert_id()"
        )

    def booked(i):
        return sql("select count(*) from rental_items where equipment_id=" + i)

    def buy(i):
        go("/equipment/" + i)
        submit("[data-add]")
        submit("#group-booking button")
        return payload()

    i = item()
    buyers = []
    for k in range(2):
        create()
        login(register())
        buyers.append(buy(i))
    race(buyers)
    assert booked(i) == "1"
    print("Last unit race passed")
    create()
    login(register())
    i = item()
    sql("update equipment_items set total_stock=10 where id=" + i)
    payload1 = buy(i)
    race([payload1, payload1])
    assert booked(i) == "1"
    print("Duplicate race passed")
    i = item()
    buy(i)
    sql("update equipment_items set daily_rate=9.01 where id=" + i)
    submit("form[action$=confirm] button")
    assert booked(i) == "0" and "Rate changed" in t.content()
    print("Stale rate passed")
    submit("#group-booking button")
    resp = t.request.post(
        base + "/checkout/confirm",
        form={"token": payload()[0]["token"]},
        max_redirects=0,
    )
    assert resp.status in (302, 303, 403) and booked(i) == "0"
    print("CSRF rejection passed")
    go("/cart")
    submit("button.btn-outline-danger")
    assert "empty" in t.content()
    print("Cart removal passed")
    go(
        "/equipment?category=Camping%20Tents&min=10&max=50&sort=high&pickup=2099-01-01&due=2099-01-04"
    )
    assert "3 billable" in t.content() and t.locator(".product").count() == 2
    t.locator(".product").first.click()
    assert "135.00" in t.locator("output").inner_text()
    print("Filter, dates and estimate passed")
    create()
    admin = register()
    sql("update users set role='admin' where email='" + admin + "'")
    login(admin)
    go("/management/equipment/new")

    def post_form(path, fields):
        token = t.locator("input[name=csrf_test_name]").first.input_value()
        return t.request.post(
            base + path, form={"csrf_test_name": token, **fields}, max_redirects=0
        )

    bad = secrets.token_hex(5)
    post_form(
        "/management/equipment",
        dict(name=bad, category="Camping Tents", daily_rate="-1.01", total_stock="-5"),
    )
    assert not sql("select id from equipment_items where name='" + bad + "'")
    go("/management/equipment/" + i)
    post_form(
        "/management/equipment/" + i + "/adjust",
        dict(type="stock_in", quantity="1", reason="Audit test"),
    )
    go("/management/equipment/" + i)
    post_form("/management/equipment/" + i + "/delete", {})
    assert sql("select is_active from equipment_items where id=" + i) == "0"
    assert t.request.get(base + "/equipment/" + i).status == 404
    assert sql("select count(*) from stock_adjustments where equipment_id=" + i) == "1"
    go("/management/equipment/new")
    code = secrets.token_hex(5)
    fill(name=code, description="QA gear", daily_rate="1.49", total_stock="7")
    t.locator("[name=photo]").set_input_files("public/assets/images/dusk-mobile.webp")
    submit("button.btn-green")
    assert "Equipment saved" in t.content(), t.locator("body").inner_text()[:300]
    i = sql("select id from equipment_items where name='" + code + "'")
    original = Path("public") / sql("select image from equipment_items where id=" + i)
    assert original.is_file()
    go("/management/equipment/" + i)
    t.locator("[name=photo]").set_input_files("public/assets/images/dusk.webp")
    fill(name=code + "edit")
    submit("button.btn-green")
    assert sql("select name from equipment_items where id=" + i) == code + "edit"
    replacement = Path("public") / sql("select image from equipment_items where id=" + i)
    assert replacement.is_file() and not original.exists()
    go("/management/equipment/" + i)
    submit("form[action$=delete] button")
    assert not sql("select id from equipment_items where id=" + i)
    assert not replacement.exists()
    print("CRUD with WebP passed")
    go("/management/equipment/new")
    uploads = set(Path("public/uploads/equipment").iterdir())
    fill(name=code, daily_rate="2.49", total_stock="1")
    t.locator("[name=photo]").set_input_files("README.md")
    t.click("button.btn-green")
    assert t.locator("[name=photo]").get_attribute("aria-invalid") == "true"
    assert not sql("select id from equipment_items where name='" + code + "'")
    go("/management/equipment/new")
    fill(name=code, daily_rate="2.49", total_stock="1")
    t.locator("[name=photo]").set_input_files({
        "name": "mistake.png", "mimeType": "image/webp",
        "buffer": Path("public/assets/images/dusk.webp").read_bytes(),
    })
    submit("button.btn-green")
    assert "matching file extension" in t.content()
    assert not sql("select id from equipment_items where name='" + code + "'")
    assert uploads == set(Path("public/uploads/equipment").iterdir())
    print("Invalid upload rejected")
    create()
    go("/register")
    registration = dict(
        fullname="QA Hiker",
        email=email,
        phone="0123456789",
        emergency="0123456789",
        password=pw,
        confirm=pw,
    )
    response = post_form("/register", registration)
    assert "already registered" in response.text()
    go("/register")
    response = post_form("/register", {**registration, "email": "bad", "password": "x"})
    assert 'aria-invalid="true"' in response.text() and pw not in response.text()
    for key, value in (("fullname", "   "), ("fullname", "x"*101), ("phone", "123"),
                       ("emergency", ""), ("confirm", pw+"x")):
        go("/register")
        response = post_form("/register", {**registration, key: value})
        assert 'aria-invalid="true"' in response.text() and pw not in response.text()
    go("/register")
    assert post_form("/register", {**registration, "role": "admin"}).status == 400
    for invalid in ("/equipment?min=1.999", "/equipment?sort=none", "/equipment/0",
                    "/equipment?page=0", "/equipment?quantity=1000000000"):
        assert t.request.get(base + invalid).status == 400
    print("Registration and filter validation passed")
    for k in range(12):
        go("/login")
        fill(email=admin, password="invalid")
        submit()
        if "Too many sign-in" in t.content():
            break
    else:
        raise AssertionError("Throttle")
    print("Throttle passed")
    assert not errors, errors
