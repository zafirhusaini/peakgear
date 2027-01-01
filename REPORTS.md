# PeakGear Reports

Open **Management → Reports**. Select a report and enter a keyword if needed, then select **Search**. Expand **Advanced search**, choose the filter you need and select **Add filter**. Only selected filters are displayed; choose **Reporting period** for calendar presets. Use additional filters and filter groups for combined enquiries. Columns, Grouped summaries, Calculations (when summary mode is enabled), Sorting and Result limit are independently expandable; they retain the existing reporting capabilities. Changes do not affect the current results until Search; Reset clears the enquiry. Pagination and Export use the applied URL state. The same compiler validates each request.

## Business coverage

| Report | Grain | Typical enquiry |
|---|---|---|
| Rental | One booking | Returned bookings over RM100; payment status unpaid or failed; pickup/return date range; customer booking counts |
| Inventory | One equipment type, current snapshot | Available stock below five; booking count zero |
| Stock adjustment | One stock movement | Damage, repair, held stock, staff and dates |
| Payment | One transaction attempt | Monthly net revenue, methods, provider and environment |
| Rental item | One booking/equipment line | Highest rented quantities, damaged quantity, item subtotal, average duration by category |
| Customer | One hiker account | No bookings, booking count, lifetime booking value |
| Refund | One refund attempt | Successful, pending and failed refunds; all-mode and current-mode successful refund amounts |

- Rental value is booked value, **not payment revenue**. Rental payment status follows the latest transaction (no transaction = unpaid), preserving the existing reporting semantics. Payment revenue is paid-only, live Stripe by default or simulated test data in the project's permitted simulated mode; refunded attempts do not contribute to net revenue. Refund amounts are full successful refunds according to the existing ledger; pending and failed refunds have zero successful refund amount. Filter environment for a single-mode transaction/refund history.
- Inventory availability uses the same active item, held, damaged, picked-up and current confirmed reservation rules as the original report. Booking count includes all historically linked bookings, including cancelled ones; zero means no booking relationship. For actual demand, exclude cancelled bookings in Rental item report.
- For five most rented equipment items: Rental item → filter out cancelled → Grouped summary → group by Item code and Equipment name → Total Quantity → sort by calculation descending → maximum results 5.
- For customers with more than three matching bookings: Rental → group by Customer ID and Customer name → Count records → summary threshold greater than 3. Alternatively Customer → Booking count greater than 3 (lifetime).
- For monthly revenue: Payment → filter Payment status Paid → group by Payment month → Total Net revenue (current mode). Filter out missing Paid at and choose relevant dates/mode as needed.
- For average duration by category: Rental item → Grouped summary → Category → Average Rental duration (days). The service deduplicates booking/category combinations; mixing other metrics with this distinct grain is rejected. Use Rental for booking-level duration totals. Rental items deliberately omit booking totals.
- For highest damage quantity: Rental item → group by Item code and Equipment name → Total Damaged quantity → descending.
- Dates are inclusive calendar dates, with datetime endpoints implemented as a half-open range. Missing means SQL NULL, not an empty string. Multiple text/numeric values use comma separation. Combine conditions with Match all or Match any, including nested groups (at most two nested levels).
- No arbitrary SQL, cross-report joins, arbitrary date bucketing, or computed expressions. Only approved fields/relationships and calculations are exposed. Customer lifetime totals include all linked bookings, including cancelled bookings; use Rental with status filters for a different definition. Grouping on a non-unique display name may merge entities, so include the unique code or ID.
- At most 18 conditions/groups, 3 group fields, 4 calculations, 3 sort fields, 20 detail columns and optional explicit result limit up to 5,000. Page size is 25. Existing schema indexes cover foreign keys, booking dates/status, payment history and stock adjustment dates; no migration added without a MySQL EXPLAIN measurement.

## Exports

Export PDF or CSV from the result header. Both re-evaluate the applied enquiry across all pages; data may change between viewing and downloading. CSV is UTF-8 BOM with escaped cells, protects text against spreadsheet formulas, and keeps numeric values raw. PDF uses Dompdf, A4, repeated headings, page numbers and the administrator's name; filter metadata omits custom comparison values/keywords. PDF supports up to 10 columns, 1,000 results and 350,000 characters of cell text; CSV supports 20,000 results. Larger exports return an explicit error: narrow the enquiry or choose fewer columns / use CSV. Nothing is silently truncated. A wide or unusually long PDF may still need locally verified rendering.

## Verification

Run in Laragon terminal from the project root:

```
php -l app/Libraries/ReportEnquiry.php
php -l app/Controllers/Office.php
php -l app/Views/management/reports.php
php -l app/Views/management/report_pdf.php
php tests/report_enquiry_test.php
```

The standalone PHP tests check the compiler, report definitions, binding, group/threshold compilation, date boundaries, payment modes, CSV formula protection and malicious input rejection without accessing a database. Run the application on an isolated copy of the existing database and compare the enquiries above to independent SELECTs. Check PDF/CSV parity, empty/invalid searches, direct export access as a non-admin, multiple pages, keyboard navigation, narrow/mobile layout, long notes and the 5,000-booking dataset; use CodeIgniter profiler and EXPLAIN against the actual MySQL service. No live records should be changed for tests.

Implementation-time checks: JavaScript syntax passed; six source projections were exercised with a temporary SQLite compatibility fixture (including 5,000 bookings and page offset). This is not MySQL integration testing. PHP/MySQL/Dompdf and a runnable browser were unavailable in the implementation workspace, so PHP lint, the compiler suite, browser flows and real PDF rendering remain to be run locally.
