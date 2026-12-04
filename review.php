<?php
require_once 'config.php';
require_login();

$orderId = (int)($_GET['order_id'] ?? 0);
$uid = (int)user()['id'];

if ($orderId <= 0) {
    redirect('orders.php');
}

$stmt = $conn->prepare('SELECT * FROM orders WHERE id=? AND user_id=? AND order_status=\'Delivered\' AND received_at IS NOT NULL LIMIT 1');
$stmt->bind_param('ii', $orderId, $uid);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    flash('error', 'Please confirm that the order was received before writing a review.');
    redirect('orders.php');
}

$stmt = $conn->prepare(
    'SELECT oi.product_id, oi.product_name, oi.quantity, oi.customization, p.image
     FROM order_items oi
     LEFT JOIN products p ON p.id=oi.product_id
     WHERE oi.order_id=?
     ORDER BY oi.id ASC'
);
$stmt->bind_param('i', $orderId);
$stmt->execute();
$itemsResult = $stmt->get_result();
$items = [];
while ($row = $itemsResult->fetch_assoc()) $items[] = $row;
$stmt->close();

$existing = [];
$stmt = $conn->prepare(
    'SELECT r.id, r.product_id, r.rating, r.review, r.created_at, ri.file_path
     FROM reviews r
     LEFT JOIN review_images ri ON ri.review_id=r.id
     WHERE r.order_id=? AND r.user_id=?
     ORDER BY r.id, ri.id'
);
$stmt->bind_param('ii', $orderId, $uid);
$stmt->execute();
$r = $stmt->get_result();
while ($row = $r->fetch_assoc()) {
    $productId = (int)$row['product_id'];
    if (!isset($existing[$productId])) {
        $existing[$productId] = $row;
        $existing[$productId]['photos'] = [];
    }
    if (!empty($row['file_path'])) {
        $existing[$productId]['photos'][] = (string)$row['file_path'];
    }
}
$stmt->close();

$page_title = 'Write a Review · ' . SHOP_NAME;
require 'header.php';
?>

