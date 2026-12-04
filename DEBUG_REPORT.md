# Precious Satin Bouquet — Stabilization & Debug Report

## Workflow verdict

The intended business workflow is correct after normalization:

Customer:
1. Register / login
2. Browse active bouquets
3. Customize bouquet
4. Add to cart
5. Review cart
6. Checkout
7. Order becomes `Pending Approval`
8. GCash orders become `Pending Verification` until the owner verifies payment
9. Customer can cancel only before approval and only when an already-paid GCash refund is not involved
10. Customer receives notifications

Owner:
1. Review pending order
2. Verify/reject GCash payment when applicable
3. Approve by moving `Pending Approval → Order Processing`
4. Inventory is deducted exactly once at approval
5. Move sequentially through:
   `Order Processing → Preparing Bouquet → Ready for Delivery → Out for Delivery → Delivered`
6. Record COD payment while the order is out for delivery or delivered
7. Customer sees tracking and notifications

## Major bugs found and fixed

### 1. Conflicting database schemas
The original project contained multiple database versions with different order statuses and payment/message fields. The PHP code expected the newer workflow while `database.sql` still defined older values such as `Pending`, `Approved`, `Preparing`, and `Cancelled`.

**Fix:** consolidated the authoritative schema into `database.sql`.

### 2. PHP referenced database columns that did not exist
Examples included `cart.letter_message`, `orders.total_amount`, and `order_items.subtotal` in different versions of the code.

**Fix:** removed invalid references and standardized on:
- `orders.total`
- `order_items.unit_price`
- `order_items.quantity`
- `order_items.customization`
- `cart.addons` for customization JSON

### 3. Cart uniqueness bug
The old cart unique key ignored the customization JSON. Two different customizations of the same product/wrapper/ribbon could collide.

**Fix:** removed the incorrect uniqueness constraint. The application now intentionally merges only matching customization records.

### 4. Missing GCash submission handler
`gcash.php` posted to `gcash_submit.php`, but that file did not exist.

**Fix:** added `gcash_submit.php` with validation, secure image handling, transaction locking, status reset, and cleanup on failure.

### 5. Duplicate order management implementations
The project had both `orders.php` and `admin_orders.php`, plus both `order_action.php` and `admin_order_action.php`.

**Fix:** `orders.php` and `order_action.php` are now authoritative. The old names are compatibility wrappers.

### 6. Duplicate message-management implementation
The admin had a newer threaded message page and an older separate message/reply implementation.

**Fix:** `admin/messages.php` is authoritative. The old `message.php` and `message_reply.php` routes are compatibility wrappers.

### 7. Missing password-reset function
`forgot_password.php` called `send_password_otp()` but no such function existed.

**Fix:** added a mail-based OTP sender to `config.php`. Production mail delivery still needs a configured PHP mail transport or server mail service.

### 8. Password reset schema typo
The old migration used `precious_satin_bouquete` instead of `precious_satin_bouquet` and defined a different table name.

**Fix:** standardized on `password_reset_otps` in the main schema.

### 9. Guest contact-message foreign-key issue
The old handler attempted to bind a nullable guest user ID as an integer.

**Fix:** guest and authenticated message inserts now use separate safe queries.

### 10. GCash cancellation/refund logic
A customer could cancel an already-paid GCash order even though the system had no refund workflow.

**Fix:** already-paid GCash orders cannot be customer-cancelled. The customer is directed to contact the shop for cancellation/refund handling.

### 11. GCash proof could be resubmitted while already under review
This could replace the proof while the owner was reviewing it.

**Fix:** a `Pending Verification` payment shows a waiting state. Re-upload is available again only after rejection.

### 12. Order-stage skipping
The old admin UI/action handler allowed an order to jump from one stage to any later stage.

**Fix:** stages must now advance one step at a time.

### 13. Inventory race protection
Stock is now deducted inside a transaction with locked product rows during the approval transition.

**Fix:** prevents double-deduction and checks actual stock at approval time.

### 14. Missing image assets
The project referenced `assets/img/products/placeholder.jpg`, `assets/img/logo.svg`, and `assets/img/gcash-qr.png`, although those files were absent.

**Fix:** references were normalized to existing assets and a placeholder image was added.

### 15. Broken PWA cache asset
The service worker tried to cache a nonexistent logo file.

**Fix:** PWA manifest/service-worker assets now point to existing files.

### 16. Missing admin logo
Admin pages referenced `../images/logo/SB.png`, but that directory did not exist.

**Fix:** normalized the admin branding to `assets/img/PS.jpg`.

### 17. Redundant global Leaflet loading
Leaflet was loaded by the global customer header even on pages that did not use maps.

**Fix:** removed the global load. Map-specific pages load Leaflet only when needed.

### 18. Profile upload validation
The old profile uploader trusted the filename extension.

**Fix:** validates MIME type and actual image contents before saving.

### 19. Production error exposure
Database connection errors could expose raw connection details.

**Fix:** generic customer-facing error plus server-side error logging.

### 20. Session hardening
Sessions now use HTTP-only and SameSite cookies, with the Secure flag automatically enabled under HTTPS.

### 21. Root directory hardening
Added `.htaccess` protections for SQL, environment/config, backup, log, and archive files.

## Verification performed

- All PHP files pass `php -l` syntax validation.
- The demo admin password hash was verified against `admin123`.
- Broken project asset references were audited and corrected.
- Old order/payment/status column references were searched and removed from executable PHP.
- Duplicate workflow handlers were reduced to compatibility wrappers.
- The consolidated schema was checked against the application's current table/column usage.

## Important limitation

A real MySQL integration test could not be executed in this environment because a MySQL/MariaDB server is not available here. The application therefore still needs a final live-environment acceptance test after importing `database.sql`.

Do not skip that final test before public deployment.
