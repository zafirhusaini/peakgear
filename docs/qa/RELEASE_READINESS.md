# PeakGear release checklist

18 December 2026 · feature/peakgear-v2 · [Pilot evidence](PILOT_TEST_REPORT.md)

**NOT READY for release sign-off.** The isolated application supports a staff-led UAT rehearsal. The owner's Windows server, real support channel, collection arrangements and policies remain unverified. No live deployment or customer messages were part of the pilot.

## Installation and update

- [x] Fresh isolated MySQL 8.4 instance, PHP 8.4, Composer lockfile and Apache subdirectory. Start with only `database/peakgear.sql` in a new, empty database. The five InnoDB tables include foreign keys, unique references and a generated duration. Empty catalogue and administration pages work without seeded transactions.
- [x] Optional `database/catalogue.sql` adds 24 products. Treat these as samples until the owner confirms stock, images, descriptions and prices. Skip this import for a clean business launch. Neither the sample catalogue nor test fixtures run automatically.
- [x] No migration for this release. Existing booking rates, stock history and references remain intact. Changing the cookie name signs existing users out. Tell users to finish checkout or save their selections before maintenance.
- [ ] On the target machine run the [README setup](../../README.md). Use PHP 8.3 or later with the required extensions. Match web and CLI versions. Point Apache at `public/` with a dedicated vhost or an alias from `/peakgear/` and matching base URL. Enable rewrite and directory overrides, disable directory listing and keep private directories outside the public root. No storage symlink or JS compilation is required.
- [ ] Give the web process write access only to the required runtime and upload directories. Restrict DB privileges to the app database. Use production mode, a unique session cookie name per installation, HTTPS and secure cookies on a real domain. Verify redirects, host, cookie path, expiry and TLS before accepting real accounts.
- [ ] Create administrators on a trusted console with `php spark peakgear:admin`. The command requires the reserved management email suffix. Confirm the owner controls the chosen identity. Secure the generated password immediately, rotate it in Management → Change password and sign out. Never put credentials in the repository or promote an arbitrary public signup.
- [ ] Repeat the browser checks below on the actual installation, including private path denial, expired forms, lost connections, real phones, keyboard and screen-reader use. Verify the restore procedure with a separate target and compare counts and recent references before switching traffic.

## Owner decisions

1. Supply a monitored `contact.email`, location, collection hours, late and missed collection process, and a customer escalation channel. Review the policy, contact, privacy and terms pages before publication.
2. Approve cancellation authority and retention of staff reasons. A missed pickup is a confirmed rental whose entire collection period ended. Staff close it manually. There are no automatic penalties or refunds. Approve inspection, loss, repair and damage procedures.
3. Confirm whether payments happen outside the system. A slip confirms a booking only. No gateway, payment ledger, automated refund or email notification is connected. Provide a support process for lost passwords.
4. Ask the responsible owner or adviser to review Malaysian personal data obligations, including notice and consent, emergency contacts, purpose, access and correction, retention and disposal, hosting and transfers, breach response, and access to exports and logs. Record approval and the responsible contact. This pilot provides no compliance certification.
5. Test representative inventory size, concurrent demand beyond two buyers, backup and recovery, TLS, resource limits, and PDF printing on target devices. Do not use real customer records in test environments.

## Acceptance walkthrough

Use synthetic users and a fresh test database. Record tester, browser, device, timestamp, booking references, expected and actual outcome and a redacted screenshot for failures. Stop on incorrect price, inventory, access or status.

| Who | Exercise | Expected result |
| --- | --- | --- |
| Guest | Browse from the home page on a phone, filter equipment, change dates, open details and register. Repeat with mismatched passwords. | Links stay under the configured base. Errors are clear and no invalid account is created. |
| Hiker | Update contact details, add two items, change one quantity, remove and add it again. Choose the same date twice. | Each item uses the same period. One day is billed. Compare the sum with the review and slip. |
| Hiker | Confirm once, reload, open history and download the PDF. Open the booking with a second test account. | Only one booking exists. Only the owner and authorised staff can see it. |
| Staff | Find the booking, compare the pickup queue, record collection, then a full return with one damaged unit. | No second collection or return. Staff and times appear. Usable capacity falls by one until repair. |
| Staff | Hold, release and repair stock. Try excessive removal. Edit a photo and remove an item with history. | Reasons and movements balance. Invalid action leaves stock unchanged. History survives deactivation. |
| Both | Cancel a second booking as the Hiker. Close a separate missed collection as staff. | Reservations release once. Staff reason remains private. No automatic fee appears. |
| Staff | Compare filtered rental totals, condition, utilisation, dashboard trend period, calendar and printed inventory PDF against source rows. | Every matching row appears once. Values include cancellations where labelled. |
| Both | Sign out and sign in again. Repeat on small and large screens and test interrupted availability. | History persists. Protected routes require a new login. Retry restores availability. |

## Rollback

Pause writes first. Back up the current application, configuration, uploaded images and a consistent database snapshot outside the web root. Restore to a separate staging target, compare table counts and representative rental totals, then retain the verified backup. For a code rollback redeploy the known baseline `3f751b7bc643856f564d2313cbea514a6ea27b77` with its locked dependencies and current private configuration and uploads. Clear stale runtime caches and sessions during maintenance. No database downgrade is needed. Check login, catalogue, a real historical receipt and staff counts before reopening. The old code reintroduces the payment simulation and lacks staff cancellation. Reconcile newer bookings and audit entries before any data restore. Never overwrite a live database with the example schema.

## IMS566 evidence map

| Area and rubric weight | Evidence or gap |
| --- | --- |
| Database 6 | Five-table InnoDB schema, generated days, constraints, MySQL rollback, concurrent booking tests. |
| Authentication 4 | Registration, login, role filter, protected details, password change for both roles, logout. No self-service reset. |
| CRUD 10 | Equipment create, list, detail, edit and deletion of unused items. References trigger safe deactivation. |
| Search and export 4 | Catalogue filters, rental search, inventory and rental reports, audit, utilisation and booking PDFs. |
| UI 6 | Bootstrap, local assets, branded customer and management views, responsive checks and mobile cart evidence. |
| Navigation 4 | Guest mobile menu, Hiker account menu, staff sidebar, protected navigation and subdirectory checks. |
| Code quality 4 | CodeIgniter 4, PHP 8.3 minimum, GitHub branch, validation, transaction service and automated tests. |
| Report and manual 6 | README, pilot report, hosting notes and walkthrough available. Formal coursework report and full illustrated user manual require separate review. |
| Presentation and teamwork 6 | Human presentation, contribution records and assessor judgment outside the automated pilot. |

No marks awarded. No human acceptance inferred.
