
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/totp.php';

if (user()) {
    redirect('profile.php');
}

if (twofa_pending('user')) {
    redirect('twofa.php');
}

$flash = take_flash();
$page_title = 'Customer Sign In · ' . SHOP_NAME;
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($page_title) ?></title>
<link rel="icon" type="image/png" href="assets/img/PSL.png">
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/modal.css">
<style>
*{box-sizing:border-box}
body{
    margin:0;min-height:100vh;display:grid;place-items:center;
    padding:25px;background:#faf6f8;color:#2b1822;
    font-family:'DM Sans',sans-serif
}
.card{
    width:min(100%,430px);background:white;padding:38px;
    border-radius:20px;box-shadow:0 15px 50px rgba(43,24,34,.09)
}
.logo{width:78px;height:78px;object-fit:contain;display:block;margin-bottom:22px}
.eyebrow{font-size:11px;letter-spacing:.18em;color:#916176;font-weight:700}
h1{font:600 42px/1.05 'Cormorant Garamond',serif;margin:12px 0}
.sub{font-size:14px;line-height:1.7;color:#897780;margin-bottom:25px}
.field{margin-bottom:18px}
label{display:block;font-size:13px;font-weight:600;margin-bottom:8px}
input{
    width:100%;height:52px;padding:0 14px;border:1px solid #eadfe5;
    border-radius:10px;font:14px 'DM Sans',sans-serif;outline:none
}
input:focus{border-color:#916176;box-shadow:0 0 0 3px #f5e4ea}
button{
    width:100%;height:52px;border:0;border-radius:10px;
    background:#2b1822;color:white;font:600 14px 'DM Sans',sans-serif;
    cursor:pointer;margin-top:8px
}
button:hover{background:#6e4358}
.alert{padding:12px;border-radius:9px;margin-bottom:18px;font-size:13px}
.alert.error{background:#fbeef0;color:#a23b4d}
.alert.success{background:#eef7f1;color:#3f7a5a}
.links{text-align:center;margin-top:22px;font-size:13px;line-height:2}
a{color:#6e4358;font-weight:600;text-decoration:none}
</style>
</head>
<body>
<main class="card">
    <img class="logo" src="assets/img/PSL.png" alt="Precious Satin Bouquet">

    <div class="eyebrow">WELCOME BACK</div>
    <h1>Sign in to your account.</h1>
    <p class="sub">Enter your email address or username to continue shopping and manage your orders.</p>

    <?php if ($flash): ?>
        <div class="alert <?= e($flash[0]) ?>" role="alert" data-modal-notice>
            <?= e($flash[1]) ?>
        </div>
    <?php endif; ?>

    <form method="post" action="login_action.php" autocomplete="on">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

        <div class="field">
            <label for="identifier">Email address or username</label>
            <input
                id="identifier"
                type="text"
                name="identifier"
                required
                autofocus
                autocomplete="username"
                placeholder="Enter your email or username">
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input
                id="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Enter your password">
        </div>

        <button type="submit">Sign in</button>
    </form>

    <div class="links">
        <a href="forgot_password.php">Forgot password?</a>
        <br>
        Don't have an account? <a href="register.php">Create an account</a>
        <br>
        <a href="index.php">← Back to storefront</a>
    </div>
</main>
<script src="assets/modal.js?v=<?= (int)@filemtime(__DIR__ . '/assets/modal.js') ?>"></script>
</body>
</html>
