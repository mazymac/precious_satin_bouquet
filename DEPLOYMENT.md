# Precious Satin Bouquet — Deployment Guide

## Requirements

- Apache 2.4+ with PHP 8.1+ (PHP 8.2/8.3 recommended)
- MySQL 8.x or MariaDB 10.5+
- PHP extensions: `mysqli`, `fileinfo`, `mbstring`, `json`; enable `curl` to use Google password recovery
- Apache `mod_headers` is optional; the included `.htaccess` safely checks for it.
- Writable directories: `uploads/`, `uploads/gcash/`, and `assets/img/products/`

## 1. Copy the application

Place the `precious_satin_bouquet` folder inside Apache's document root, such as:

`C:\xampp\htdocs\precious_satin_bouquet`

For a production host, point the site's document root at this folder.

## 2. Create the database

Import **only `database.sql`** into MySQL/MariaDB.

For a fresh deployment, import `database.sql` only. For an existing installation, back up the database first, then run `order_number_migration.sql` once to convert order numbers to the `ORD-00001` format while retaining existing orders, and run `admin_password_reset_migration.sql` once to enable admin password recovery if that table is not already present. Do not import deprecated migrations from older project versions; they may contain conflicting schemas.

## 3. Configure the database

The application reads:

- `PS_DB_HOST`
- `PS_DB_NAME`
- `PS_DB_USER`
- `PS_DB_PASS`
- `PS_MAIL_FROM`

If no environment variables are provided, it defaults to:

- host: `127.0.0.1`
- database: `precious_satin_bouquet`
- user: `root`
- password: empty
- mail sender: `no-reply@precioussatin.local`

For a real deployment, use a dedicated database user with a strong password instead of `root`.

## Password recovery email

Customer and admin password recovery send a 6-digit code to the account's registered email. Codes expire after 10 minutes, are stored as hashes, and allow at most five guesses. Admin recovery uses its own database table and admin session; resetting the password does not disable the admin's authenticator-based two-step verification.

The app sends email through PHP's `mail()` function. XAMPP does not deliver email until its mail transport is configured. Configure XAMPP's `sendmail.ini`/`php.ini` to use an SMTP provider with TLS, set `PS_MAIL_FROM` to a sender address verified by that provider, then restart Apache. Do not put SMTP passwords in source control. The default `no-reply@precioussatin.local` sender is a placeholder and cannot deliver real email.

## Google password recovery fallback

Customers and admins can use Google Sign-In if the email code cannot be delivered. The Google account must return a verified email that matches the customer's or admin's registered email. This only resets the password; admin authenticator verification remains required at the next login.

The site owner must create a Google OAuth client:

1. In Google Cloud Console, create or select a project and configure the OAuth consent screen. While the app is in testing mode, add the Google account(s) that will test recovery as test users.
2. Create an OAuth client ID with application type **Web application**.
3. Add these authorized redirect URIs (adjust the host or folder if the local site URL differs):
   - `http://localhost/precious_satin_bouquet/google_password_reset.php`
   - `http://localhost/precious_satin_bouquet/admin/google_password_reset.php`
4. For production, add the corresponding HTTPS callback URLs for the production domain. HTTPS is required outside localhost.
5. Make the client ID and client secret available to PHP/Apache as environment variables:
   - `PS_GOOGLE_CLIENT_ID`
   - `PS_GOOGLE_CLIENT_SECRET`
   - `PS_GOOGLE_CUSTOMER_REDIRECT_URI`
   - `PS_GOOGLE_ADMIN_REDIRECT_URI`
6. Set the two redirect URI variables to the exact callback URLs entered in Google Cloud Console, then restart Apache. Confirm the variables are available to the Apache PHP process; setting them only in a separate terminal may not make them visible to XAMPP.

Keep the OAuth client secret out of the project files and source control. The app uses the server-side authorization-code flow with state and PKCE, and does not ask for or store a user's Google password.

## 4. Configure payments

Update `GCash_NUMBER` in `config.php` with the shop's real GCash number.

The checkout QR currently uses:

`assets/img/gcash.png`

Replace that image with the shop's actual GCash QR if needed.

## 5. Admin account

Fresh `database.sql` creates the demo owner account:

- Email: `admin@preciotiussan.local`
- Password: `admin123`

**Change this immediately before any public deployment.**

## 6. Writable folders

Make sure Apache/PHP can write to:

- `uploads/`
- `uploads/gcash/`
- `assets/img/products/`

The GCash folder intentionally blocks direct web access. Admins view proofs through `admin/payment_proof.php`.

## 7. Main customer workflow

1. Customer registers/logs in.
2. Customer browses an active product.
3. Customer personalizes the bouquet.
4. Customer adds it to the cart.
5. Customer reviews the cart.
6. Customer checks out.
7. Order is created as `Pending Approval`.
8. COD orders can be approved directly.
9. GCash orders remain `Pending Verification` until the owner verifies payment.
10. Owner approves the order by moving it to `Order Processing`.
11. Inventory is deducted exactly once at approval.
12. Owner moves the order sequentially:
   `Order Processing → Preparing Bouquet → Ready for Delivery → Out for Delivery → Delivered`.
13. Customer receives notifications at important milestones.
14. Customer can cancel only before approval. A GCash order that is already paid cannot be customer-cancelled because the system does not pretend to process refunds automatically.

## 8. Important deployment checks

Before public launch:

- Change the demo admin password.
- Set real database credentials.
- Set the real GCash number and QR image.
- Enable HTTPS.
- Confirm PHP `mysqli` and `fileinfo` are enabled.
- Test customer registration/login.
- Test product creation and image upload.
- Test cart customization.
- Test COD checkout.
- Test GCash checkout and proof upload.
- Test GCash rejection and re-upload.
- Test admin approval and inventory deduction.
- Test every fulfillment stage.
- Test customer cancellation.
- Test messages and replies.
- Test password reset email configuration if email sending is enabled.
- Test Google password recovery with customer and admin accounts whose registered emails match the authorized Google accounts.
- Back up the database before upgrading an existing installation.

## Existing database warning

`database.sql` is the authoritative schema for a fresh deployment. If you already have real customer/order data from an older version, do not drop or overwrite that database. Back it up and migrate the existing schema deliberately.
