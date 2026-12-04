# Password reset OTP setup

The forgot-password flow uses PHP `mail()` to send a 6-digit OTP. On a local XAMPP installation, PHP mail delivery normally requires SMTP/sendmail configuration.

1. For a fresh installation, import `database.sql`. Do not separately import the deprecated password-reset migration.
2. Set `PS_MAIL_FROM` to an address accepted by your mail provider.
3. Configure XAMPP PHP `mail()`/sendmail SMTP settings in `php.ini` and `sendmail.ini`, then restart Apache.
4. Test `login.php` → `Forgot password?` with a real customer email.

The OTP is stored only as a password hash, expires after 10 minutes, and is limited to 5 verification attempts. The application does not reveal whether an email address exists.
