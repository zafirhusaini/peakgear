# Member 2 – Customer Booking Module Review & Testing Notes

## 1. Module Scope
- **Assigned Member:** Member 2 (Customer Booking)
- **System:** PeakGear Rent
- **Scope:** Equipment Cart, Date Selection, Checkout, Payment Demo, Booking Confirmation, Rental History, Rental Details, and Receipt PDF.

## 2. Functional Testing Findings & Bugs Identified
- **Cart Quantity Update Issue (`app/Views/customer/cart.php`):**
  - When changing the item quantity (e.g., from `1` to `2` or exceeding available stock) and clicking the **Update** button, the quantity resets back to `1`.
  - No clear success or error feedback message (toast/alert) is displayed to inform the user whether the update succeeded or failed due to stock limits.

## 3. Recommended Enhancements
- Fix the cart quantity update handler so the updated quantity is properly saved in the session/database and reflected in the total booking price.
- Add clear validation and feedback alerts (e.g., *"Quantity updated successfully"* or a warning message when the requested quantity exceeds available stock).
