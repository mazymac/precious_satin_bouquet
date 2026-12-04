<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/google_password_reset_oauth.php';

if (user()) redirect('profile.php');

if (isset($_GET['code']) || isset($_GET['error'])) {
    $identity = google_password_reset_identity('customer');
    if (empty($identity['email'])) {
        flash('error', $identity['error'] ?? 'Google verification failed. Please try again.');
        redirect('forgot_password.php');
    }

    $st = $conn->prepare('SELECT id FROM users WHERE LOWER(email)=? LIMIT 1');
    if (!$st) {
        error_log('Google customer reset account lookup failed: ' . $conn->error);
        http_response_code(500);
        exit('Unable to verify the account right now.');
    }
    $st->bind_param('s', $identity['email']);
    if (!$st->execute()) {
        error_log('Google customer reset account lookup failed: ' . $st->error);
        http_response_code(500);
        exit('Unable to verify the account right now.');
    }
    $account = $st->get_result()->fetch_assoc();
    $st->close();

    if (!$account) {
        flash('error', 'That verified Google email does not match a customer account.');
        redirect('forgot_password.php');
    }

    session_regenerate_id(true);
    unset(
        $_SESSION['password_reset_id'],
        $_SESSION['password_reset_user_id'],
        $_SESSION['password_reset_verified'],
        $_SESSION['password_reset_email']
    );
    $_SESSION['password_reset_google_user_id'] = (int)$account['id'];
    $_SESSION['password_reset_google_verified'] = true;
    $_SESSION['password_reset_google_expires'] = time() + 600;
    redirect('reset_password.php');
}

google_password_reset_start('customer');
