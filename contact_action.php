<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('contact.php');
verify_csrf();

$name = trim($_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$subject = trim($_POST['subject'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $message === '') {
    flash('error', 'Please complete the contact form.');
    redirect('contact.php');
}

if (mb_strlen($name) > 120 || mb_strlen($subject) > 180 || mb_strlen($message) > 5000) {
    flash('error', 'Please keep the form fields within the allowed length.');
    redirect('contact.php');
}

if (user()) {
    $uid = (int)user()['id'];
    $stmt = $conn->prepare(
        "INSERT INTO messages(user_id,name,email,subject,message,status)
         VALUES(?,?,?,?,?,'New')"
    );
    $stmt->bind_param('issss', $uid, $name, $email, $subject, $message);
} else {
    $stmt = $conn->prepare(
        "INSERT INTO messages(name,email,subject,message,status)
         VALUES(?,?,?,?, 'New')"
    );
    $stmt->bind_param('ssss', $name, $email, $subject, $message);
}

if (!$stmt->execute()) {
    error_log('Contact message error: ' . $conn->error);
    $stmt->close();
    flash('error', 'Your message could not be sent. Please try again.');
    redirect('contact.php');
}

$messageId = $conn->insert_id;
$stmt->close();

flash('success', 'Message sent successfully.');
redirect(user() ? 'messages.php?id=' . $messageId : 'contact.php');
