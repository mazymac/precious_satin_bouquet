<?php
require_once 'config.php';
require_once 'totp.php';

$pending = twofa_pending('user');   // password OK, waiting for code
$me      = user();                  // already logged in (manage 2FA)

if (!$pending && !$me) redirect('login.php');

/* ================= POST ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $code   = (string)($_POST['code'] ?? '');

    // 1) Finish a login
    if ($action === 'verify' && $pending) {
        $uid = (int)$pending['id'];
        $st = $conn->prepare('SELECT * FROM users WHERE id=? LIMIT 1');
        $st->bind_param('i', $uid);
        $st->execute();
        $u = $st->get_result()->fetch_assoc();

        if (!$u || empty($u['totp_secret'])) {
            unset($_SESSION['pending_2fa']);
            flash('error', 'Please sign in again.');
            redirect('login.php');
        }

        $step = totp_verify((string)$u['totp_secret'], $code, (int)$u['totp_last_step']);
        if ($step === false) {
            if (twofa_fail()) {
                flash('error', 'Too many wrong codes. Please sign in again.');
                redirect('login.php');
            }
            flash('error', 'That code is not correct. Try again.');
            redirect('twofa.php');
        }

        $up = $conn->prepare('UPDATE users SET totp_last_step=? WHERE id=?');
        $up->bind_param('ii', $step, $uid);
        $up->execute();

        unset($_SESSION['pending_2fa'], $u['totp_secret'], $u['totp_last_step']);
        session_regenerate_id(true);
        $_SESSION['user'] = $u;
        redirect('index.php');
    }

    // 2) Set up two-step verification (new account, or first login without it)
    if ($action === 'enable') {
        $who = $pending ?: $me;
        $uid = (int)$who['id'];
        $secret = (string)($_SESSION['twofa_setup_secret'] ?? '');
        $step   = $secret !== '' ? totp_verify($secret, $code) : false;
        if ($step === false) {
            if ($pending && twofa_fail()) {
                flash('error', 'Too many wrong codes. Please sign in again.');
                redirect('login.php');
            }
            flash('error', 'That code is not correct. Check your authenticator app and try again.');
            redirect('twofa.php');
        }

        $st = $conn->prepare('UPDATE users SET totp_secret=?, totp_enabled=1, totp_last_step=? WHERE id=?');
        $st->bind_param('sii', $secret, $step, $uid);
        $st->execute();
        unset($_SESSION['twofa_setup_secret']);

        // Setup finished while signing in: now complete the login.
        if ($pending) {
            $st = $conn->prepare('SELECT * FROM users WHERE id=? LIMIT 1');
            $st->bind_param('i', $uid);
            $st->execute();
            $u = $st->get_result()->fetch_assoc();
            unset($_SESSION['pending_2fa'], $u['totp_secret'], $u['totp_last_step']);
            session_regenerate_id(true);
            $_SESSION['user'] = $u;
            flash('success', 'Two-step verification is on. Welcome!');
            redirect('index.php');
        }

        flash('success', 'Two-step verification is now on.');
        redirect('twofa.php');
    }

    // Turning two-step verification off is intentionally not allowed:
    // it is required for every account.

    redirect('twofa.php');
}

/* ================= VIEW ================= */
$mode = 'verify';
$secret = $uri = '';

$who = $pending ?: $me;
$uid = (int)$who['id'];
$st = $conn->prepare('SELECT email, totp_enabled, totp_secret FROM users WHERE id=? LIMIT 1');
$st->bind_param('i', $uid);
$st->execute();
$row = $st->get_result()->fetch_assoc();

if (!$row) {
    unset($_SESSION['pending_2fa']);
    redirect('login.php');
}

$has2fa = !empty($row['totp_enabled']) && !empty($row['totp_secret']);

if ($has2fa) {
    // Signing in -> ask for the code. Already logged in -> just show status.
    $mode = $pending ? 'verify' : 'manage';
} else {
    // No two-step verification yet (new account or older account): set it up now.
    $mode = 'setup';
    if (empty($_SESSION['twofa_setup_secret'])) {
        $_SESSION['twofa_setup_secret'] = totp_generate_secret();
    }
    $secret = $_SESSION['twofa_setup_secret'];
    $uri    = totp_uri($secret, (string)($row['email'] ?? 'account'), SHOP_NAME);
}

$page_title = 'Two-step verification · ' . SHOP_NAME;
require 'header.php';
?>

<section class="auth-stage">

    <div class="auth-art">
        <div class="auth-editorial"></div>
        <div class="auth-floral-image">
            <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
        </div>
    </div>

    <div class="auth-panel">

        <?php if ($mode === 'verify'): ?>

            <div class="eyebrow">ONE MORE STEP</div>
            <h1>Enter your <em>6-digit code.</em></h1>
            <p class="auth-lead">Open your authenticator app and type the code shown for Precious Satin Bouquet.</p>

            <form method="post" action="twofa.php" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="verify">
                <div class="field">
                    <label>Authentication code</label>
                    <input name="code" required autofocus inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7"
                           placeholder="123456" autocomplete="one-time-code"
                           style="letter-spacing:.4em;font-size:22px;text-align:center">
                </div>
                <button class="btn auth-submit" type="submit" style="margin-top:18px">Verify and sign in <span>↗</span></button>
            </form>

            <div class="auth-bottom"><a href="login.php">Back to sign in</a></div>

        <?php elseif ($mode === 'setup'): ?>

            <div class="eyebrow">SECURE YOUR ACCOUNT</div>
            <h1>Turn on <em>two-step verification.</em></h1>
            <p class="auth-lead">1. Install Google Authenticator (or Microsoft Authenticator / Authy) on your phone.<br>
               2. Scan the QR code, or type the key below.<br>
               3. Enter the 6-digit code it shows.</p>

            <div id="qr" style="margin:18px 0;display:inline-block;background:#fff;padding:10px;border-radius:12px"></div>
            <p style="font-size:14px;margin:0 0 6px">Can't scan? Enter this key manually:</p>
            <p style="font-family:monospace;font-size:17px;letter-spacing:.08em;margin:0 0 20px;word-break:break-all"><strong><?= e(totp_pretty($secret)) ?></strong></p>

            <form method="post" action="twofa.php" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="enable">
                <div class="field">
                    <label>Code from your app</label>
                    <input name="code" required inputmode="numeric" pattern="[0-9 ]{6,7}" maxlength="7"
                           placeholder="123456" autocomplete="one-time-code"
                           style="letter-spacing:.4em;font-size:22px;text-align:center">
                </div>
                <button class="btn auth-submit" type="submit" style="margin-top:18px">Turn on <span>↗</span></button>
            </form>

            <div class="auth-bottom">
                <?php if ($pending): ?>
                    <a href="login.php">Back to sign in</a>
                <?php else: ?>
                    <a href="profile.php">Back to profile</a>
                <?php endif; ?>
            </div>

            <script src="assets/js/qrcode.min.js"></script>
            <script>
            if (window.QRCode) {
                new QRCode(document.getElementById('qr'), {text: <?= json_encode($uri) ?>, width: 180, height: 180});
            }
            </script>

        <?php else: /* manage */ ?>

            <div class="eyebrow">TWO-STEP VERIFICATION</div>
            <h1>Your account is <em>protected.</em></h1>
            <p class="auth-lead">A code from your authenticator app is required every time you sign in. This protection is always on for every account.</p>

            <div class="auth-bottom"><a href="profile.php">Back to profile</a></div>

        <?php endif; ?>

    </div>

</section>

<?php require 'footer.php'; ?>