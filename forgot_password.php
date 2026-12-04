<?php
require_once 'config.php';
if (user()) redirect('profile.php');

$page_title = 'Forgot Password · ' . SHOP_NAME;
$step = ($_GET['step'] ?? 'email') === 'otp' ? 'otp' : 'email';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'send_otp') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
            $step = 'email';
        } else {
            /* Always show the same response so account existence is not disclosed. */
            $st = $conn->prepare('SELECT id, full_name, email FROM users WHERE email=? LIMIT 1');
            $st->bind_param('s', $email);
            $st->execute();
            $account = $st->get_result()->fetch_assoc();

            if ($account) {
                $otp = (string)random_int(100000, 999999);
                $otpHash = password_hash($otp, PASSWORD_DEFAULT);
                $expires = date('Y-m-d H:i:s', time() + PASSWORD_OTP_MINUTES * 60);

                $conn->begin_transaction();
                try {
                    $del = $conn->prepare('DELETE FROM password_reset_otps WHERE user_id=? AND used_at IS NULL');
                    $del->bind_param('i', $account['id']);
                    $del->execute();

                    $ins = $conn->prepare('INSERT INTO password_reset_otps (user_id,email,otp_hash,expires_at) VALUES (?,?,?,?)');
                    $ins->bind_param('isss', $account['id'], $account['email'], $otpHash, $expires);
                    $ins->execute();
                    $conn->commit();

                    if (!send_password_otp($account['email'], $otp)) {
                        $clean = $conn->prepare('DELETE FROM password_reset_otps WHERE user_id=? AND used_at IS NULL');
                        $clean->bind_param('i', $account['id']);
                        $clean->execute();
                        $error = 'The OTP email could not be sent. Please check the mail settings in config.php / XAMPP and try again.';
                        $step = 'email';
                    } else {
                        $_SESSION['password_reset_email'] = $account['email'];
                        $success = 'If that email belongs to an account, a 6-digit OTP has been sent. It expires in ' . PASSWORD_OTP_MINUTES . ' minutes.';
                        $step = 'otp';
                    }
                } catch (Throwable $e) {
                    $conn->rollback();
                    $error = 'Unable to start password reset. Please try again.';
                    $step = 'email';
                }
            } else {
                $_SESSION['password_reset_email'] = $email;
                $success = 'If that email belongs to an account, a 6-digit OTP has been sent. It expires in ' . PASSWORD_OTP_MINUTES . ' minutes.';
                $step = 'otp';
            }
        }
    }

    if ($action === 'verify_otp') {
        $email = strtolower(trim($_SESSION['password_reset_email'] ?? ''));
        $otp = trim($_POST['otp'] ?? '');
        if (!$email || !preg_match('/^\d{6}$/', $otp)) {
            $error = 'Enter the 6-digit OTP sent to your email.';
            $step = 'otp';
        } else {
            $st = $conn->prepare('SELECT * FROM password_reset_otps WHERE email=? AND used_at IS NULL ORDER BY id DESC LIMIT 1');
            $st->bind_param('s', $email);
            $st->execute();
            $row = $st->get_result()->fetch_assoc();

            if (!$row || strtotime($row['expires_at']) < time()) {
                $error = 'That OTP has expired. Please request a new one.';
                $step = 'email';
            } elseif ((int)$row['attempts'] >= PASSWORD_OTP_MAX_ATTEMPTS) {
                $error = 'Too many incorrect OTP attempts. Please request a new OTP.';
                $step = 'email';
            } elseif (!password_verify($otp, $row['otp_hash'])) {
                $up = $conn->prepare('UPDATE password_reset_otps SET attempts=attempts+1 WHERE id=?');
                $up->bind_param('i', $row['id']);
                $up->execute();
                $error = 'Incorrect OTP. Please try again.';
                $step = 'otp';
            } else {
                $now = date('Y-m-d H:i:s');
                $up = $conn->prepare('UPDATE password_reset_otps SET verified_at=? WHERE id=?');
                $up->bind_param('si', $now, $row['id']);
                $up->execute();
                $_SESSION['password_reset_id'] = (int)$row['id'];
                $_SESSION['password_reset_user_id'] = (int)$row['user_id'];
                $_SESSION['password_reset_verified'] = true;
                redirect('reset_password.php');
            }
        }
    }
}

require 'header.php';
?>
<section class="page">
    <div class="form-card" style="max-width:560px;margin:auto">
        <div class="eyebrow">ACCOUNT RECOVERY</div>
        <h1 style="font:700 52px 'Cormorant Garamond'">Forgot password?</h1>
        <p class="muted">We will send a one-time password (OTP) to your registered email address before you can create a new password.</p>

        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="notice success"><?= e($success) ?></div><?php endif; ?>

        <?php if ($step === 'email'): ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="send_otp">
                <div class="field">
                    <label for="email">Registered email</label>
                    <input id="email" type="email" name="email" required autocomplete="email" placeholder="you@example.com">
                </div>
                <div class="actions">
                    <button class="btn" type="submit">Send OTP</button>
                    <a class="btn secondary" href="login.php">Back to login</a>
                </div>
            </form>
        <?php else: ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="verify_otp">
                <div class="field">
                    <label for="otp">6-digit OTP</label>
                    <input id="otp" type="text" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" placeholder="123456">
                    <div class="help">Check your email. The OTP expires in <?= PASSWORD_OTP_MINUTES ?> minutes.</div>
                </div>
                <div class="actions">
                    <button class="btn" type="submit">Verify OTP</button>
                    <a class="btn secondary" href="forgot_password.php">Request new OTP</a>
                </div>
            </form>
        <?php endif; ?>
        <div style="margin-top:24px;padding-top:20px;border-top:1px solid #eadfe5">
            <p class="muted" style="margin:0 0 12px">Can't receive the email code?</p>
            <a class="btn secondary" href="google_password_reset.php">Continue with Google</a>
            <p class="help">Choose the Google account whose verified email matches your customer account.</p>
        </div>
    </div>
</section>
<?php require 'footer.php'; ?>
