<?php
require_once 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('orders.php');
}

verify_csrf();

$orderId = (int)($_POST['order_id'] ?? 0);
$uid = (int)user()['id'];
$reference = trim($_POST['reference'] ?? '');

if ($orderId <= 0 || $reference === '' || strlen($reference) > 80) {
    flash('error', 'Please provide a valid GCash reference number.');
    redirect($orderId > 0 ? 'gcash.php?id=' . $orderId : 'orders.php');
}

if (!isset($_FILES['proof']) || $_FILES['proof']['error'] !== UPLOAD_ERR_OK) {
    flash('error', 'Please upload your GCash payment proof.');
    redirect('gcash.php?id=' . $orderId);
}

$file = $_FILES['proof'];

if ((int)$file['size'] > MAX_UPLOAD_BYTES) {
    flash('error', 'Payment proof must not exceed 2 MB.');
    redirect('gcash.php?id=' . $orderId);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
$allowed = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
    flash('error', 'Payment proof must be a valid JPG, PNG, or WebP image.');
    redirect('gcash.php?id=' . $orderId);
}

$uploadDir = __DIR__ . '/uploads/gcash/';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    flash('error', 'The payment upload folder is unavailable.');
    redirect('gcash.php?id=' . $orderId);
}

$filename = 'gcash_' . $uid . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
$destination = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $destination)) {
    flash('error', 'The payment proof could not be saved.');
    redirect('gcash.php?id=' . $orderId);
}

$relativePath = 'uploads/gcash/' . $filename;

$conn->begin_transaction();

try {
    $stmt = $conn->prepare(
        "SELECT id, order_no, payment_status, order_status
         FROM orders
         WHERE id=? AND user_id=? AND payment_method='GCash'
         FOR UPDATE"
    );
    $stmt->bind_param('ii', $orderId, $uid);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$order) {
        throw new RuntimeException('Order not found.');
    }

    if ($order['order_status'] !== 'Pending Approval') {
        throw new RuntimeException('This order can no longer accept a new GCash payment proof.');
    }

    if ($order['payment_status'] === 'Paid') {
        throw new RuntimeException('This GCash payment has already been verified.');
    }

    $update = $conn->prepare(
        "UPDATE orders
         SET gcash_reference=?,
             gcash_proof=?,
             payment_status='Pending Verification',
             payment_rejection_reason='',
             payment_verified_at=NULL,
             payment_verified_by=NULL
         WHERE id=? AND user_id=?"
    );
    $update->bind_param('ssii', $reference, $relativePath, $orderId, $uid);
    if (!$update->execute() || $update->affected_rows < 1) {
        throw new RuntimeException('The payment proof could not be submitted.');
    }
    $update->close();

    notify_user(
        $uid,
        'GCash proof submitted',
        'Your GCash proof for ' . $order['order_no'] . ' is now waiting for verification.',
        'order.php?id=' . $orderId
    );

    $conn->commit();

    flash('success', 'Your GCash proof has been submitted. Please wait for payment verification.');
    redirect('order.php?id=' . $orderId);
} catch (Throwable $e) {
    $conn->rollback();
    @unlink($destination);
    error_log('GCash submission error: ' . $e->getMessage());
    flash('error', $e->getMessage());
    redirect('gcash.php?id=' . $orderId);
}
