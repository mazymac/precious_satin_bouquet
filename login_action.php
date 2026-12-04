
<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/totp.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

verify_csrf();

$identifier = trim($_POST['identifier'] ?? '');
$password = $_POST['password'] ?? '';

if ($identifier === '' || $password === '') {
    flash('error', 'Email/username and password are required.');
    redirect('login.php');
}

$st = $conn->prepare(
    'SELECT id, full_name, username, email, password_hash
     FROM users
     WHERE email=? OR username=?
     LIMIT 1'
);

if (!$st) {
    error_log('Customer login query failed: ' . $conn->error);
    http_response_code(500);
    exit('Unable to process your login right now. Please try again later.');
}

$st->bind_param('ss', $identifier, $identifier);
$st->execute();

$customer = $st->get_result()->fetch_assoc();
$st->close();

if (!$customer || !password_verify($password, $customer['password_hash'])) {
    flash('error', 'Invalid email/username or password.');
    redirect('login.php');
}

// Password verified. Continue to mandatory customer two-step verification.
unset(
    $_SESSION['user'],
    $_SESSION['pending_2fa'],
    $_SESSION['twofa_setup_secret']
);

session_regenerate_id(true);

twofa_start('user', (int)$customer['id']);

redirect('twofa.php');
