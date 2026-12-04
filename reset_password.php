<?php
require_once 'config.php';

if (user()) redirect('profile.php');
$googleReset = !empty($_SESSION['password_reset_google_verified'])
    && !empty($_SESSION['password_reset_google_user_id'])
    && (int)($_SESSION['password_reset_google_expires'] ?? 0) >= time();
$emailOtpReset = !empty($_SESSION['password_reset_verified'])
    && !empty($_SESSION['password_reset_id'])
    && !empty($_SESSION['password_reset_user_id']);
if (!$googleReset && !$emailOtpReset) {
    redirect('forgot_password.php');
}

$page_title = 'Create New Password · ' . SHOP_NAME;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    [$score, $tips] = password_score($new);
    if ($score < 5) {
        $error = 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character.';
    } elseif ($new !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $clearGrant = false;
        try {
            if (!$conn->begin_transaction()) throw new RuntimeException('Unable to start customer password reset transaction.');
            $uid = $googleReset
                ? (int)$_SESSION['password_reset_google_user_id']
                : (int)$_SESSION['password_reset_user_id'];
            $resetId = (int)($_SESSION['password_reset_id'] ?? 0);

            if ($googleReset) {
                if ((int)($_SESSION['password_reset_google_expires'] ?? 0) < time()) {
                    $clearGrant = true;
                    throw new RuntimeException('Google password reset grant expired.');
                }
                $account = $conn->prepare('SELECT id FROM users WHERE id=? LIMIT 1 FOR UPDATE');
                if (!$account) throw new RuntimeException('Unable to prepare customer reset account check.');
                $account->bind_param('i', $uid);
                if (!$account->execute() || !$account->get_result()->fetch_assoc()) {
                    $clearGrant = true;
                    throw new RuntimeException('Customer account no longer exists.');
                }
                $account->close();
            } else {
                $st = $conn->prepare('SELECT id, user_id, expires_at, verified_at, used_at FROM password_reset_otps WHERE id=? AND user_id=? LIMIT 1 FOR UPDATE');
                if (!$st) throw new RuntimeException('Unable to prepare customer reset lookup.');
                $st->bind_param('ii', $resetId, $uid);
                if (!$st->execute()) throw new RuntimeException('Unable to read customer reset request.');
                $reset = $st->get_result()->fetch_assoc();
                $st->close();
                if (!$reset || !$reset['verified_at'] || $reset['used_at'] || strtotime($reset['expires_at']) < time()) {
                    $clearGrant = true;
                    throw new RuntimeException('Email OTP password reset grant expired.');
                }
            }

            $hash = password_hash($new, PASSWORD_DEFAULT);
            $up = $conn->prepare('UPDATE users SET password_hash=? WHERE id=?');
            if (!$up) throw new RuntimeException('Unable to prepare customer password update.');
            $up->bind_param('si', $hash, $uid);
            if (!$up->execute() || $up->affected_rows !== 1) throw new RuntimeException('Unable to update customer password.');
            $up->close();

            $now = date('Y-m-d H:i:s');
            if (!$googleReset) {
                $mark = $conn->prepare('UPDATE password_reset_otps SET used_at=? WHERE id=? AND used_at IS NULL');
                if (!$mark) throw new RuntimeException('Unable to prepare customer reset completion.');
                $mark->bind_param('si', $now, $resetId);
                if (!$mark->execute() || $mark->affected_rows !== 1) throw new RuntimeException('Unable to mark customer reset as used.');
                $mark->close();
            }
            $invalidate = $conn->prepare('UPDATE password_reset_otps SET used_at=? WHERE user_id=? AND used_at IS NULL');
            if (!$invalidate) throw new RuntimeException('Unable to prepare customer reset invalidation.');
            $invalidate->bind_param('si', $now, $uid);
            if (!$invalidate->execute()) throw new RuntimeException('Unable to invalidate other customer reset codes.');
            $invalidate->close();
            if (!$conn->commit()) throw new RuntimeException('Unable to commit customer password reset.');

            unset(
                $_SESSION['password_reset_verified'],
                $_SESSION['password_reset_id'],
                $_SESSION['password_reset_user_id'],
                $_SESSION['password_reset_email'],
                $_SESSION['password_reset_google_verified'],
                $_SESSION['password_reset_google_user_id'],
                $_SESSION['password_reset_google_expires']
            );
            flash('success', 'Your password has been changed. You can now log in with your new password.');
            redirect('login.php');
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('Customer password reset failed: ' . $e->getMessage());
            if ($clearGrant) {
                unset(
                    $_SESSION['password_reset_verified'],
                    $_SESSION['password_reset_id'],
                    $_SESSION['password_reset_user_id'],
                    $_SESSION['password_reset_email'],
                    $_SESSION['password_reset_google_verified'],
                    $_SESSION['password_reset_google_user_id'],
                    $_SESSION['password_reset_google_expires']
                );
                $error = 'Your password reset session has expired. Please start again.';
            } else {
                $error = 'Unable to update your password right now. Please try again.';
            }
        }
    }
}

require 'header.php';
?>
<section class="page">
    <div class="form-card" style="max-width:560px;margin:auto">
        <div class="eyebrow">ACCOUNT RECOVERY</div>
        <h1 style="font:700 52px 'Cormorant Garamond'">Create new password</h1>
        <p class="muted">Your recovery method was verified. Create a strong new password below.</p>

        <?php if ($error): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>

        <form method="post" id="resetPasswordForm">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <div class="field">
                <label for="new_password">New password</label>
                <input id="new_password" type="password" name="new_password" minlength="8" maxlength="255" required autocomplete="new-password">
                <div class="help">Use at least 8 characters with uppercase, lowercase, number, and special character.</div>
            </div>
            <div class="field">
                <label for="confirm_password">Confirm new password</label>
                <input id="confirm_password" type="password" name="confirm_password" minlength="8" maxlength="255" required autocomplete="new-password">
            </div>
            <div class="actions">
                <button class="btn" type="submit">Create new password</button>
            </div>
        </form>
    </div>
</section>
<script>
document.getElementById('resetPasswordForm').addEventListener('submit', function(e){
    const p=document.getElementById('new_password').value;
    const c=document.getElementById('confirm_password').value;
    const strong=p.length>=8 && /[A-Z]/.test(p) && /[a-z]/.test(p) && /\d/.test(p) && /[^A-Za-z0-9]/.test(p);
    if(!strong){e.preventDefault();showAppNotice('Password must be at least 8 characters and include uppercase, lowercase, number, and special character.');return;}
    if(p!==c){e.preventDefault();showAppNotice('Passwords do not match.');}
});
</script>
<?php require 'footer.php'; ?>
