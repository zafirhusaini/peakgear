# PeakGear Rent — Codex Master Prompt

## Mission
Connect to my GitHub repository `zafirhusaini/pgr` and turn the existing PeakGear Rent CodeIgniter 4 application into a polished, functional, secure, InfinityFree-compatible release. Implement the improvements in code, not merely recommendations. Preserve the original `main` branch.

## 1. Repository and working rules
- Verify the repository and inspect its current `main` branch, working tree, dependencies, routes, controllers, models, views, assets and SQL files before changing anything.
- Create a new branch from `main` named `release/infinityfree`. If it exists, inspect it and avoid overwriting work; use a distinct release branch if necessary. Never force-push or merge into `main` without my approval.
- My local development folder is `D:\app\laragon\www\peakgear`, local URL is `http://localhost/peakgear/`, and local database is `peakgear`. These may not be accessible from a cloud workspace; use the repository as the source of truth and report missing inputs.
- Restore missing root and nested dotfiles where necessary, including `.htaccess`, `.gitignore`, `.env.example`, and `.env.hosting.example`. Recover originals from accessible project sources where possible; otherwise reconstruct only after inspecting the application and test the result.
- Keep CodeIgniter 4, PHP, MySQL and the existing project architecture unless a justified compatibility fix requires otherwise. Avoid unnecessary dependencies, folders, duplicate files and unrelated changes.
- Never commit real `.env` files, secrets, private customer records, password hashes, session files, logs or production backups. Review existing tracked content for accidental exposure and report any issue; do not rewrite history without approval.

## 2. Audit and complete the system
Trace actual routes and workflows. Fix broken features, missing validation, inconsistent states, dead links, errors and incomplete screens. Preserve working functionality; add missing pieces necessary for a complete rental journey. Existing controllers include `Account`, `Bookings`, `Gear`, `Office`, `Shop` and `Site`; verify their actual responsibilities.

Customer experience:
- Home, equipment catalogue, search and category filters, equipment details, availability, rental cart, pickup/return dates, quantity and accurate RM totals.
- Registration, login, logout, booking confirmation, booking history and details; cancellation only when business rules permit.
- Clear stock/date validation, empty states, meaningful errors and successful-action feedback. Preserve cart and intended navigation where appropriate.

Administrator experience:
- Dashboard with meaningful inventory and booking metrics based on actual data, not fabricated statistics.
- Equipment creation, editing, images, rates, active status and inventory adjustments.
- Booking list, search/filter, booking details, collection, return, damage inspection and cancellation as supported by the business rules.
- Clear stock breakdowns, audit history, confirmations for destructive actions and role-protected management routes.

Business integrity:
- Inspect the existing `equipment_items`, `rentals`, `rental_items`, `stock_adjustments` and `users` tables and relationships. Preserve the schema where possible; if changes are essential, provide reversible migrations and explain them.
- Enforce valid quantities, dates, stock limits, company hold/damaged stock, and permitted booking status transitions on the server. Prevent overlapping reservations exceeding available stock and use transactions/concurrency safeguards for related writes. Prevent duplicate submissions and calculate prices server-side. Verify the existing rental-day convention rather than changing it silently.
- Keep password hashing/verification, CSRF protection, authorization, safe database queries, output escaping, session security and secure upload validation. Prevent customers from accessing admin data or actions, including direct URL requests. Do not introduce default credentials or authentication bypasses.

## 3. UI/UX redesign (customer and administrator)
I authorize substantial changes to the existing UI and source code on the release branch. Retain the PeakGear Rent name and outdoor rental identity. The result should look like a coherent commercial product, not a generic student CRUD template.

- Customer design: refined forest green, warm off-white, charcoal, restrained accent colors; legible typography, consistent spacing, high-quality product imagery and clear rental calls to action. Build a strong homepage and uncluttered catalogue with useful filters, clear RM/day prices and availability.
- Admin design: consistent sidebar/header, actionable dashboard, readable tables, status labels, useful filters, intuitive forms and responsive management screens. Prioritize operational clarity over decoration.
- Use reusable layouts/components and a consistent design system for both interfaces. Provide hover, focus, loading, empty, error, disabled and success states where appropriate.
- Make screens responsive across mobile (360px), tablet (768px) and desktop (1440px). Avoid horizontal page overflow; tables may scroll within their own containers. Support keyboard navigation, visible focus, descriptive labels, alt text, adequate contrast and reduced motion. Use accessible controls and target WCAG 2.2 AA where practical; report any unverified criteria.
- Review the actual rendered pages using browser tools/screenshots if available; fix layout issues before declaring completion. Do not use a static mockup as a replacement for working functionality.

