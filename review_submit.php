<?php
require_once 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('orders.php');
verify_csrf();

$uid = (int)user()['id'];
$orderId = (int)($_POST['order_id'] ?? 0);
$productId = (int)($_POST['product_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 0);
$review = trim((string)($_POST['review'] ?? ''));
$returnToOrders = ($_POST['return_to'] ?? '') === 'orders';
$returnToReviewFlow = static function () use ($returnToOrders, $orderId): void {
    if ($returnToOrders) {
        $_SESSION['review_prompt_order_id'] = $orderId;
        redirect('orders.php');
    }
    redirect('review.php?order_id=' . $orderId);
};

if ($orderId <= 0 || $productId <= 0) {
    flash('error', 'Invalid review request.');
    redirect('orders.php');
}
if ($rating < 1 || $rating > 5) {
    flash('error', 'Please choose a rating from 1 to 5 stars.');
    $returnToReviewFlow();
}
if (strlen($review) > 2000) {
    flash('error', 'Your comment must be 2000 characters or fewer.');
    $returnToReviewFlow();
}

$stmt = $conn->prepare(
    'SELECT o.id, o.order_no
     FROM orders o
     JOIN order_items oi ON oi.order_id=o.id AND oi.product_id=?
     WHERE o.id=? AND o.user_id=? AND o.order_status=\'Delivered\' AND o.received_at IS NOT NULL
     LIMIT 1'
);
$stmt->bind_param('iii', $productId, $orderId, $uid);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    flash('error', 'You can only review products from an order you have received.');
    redirect('orders.php');
}

$stmt = $conn->prepare('SELECT id FROM reviews WHERE order_id=? AND product_id=? AND user_id=? LIMIT 1');
$stmt->bind_param('iii', $orderId, $productId, $uid);
$stmt->execute();
$already = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($already) {
    flash('success', 'You have already reviewed this product.');
    $returnToReviewFlow();
}

$conn->begin_transaction();

try {
    $stmt = $conn->prepare('INSERT INTO reviews(user_id,order_id,product_id,rating,review) VALUES(?,?,?,?,?)');
    $stmt->bind_param('iiiis', $uid, $orderId, $productId, $rating, $review);
    if (!$stmt->execute()) throw new RuntimeException('Unable to save your review.');
    $reviewId = (int)$stmt->insert_id;
    $stmt->close();

    $files = $_FILES['photos'] ?? null;
    if ($files && isset($files['name']) && is_array($files['name'])) {
        if (count($files['name']) > 5) {
            throw new RuntimeException('You can upload up to 5 review photos.');
        }
        $count = count($files['name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];
        $uploadDir = __DIR__ . '/uploads/reviews';
        $uploadWeb = 'uploads/reviews/';
        $finfo = null;

        for ($i=0; $i<$count; $i++) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            if (($files['error'][$i] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('One of the selected photos could not be uploaded.');
            $size = (int)($files['size'][$i] ?? 0);
            if ($size <= 0 || $size > MAX_UPLOAD_BYTES) throw new RuntimeException('Each review photo must be 2 MB or smaller.');
            $tmp = $files['tmp_name'][$i] ?? '';
            if (!is_uploaded_file($tmp)) throw new RuntimeException('Invalid review photo upload.');
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                throw new RuntimeException('Unable to prepare the review photo folder.');
            }
            if (!$finfo) $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmp);
            if (!isset($allowed[$mime])) throw new RuntimeException('Review photos must be JPG, PNG, or WebP.');

            $filename = 'review_' . $reviewId . '_' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
            $destination = $uploadDir . '/' . $filename;
            if (!move_uploaded_file($tmp, $destination)) throw new RuntimeException('Unable to save one of the review photos.');

            $original = basename((string)$files['name'][$i]);
            $path = $uploadWeb . $filename;
            $img = $conn->prepare('INSERT INTO review_images(review_id,file_path,original_name,mime_type,file_size) VALUES(?,?,?,?,?)');
            $img->bind_param('isssi', $reviewId, $path, $original, $mime, $size);
            if (!$img->execute()) throw new RuntimeException('Unable to record a review photo.');
            $img->close();
        }
    }

    $conn->commit();
    notify_user($uid, 'Review Published', 'Thank you for reviewing ' . $order['order_no'] . '. Your review is now visible on Precious Satin Bouquet.', 'index.php');
    flash('success', 'Your review has been published and is now visible on the homepage.');
    $returnToReviewFlow();
} catch (Throwable $e) {
    $conn->rollback();
    error_log('Review submission error: ' . $e->getMessage());
    flash('error', $e->getMessage());
    $returnToReviewFlow();
}
