# PeakGear v2 progress

Source bf642ac1fa0f462f0ebeb74281fea2771e05f63f on release/infinityfree. Worktree feature/peakgear-v2 created at that exact revision. No merge. Reuse compatible PeakGear components from a869f61 by adapting individual files. The release routes, data, dashboard and two-step cart are authoritative.

| Source route → view | Initial status | Audit |
| --- | --- | --- |
| / → home | Working | Rendered in Chromium. Only two primary links. |
| /equipment and /equipment/{id} → catalogue, item | Partial | Today only, no pagination, no price filters. |
| login, register → auth views | Partial | CSRF and inline registration, no throttling. |
| cart, checkout, checkout/confirm → cart, checkout | Partial | Confirmation re-reads client dates without binding reviewed rates. |
| bookings → bookings, detail, receipt, payment_demo, PDF | Unverified | Ownership check present. No separate online payment. |
| management → dashboard, equipment, edit_equipment, rentals, reports | Partial | Operational metrics but no queue links. Unbounded exports. |
| Guides, Hiker dashboard/profile/password, calendar, customers, condition, utilisation | Missing | Absent on release despite specification examples. |

Five InnoDB tables with foreign keys, generated rental_days, no SQL views or triggers. Separate catalogue.sql. Preserve inclusive reservations and minimum one charged day. No DDL changes. Baseline installed with locked Composer packages and clean MySQL imports. Browser baseline in docs. Next steps are reviewed checkout, storefront and account UI, staff tools, final multi-server QA.

3d09586 bound checkout to a single-use review, validated locked prices, added session rechecks and input guards. PASS on isolated MySQL 8.4 for tests/rentals.php, PHP lint, route listing. Storefront milestone adds guides, photo tiles, product dates, Hiker account, accessible forms and operational routes while retaining grouped checkout, AJAX additions, receipt, payment demo and PDF. Chromium passed registration, ownership, lifecycle, PDF signatures and five widths. Replay test exposed a GET redirect to the POST-only checkout after CSRF expiry. Added a safe cart recovery route. Next verify replay, staff filters and both server layouts.

3988138 introduced the storefront and Hiker flows. PASS for simultaneous last-unit checkout, duplicate confirm recovery, changed rate, missing CSRF and the Apache subdirectory mobile booking through return. Staff changes add linked queues, chart alternatives, customer summary, condition search, report pagination and capped exports. Service checks now cover inactive items, repeated transitions, exact capacity and missing or mismatched inspection lines. Next run final browser gate and packaging.

70c0de4 completed the management queues, filters, bounded PDFs and test coverage. Both archive builders passed. Local Apache subdirectory and hosted-layout checks passed at 390 px including registration, booking, slip, collection, return and blocked private paths. No live deployment.

882894d resolved automated contrast findings and corrected selected navigation for filtered queues. An intermediate missing sidebar variable caused a 500 during retesting and was fixed before commit. The final axe-core sample passed on 24 page states. The full Chromium rerun passed including 145 overflow checks, simultaneous submissions, ownership, stale rate and rejected uploads.

Final local verification commands and evidence are in [TESTING.md](TESTING.md). PASS for Composer install, validation, platform checks and audit, PHP lint, Node syntax, php spark routes, PGR_ISOLATED=yes php tests/rentals.php and the multi-worker tests/browser.py run. PASS for git diff --exit-code bf642ac -- database composer.json composer.lock. The final documentation milestone includes local setup, troubleshooting and browser captures. Use git log bf642ac..HEAD for exact milestone hashes.

Remaining checks include native Laragon, physical devices, full accessibility and deployment-specific verification. Owner input is needed for contact.email, legal text, collection arrangements, fees, accurate individual product photos and rights for unused legacy JPGs. Continue to use the seeded illustrations and approved uploads until exact photographs are available. No new payment, recovery, notification or maintenance data infrastructure. The release billing formula and reservation boundaries remain unchanged.