## 4. Equipment catalogue and sample data
Prepare a reusable, non-destructive seed with 24 realistic products, three in each exact existing category: Camping Tents, Hiking Backpacks, Sleeping Equipment, Trekking Poles, Cooking Equipment, Lighting Equipment, Outdoor Accessories, Safety Equipment.
- Use unique item codes, descriptions, plausible sample RM daily rates and varied stock. Respect actual column types and defaults, including `company_hold_stock`, `damaged_stock`, `is_active` and `image`.
- Link each product to a matching realistic image using the application's actual storage conventions. Prefer consistent clean product photos, approximately 800x800 pixels, optimized for web delivery. Use appropriately licensed assets or generated images if available; no scraped copyrighted retailer images or invented credits. Record sources/licences or generated status in `IMAGE_CREDITS.md`. If assets cannot be obtained, use clearly labeled local placeholders and report that limitation.
- Preserve existing records; seed must be safe to rerun without duplicates or overwriting unrelated data. Do not create sample accounts with public passwords. Include a clean schema and seed in `database/` with instructions. Do not execute destructive queries or modify my live database without explicit approval.

## 5. InfinityFree deployment compatibility
Verify current InfinityFree free-hosting requirements against official documentation when network access is available; do not assume PHP version, database limits or server permissions. Inspect `composer.json` and `composer.lock`; resolve necessary PHP/framework compatibility while keeping changes minimal.
- Support installation via FTP/file manager and phpMyAdmin, without requiring server-side Composer, SSH, Node, background workers or cron. Build Composer production dependencies locally/in CI and provide clear packaging instructions for including `vendor/` in deployment (not necessarily in Git).
- Preserve CodeIgniter's public entry point and configure the actual `htdocs` layout and rewrite rules. Prefer keeping private application files outside the web root if the host permits; otherwise deny direct access to private paths, dotfiles, SQL dumps, configs, logs and dependencies with host-compatible rules. Verify these protections; do not declare a public deployment safe if they cannot be verified.
- Ensure correct base URL, URL generation, asset paths, redirects, HTTPS, database host/name/user/password settings, writable directories and session handling. Remove hardcoded localhost URLs from production behavior. Use production error handling and no public debug output.
- Check SQL import compatibility (including MySQL-specific collations, generated columns, constraints and server restrictions); provide a compatible SQL export or documented migration if needed. Retain local Laragon compatibility.
- Document host-specific limits and any functionality that cannot run on free hosting. Provide `.env.hosting.example` with placeholders only, `.env.example` for local setup, and concise `HOSTING.md` with exact upload layout, database import, configuration, smoke tests and rollback. Include required licences and attribution in the deployment/repository as appropriate.
- Do not create or modify a real hosting account, upload to a live server, or enter credentials without my explicit approval. Deployment-ready means verified locally/CI as far as possible, not a claim of successful live hosting.

## 6. Testing and acceptance criteria
Restore dependencies and use an isolated test database if available. Add focused automated tests where feasible and run existing checks. Never run destructive tests against my active database. Test at minimum:

| Area | Acceptance criteria |
|---|---|
| Installation | Clean clone can be configured, dependencies installed, schema/seed imported and application started |
| Authentication | Registration, correct/incorrect login, logout, duplicate email and role authorization behave correctly |
| Catalogue | All categories, search, detail pages, images and empty states work |
| Rental | Dates, quantities, totals, booking confirmation/history, invalid inputs and overselling prevention work |
| Admin | Equipment CRUD, stock changes, booking lifecycle and return/damage handling work with correct permissions |
| Security | CSRF, unauthorized routes, private file exposure, uploads, escaping and credential exclusion checked |
| UI | Customer and admin screens reviewed at mobile/tablet/desktop sizes; no broken assets or major layout defects |
| Hosting | Production config, rewrite rules, SQL compatibility and deployment package validated where environment permits |

Run PHP syntax checks, framework tests and browser/end-to-end smoke tests as tools permit. Record exact commands, actual outcomes, failures and skipped checks. Do not mark unexecuted tests as passed. Fix issues found and retest. If the environment cannot run PHP/MySQL/browser tests, supply reproducible local commands and manual test steps.

## 7. Deliverables and Git workflow
- Commit coherent changes on the release branch with descriptive messages. Push only that branch to GitHub if write access is available. Optionally open a draft pull request for review; do not merge it.
- Keep documentation concise: update `README.md`, `HOSTING.md`, configuration templates, `IMAGE_CREDITS.md`, and a practical test-results report. Avoid needless documentation files.
- Provide a deployment file manifest or archive if feasible, with production dependencies and no credentials, private data or runtime artifacts. Include a clear Laragon setup procedure and InfinityFree deployment steps.
- Final report: branch name and link/commit IDs if available; summary of changes; key files; before/after screenshots if captured; database changes; tests actually run and results; outstanding issues; exact steps I need to take to test locally and deploy; rollback instructions. Explicitly distinguish verified facts from assumptions and live-hosting checks still outstanding.

## Execution instruction
Start by inspecting the repository and making a short implementation plan. Then carry out the work autonomously on the release branch in sensible stages: baseline/compatibility, functionality/security, UI/UX, sample data, deployment and testing. Continue through implementation and verification rather than stopping at the plan. Make reasonable reversible decisions without asking me about every design detail. Ask only for essential missing access, credentials through a safe configuration mechanism, or approval for destructive/live actions. If blocked, complete all independent work and report the blocker clearly. Never claim to have connected, pushed, deployed or tested anything unless you actually did so.
