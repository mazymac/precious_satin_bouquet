<?php
require_once 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('orders.php');
}

verify_csrf();

$orderId = (int)($_POST['id'] ?? 0);
$uid = (int)user()['id'];

if ($orderId <= 0) {
    flash('error', 'Invalid order.');
    redirect('orders.php');
}

$stmt = $conn->prepare('SELECT id, order_no, order_status, received_at FROM orders WHERE id=? AND user_id=? LIMIT 1');
$stmt->bind_param('ii', $orderId, $uid);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    flash('error', 'Order not found.');
    redirect('orders.php');
}

if ($order['order_status'] !== 'Delivered') {
    flash('error', 'You can only confirm an order after the Admin marks it as Delivered.');
    redirect('orders.php');
}

if (!empty($order['received_at'])) {
    flash('success', 'You have already confirmed that this order was received.');
    redirect('orders.php');
}

$stmt = $conn->prepare('UPDATE orders SET received_at=NOW() WHERE id=? AND user_id=? AND order_status=\'Delivered\' AND received_at IS NULL');
$stmt->bind_param('ii', $orderId, $uid);
$stmt->execute();
$updated = $stmt->affected_rows > 0;
$stmt->close();

if (!$updated) {
    flash('error', 'The order could not be confirmed. Please refresh and try again.');
    redirect('orders.php');
}

notify_user($uid, 'Order Received', 'Thank you for confirming that Order ' . $order['order_no'] . ' was received. Leaving a review is optional.', 'review.php?order_id=' . $orderId);

$_SESSION['review_prompt_order_id'] = $orderId;
flash('success', 'Order received! Thank you. Leaving a review is optional.');
redirect('orders.php');