<style>
.review-page{max-width:1080px;margin:0 auto;padding:10px 0 70px}.review-hero{margin-bottom:28px}.review-order-card{background:#fff;border:1px solid #eadfe5;border-radius:24px;padding:24px;margin-bottom:18px;box-shadow:0 12px 35px rgba(70,48,61,.05)}.review-order-head{display:flex;justify-content:space-between;gap:20px;align-items:flex-start;padding-bottom:18px;border-bottom:1px solid #f0e8ec}.review-order-no{font:700 30px/1 'Cormorant Garamond',Georgia,serif;color:#3a2531}.review-product{display:grid;grid-template-columns:150px minmax(0,1fr);gap:24px;padding-top:22px}.review-product-image{width:150px;height:150px;object-fit:cover;border-radius:16px;background:#f7f1f3}.review-product h2{margin:0 0 6px;font:600 29px/1.05 'Cormorant Garamond',Georgia,serif;color:#3a2531}.review-product-meta{color:#8d7e86;font-size:12px;margin-bottom:16px}.star-row{display:flex;flex-direction:row-reverse;justify-content:flex-end;width:max-content;gap:3px;margin:7px 0 14px}.star-row input{position:absolute;opacity:0;pointer-events:none}.star-row label{font-size:30px;line-height:1;color:#d9cbd1;cursor:pointer;transition:color .15s}.star-row label:hover,.star-row label:hover~label,.star-row input:checked~label{color:#a66d83}.review-form textarea{min-height:130px;width:100%;box-sizing:border-box;resize:vertical}.review-upload{margin-top:15px}.review-upload input{width:100%}.review-upload .help{margin-top:6px;color:#8d7e86;font-size:11px}.review-submit{margin-top:16px}.review-complete{padding:20px;border:1px solid #d9e7dc;background:#f6fbf7;border-radius:16px;color:#42624a}.review-gallery{display:flex;gap:8px;flex-wrap:wrap;margin-top:14px}.review-gallery img{width:72px;height:72px;object-fit:cover;border-radius:9px}.review-actions{margin-top:24px;display:flex;gap:9px;flex-wrap:wrap}@media(max-width:650px){.review-product{grid-template-columns:1fr}.review-product-image{width:100%;height:260px}.review-order-head{flex-direction:column}}
</style>

<div class="review-page">
    <div class="review-hero section-head">
        <div>
            <div class="eyebrow">A MOMENT WORTH KEEPING</div>
            <h2>Share your experience</h2>
            <p class="muted">Thank you for confirming Order <?= e($order['order_no']) ?>. Reviewing is optional. If you choose to submit, a star rating is required; comments and photos are optional.</p>
        </div>
        <a class="btn secondary" href="orders.php">Skip review · My Orders</a>
    </div>

    <div class="review-order-card">
        <div class="review-order-head">
            <div>
                <div class="review-order-no"><?= e($order['order_no']) ?></div>
                <div class="muted" style="margin-top:5px">Delivered · Received <?= e(date('M d, Y · h:i A', strtotime($order['received_at']))) ?></div>
            </div>
            <span class="status">Received</span>
        </div>

        <?php if (!$items): ?>
            <p class="muted" style="margin-top:20px">No reviewable products were found for this order.</p>
        <?php endif; ?>

        <?php foreach ($items as $item): ?>
            <?php
            $productId = (int)$item['product_id'];
            $done = $existing[$productId] ?? null;
            $img = image_url($item['image'] ?? '', 'assets/img/PS.jpg');
            ?>
            <div class="review-product">
                <img class="review-product-image" src="<?= e($img) ?>" alt="<?= e($item['product_name']) ?>">

                <div>
                    <h2><?= e($item['product_name']) ?></h2>
                    <div class="review-product-meta">Quantity: <?= (int)$item['quantity'] ?></div>

                    <?php if ($done): ?>
                        <div class="review-complete">
                            <strong>Your review has been submitted.</strong>
                            <div style="margin-top:7px;letter-spacing:2px;color:#a66d83"><?= str_repeat('★', (int)$done['rating']) . str_repeat('☆', 5-(int)$done['rating']) ?></div>
                            <?php if (trim((string)$done['review']) !== ''): ?>
                                <p style="margin:8px 0 0;line-height:1.6"><?= nl2br(e($done['review'])) ?></p>
                            <?php else: ?>
                                <p style="margin:8px 0 0;line-height:1.6">Your star rating was submitted without a written comment.</p>
                            <?php endif; ?>
                            <?php if (!empty($done['photos'])): ?>
                                <div class="review-gallery">
                                    <?php foreach ($done['photos'] as $photo): ?>
                                        <img src="<?= e($photo) ?>" alt="Photo attached to your review">
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <form class="review-form" method="post" action="review_submit.php" enctype="multipart/form-data">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="order_id" value="<?= $orderId ?>">
                            <input type="hidden" name="product_id" value="<?= $productId ?>">

                            <label><strong>Your rating <span aria-hidden="true">*</span></strong></label>
                            <div class="star-row" aria-label="Choose a rating from 1 to 5 stars">
                                <?php for ($star=5; $star>=1; $star--): ?>
                                    <input id="star-<?= $productId ?>-<?= $star ?>" type="radio" name="rating" value="<?= $star ?>" <?= $star===5 ? 'required' : '' ?>>
                                    <label for="star-<?= $productId ?>-<?= $star ?>" title="<?= $star ?> stars">★</label>
                                <?php endfor; ?>
                            </div>

                            <div class="field">
                                <label for="review-<?= $productId ?>">Comment <span class="muted">(optional)</span></label>
                                <textarea id="review-<?= $productId ?>" name="review" maxlength="2000" placeholder="Tell us what you loved about your bouquet..."></textarea>
                            </div>

                            <div class="field review-upload">
                                <label for="photos-<?= $productId ?>">Add photos <span class="muted">(optional)</span></label>
                                <input id="photos-<?= $productId ?>" type="file" name="photos[]" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple>
                                <div class="help">Up to 5 photos · JPG, PNG, or WebP · maximum 2 MB each.</div>
                            </div>

                            <button class="btn review-submit" type="submit">Publish Review ↗</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require 'footer.php'; ?>
