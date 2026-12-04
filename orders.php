<?php

require_once 'config.php';
require_login();

$uid = (int) user()['id'];

$st = $conn->prepare(
    'SELECT orders.*,
            (SELECT GROUP_CONCAT(
                DISTINCT CONCAT(\'PSB\', LPAD(product_id, 2, \'0\'))
                ORDER BY product_id SEPARATOR \', \'
             )
             FROM order_items
             WHERE order_id = orders.id) AS product_codes
     FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC'
);

$st->bind_param('i', $uid);
$st->execute();

$rs = $st->get_result();

$reviewPromptOrderId = (int)($_SESSION['review_prompt_order_id'] ?? 0);
$reviewPromptOrderNo = '';
$reviewPromptProducts = [];
$reviewPromptReviews = [];
unset($_SESSION['review_prompt_order_id']);
if ($reviewPromptOrderId > 0) {
    $reviewPromptStmt = $conn->prepare(
        'SELECT order_no
         FROM orders
         WHERE id = ? AND user_id = ? AND order_status = \'Delivered\' AND received_at IS NOT NULL
         LIMIT 1'
    );
    $reviewPromptStmt->bind_param('ii', $reviewPromptOrderId, $uid);
    $reviewPromptStmt->execute();
    $reviewPromptOrder = $reviewPromptStmt->get_result()->fetch_assoc();
    $reviewPromptStmt->close();
    if ($reviewPromptOrder) {
        $reviewPromptOrderNo = (string)$reviewPromptOrder['order_no'];

        $reviewItemsStmt = $conn->prepare(
            'SELECT oi.product_id, oi.product_name, SUM(oi.quantity) AS quantity, p.image
             FROM order_items oi
             LEFT JOIN products p ON p.id=oi.product_id
             WHERE oi.order_id=?
             GROUP BY oi.product_id, oi.product_name, p.image
             ORDER BY MIN(oi.id)'
        );
        if (!$reviewItemsStmt) {
            http_response_code(500);
            exit('Unable to prepare review items.');
        }
        $reviewItemsStmt->bind_param('i', $reviewPromptOrderId);
        $reviewItemsStmt->execute();
        $reviewItemsResult = $reviewItemsStmt->get_result();
        while ($reviewItem = $reviewItemsResult->fetch_assoc()) {
            $reviewPromptProducts[] = $reviewItem;
        }
        $reviewItemsStmt->close();

        $reviewPromptStmt = $conn->prepare(
            'SELECT r.id, r.product_id, r.rating, r.review, ri.file_path
             FROM reviews r
             LEFT JOIN review_images ri ON ri.review_id=r.id
             WHERE r.order_id=? AND r.user_id=?
             ORDER BY r.id, ri.id'
        );
        if (!$reviewPromptStmt) {
            http_response_code(500);
            exit('Unable to prepare existing reviews.');
        }
        $reviewPromptStmt->bind_param('ii', $reviewPromptOrderId, $uid);
        $reviewPromptStmt->execute();
        $reviewPromptResult = $reviewPromptStmt->get_result();
        while ($reviewRow = $reviewPromptResult->fetch_assoc()) {
            $productId = (int)$reviewRow['product_id'];
            if (!isset($reviewPromptReviews[$productId])) {
                $reviewPromptReviews[$productId] = [
                    'rating' => (int)$reviewRow['rating'],
                    'review' => (string)$reviewRow['review'],
                    'photos' => [],
                ];
            }
            if (!empty($reviewRow['file_path'])) {
                $reviewPromptReviews[$productId]['photos'][] = (string)$reviewRow['file_path'];
            }
        }
        $reviewPromptStmt->close();
    }
}

$page_title = 'My Orders · ' . SHOP_NAME;

require 'header.php';

?>

<style>
.customer-orders-page {
    max-width: 1100px;
    margin: 0 auto;
}

.customer-orders-hero {
    margin-bottom: 28px;
}

.customer-orders-hero h2 {
    margin-bottom: 6px;
}

.customer-order-card {
    background: #fff;
    border: 1px solid #eadfe5;
    border-radius: 22px;
    padding: 22px;
    margin-bottom: 18px;
    box-shadow: 0 12px 35px rgba(70,48,61,.06);
}

.customer-order-head {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    align-items: flex-start;
    margin-bottom: 18px;
}

.customer-order-number {
    font-family: 'Cormorant Garamond', serif;
    font-size: 27px;
    font-weight: 700;
}

.customer-order-product-ids {
    display: block;
    margin-top: 2px;
    color: #8d7e86;
    font: 600 12px 'DM Sans', sans-serif;
}

.customer-order-date {
    color: #8d7e86;
    font-size: 13px;
    margin-top: 4px;
}

.customer-order-info {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    margin-bottom: 18px;
}

.customer-order-info-box {
    padding: 13px;
    border-radius: 13px;
    background: #fcf8fa;
}

.customer-order-info-box small {
    display: block;
    color: #8d7e86;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .07em;
    font-weight: 800;
    margin-bottom: 4px;
}

.customer-order-info-box strong {
    color: #40373d;
}

.customer-mini-progress {
    display: flex;
    align-items: center;
    gap: 5px;
    margin: 18px 0;
}

.customer-mini-step {
    height: 7px;
    flex: 1;
    background: #eee6e9;
    border-radius: 999px;
}

.customer-mini-step.done {
    background: #a66d83;
}

.customer-order-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.review-received-modal {
    width: min(760px, calc(100% - 32px));
    max-height: calc(100dvh - 32px);
    overflow: auto;
}

.review-modal-intro {
    margin-bottom: 18px !important;
}

.review-modal-product {
    display: grid;
    grid-template-columns: 90px minmax(0, 1fr);
    gap: 16px;
    padding: 16px 0;
    border-top: 1px solid var(--line);
}

.review-modal-product-image {
    width: 90px;
    height: 90px;
    object-fit: cover;
    border-radius: 12px;
    background: var(--soft);
}

.review-modal-product h3 {
    margin: 0 0 4px;
    color: var(--ink);
    font: 600 22px/1.1 'Cormorant Garamond', Georgia, serif;
}

.review-modal-meta {
    margin: 0 0 10px !important;
    font-size: 11px !important;
}

.review-modal-stars {
    display: flex;
    flex-direction: row-reverse;
    justify-content: flex-end;
    width: max-content;
    gap: 3px;
    margin: 6px 0 12px;
}

.review-modal-stars input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.review-modal-stars label {
    color: #d9cbd1;
    cursor: pointer;
    font-size: 30px;
    line-height: 1;
}

.review-modal-stars label:hover,
.review-modal-stars label:hover ~ label,
.review-modal-stars input:checked ~ label {
    color: #a66d83;
}

.review-modal-stars input:focus-visible + label {
    outline: 2px solid #6e4358;
    outline-offset: 3px;
}

.review-modal-product textarea {
    box-sizing: border-box;
    width: 100%;
    min-height: 74px;
    resize: vertical;
}

.review-modal-upload {
    display: block;
    margin: 10px 0;
    font-size: 12px;
}

.review-modal-upload input {
    display: block;
    max-width: 100%;
    margin-top: 5px;
}

.review-modal-photos {
    display: flex;
    gap: 7px;
    flex-wrap: wrap;
    margin-top: 10px;
}

.review-modal-photos img {
    width: 54px;
    height: 54px;
    object-fit: cover;
    border-radius: 8px;
}

.review-modal-done {
    color: #a66d83;
    letter-spacing: 2px;
}

.review-modal-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 16px;
}

@media (max-width: 700px) {

    .customer-order-head {
        flex-direction: column;
    }

    .customer-order-info {
        grid-template-columns: 1fr;
    }

    .customer-mini-progress {
        gap: 3px;
    }

    .review-modal-product {
        grid-template-columns: 1fr;
    }

    .review-modal-product-image {
        width: 100%;
        height: 180px;
    }
}
</style>

<div class="customer-orders-page">

    <div class="customer-orders-hero section-head">

        <div>
            <div class="eyebrow">
                YOUR FLOWER JOURNEY
            </div>

            <h2>
                My Orders
            </h2>

            <p class="muted">
                Follow your bouquet from approval to delivery.
                Your order status updates when the shop owner moves it forward.
            </p>
        </div>

        <a class="btn" href="shop.php">
            Shop Flowers
        </a>

    </div>


    <?php if (!$rs->num_rows): ?>

        <div class="empty">
            <h2>No orders yet.</h2>

            <p class="muted">
                Your beautiful satin bouquet journey will appear here.
            </p>

            <a class="btn" href="shop.php">
                Start Browsing
            </a>
        </div>

    <?php else: ?>


        <?php while ($o = $rs->fetch_assoc()): ?>

            <?php

            $stages = [
                'Pending Approval',
                'Order Processing',
                'Preparing Bouquet',
                'Ready for Delivery',
                'Out for Delivery',
                'Delivered'
            ];

            $currentIndex = array_search(
                $o['order_status'],
                $stages,
                true
            );

            ?>

            <article class="customer-order-card">

                <div class="customer-order-head">

                    <div>

                        <div class="customer-order-number">
                            Order number: <?= e($o['order_no']) ?>
                            <small class="customer-order-product-ids">Product ID(s): <?= e($o['product_codes'] ?? 'Not available') ?></small>
                        </div>

                        <div class="customer-order-date">
                            <?= e(
                                date(
                                    'M d, Y · h:i A',
                                    strtotime($o['created_at'])
                                )
                            ) ?>
                        </div>

                    </div>


                    <span class="status">
                        <?= e($o['order_status']) ?>
                    </span>

                </div>


                <?php if ($o['order_status'] !== 'Cancelled by Customer'): ?>

                    <div class="customer-mini-progress">

                        <?php foreach ($stages as $index => $stage): ?>

                            <div
                                class="customer-mini-step
                                <?= $currentIndex !== false && $currentIndex >= $index
                                    ? 'done'
                                    : '' ?>"
                            ></div>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>


                <div class="customer-order-info">

                    <div class="customer-order-info-box">

                        <small>
                            Total
                        </small>

                        <strong>
                            <?= money($o['total']) ?>
                        </strong>

                    </div>

                    <div class="customer-order-info-box">

                        <small>
                            Payment
                        </small>

                        <strong>
                            <?= e($o['payment_method']) ?>
                        </strong>

                    </div>


                    <div class="customer-order-info-box">

                        <small>
                            Payment Status
                        </small>

                        <strong>
                            <?= e($o['payment_status']) ?>
                        </strong>

                    </div>

                    <?php if ($o['order_status'] === 'Delivered'): ?>
                        <div class="customer-order-info-box">
                            <small>Delivery Confirmation</small>
                            <strong>
                                <?= !empty($o['received_at']) ? 'Received' : 'Awaiting confirmation' ?>
                            </strong>
                        </div>
                    <?php endif; ?>

                </div>


                <div class="customer-order-actions">

                    <a
                        class="btn small"
                        href="order.php?id=<?= (int)$o['id'] ?>"
                    >
                        View Order &amp; Tracking
                    </a>


                    <?php if ($o['order_status'] === 'Delivered' && empty($o['received_at'])): ?>

                        <form
                            method="post"
                            action="order_received.php"
                            style="margin:0;"
                            data-confirm-modal
                            data-confirm-title="Confirm order received"
                            data-confirm-message="Confirm that you received this order?"
                            data-confirm-label="Confirm receipt"
                        >
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                            <button class="btn small" type="submit">
                                Order Received ✓
                            </button>
                        </form>

                    <?php elseif ($o['order_status'] === 'Delivered' && !empty($o['received_at'])): ?>

                        <a
                            class="btn small"
                            href="review.php?order_id=<?= (int)$o['id'] ?>"
                        >
                            Write a Review
                        </a>

                    <?php endif; ?>

                    <?php if ($o['order_status'] === 'Pending Approval' && !($o['payment_method'] === 'GCash' && $o['payment_status'] === 'Paid')): ?>

                        <form
                            method="post"
                            action="cancel_order.php"
                            data-confirm-modal
                            data-confirm-title="Cancel order"
                            data-confirm-message="Cancel this order? No stock has been deducted yet."
                            data-confirm-label="Cancel order"
                        >

                            <input
                                type="hidden"
                                name="csrf"
                                value="<?= e(csrf_token()) ?>"
                            >

                            <input
                                type="hidden"
                                name="id"
                                value="<?= (int)$o['id'] ?>"
                            >

                            <button
                                class="btn small secondary"
                                type="submit"
                            >
                                Cancel Order
                            </button>

                        </form>

                    <?php endif; ?>

                </div>

            </article>

        <?php endwhile; ?>

    <?php endif; ?>

</div>

<?php if ($reviewPromptOrderNo !== ''): ?>
    <dialog
        class="customer-confirm-modal review-received-modal"
        id="reviewPromptModal"
        aria-labelledby="reviewPromptTitle"
        aria-describedby="reviewPromptMessage"
    >
        <h2 id="reviewPromptTitle">Order received!</h2>
        <p class="review-modal-intro" id="reviewPromptMessage">
            Order <?= e($reviewPromptOrderNo) ?> is confirmed as received.
            Rate any item now, or close this window and review it later. A star rating is enough; comments and photos are optional.
        </p>
        <?php if (!$reviewPromptProducts): ?>
            <p>No products were found for this order.</p>
        <?php endif; ?>
        <?php foreach ($reviewPromptProducts as $reviewProduct): ?>
            <?php
            $reviewProductId = (int)$reviewProduct['product_id'];
            $completedReview = $reviewPromptReviews[$reviewProductId] ?? null;
            ?>
            <section class="review-modal-product">
                <img
                    class="review-modal-product-image"
                    src="<?= e(product_image_url($reviewProduct['image'] ?? '')) ?>"
                    alt="<?= e($reviewProduct['product_name']) ?>"
                >
                <div>
                    <h3><?= e($reviewProduct['product_name']) ?></h3>
                    <p class="review-modal-meta">Quantity: <?= (int)$reviewProduct['quantity'] ?></p>
                    <?php if ($completedReview): ?>
                        <div class="review-modal-done" aria-label="<?= (int)$completedReview['rating'] ?> out of 5 stars">
                            <?= str_repeat('★', (int)$completedReview['rating']) . str_repeat('☆', 5 - (int)$completedReview['rating']) ?>
                        </div>
                        <?php if ($completedReview['review'] !== ''): ?>
                            <p><?= nl2br(e($completedReview['review'])) ?></p>
                        <?php else: ?>
                            <p>Your star rating was submitted without a written comment.</p>
                        <?php endif; ?>
                        <?php if ($completedReview['photos']): ?>
                            <div class="review-modal-photos">
                                <?php foreach ($completedReview['photos'] as $photo): ?>
                                    <img src="<?= e($photo) ?>" alt="Photo attached to your review">
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <form method="post" action="review_submit.php" enctype="multipart/form-data">
                            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="order_id" value="<?= $reviewPromptOrderId ?>">
                            <input type="hidden" name="product_id" value="<?= $reviewProductId ?>">
                            <input type="hidden" name="return_to" value="orders">
                            <strong>Your rating <span aria-hidden="true">*</span></strong>
                            <div class="review-modal-stars" aria-label="Choose a rating from 1 to 5 stars">
                                <?php for ($star = 5; $star >= 1; $star--): ?>
                                    <input
                                        id="order-star-<?= $reviewProductId ?>-<?= $star ?>"
                                        type="radio"
                                        name="rating"
                                        value="<?= $star ?>"
                                        required
                                    >
                                    <label for="order-star-<?= $reviewProductId ?>-<?= $star ?>" title="<?= $star ?> stars">★</label>
                                <?php endfor; ?>
                            </div>
                            <label for="order-review-<?= $reviewProductId ?>">Comment <span class="muted">(optional)</span></label>
                            <textarea
                                id="order-review-<?= $reviewProductId ?>"
                                name="review"
                                maxlength="2000"
                                placeholder="Tell us what you thought of your bouquet..."
                            ></textarea>
                            <label class="review-modal-upload" for="order-photos-<?= $reviewProductId ?>">
                                Photos <span class="muted">(optional)</span>
                                <input
                                    id="order-photos-<?= $reviewProductId ?>"
                                    type="file"
                                    name="photos[]"
                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    multiple
                                >
                                <span class="muted">Up to 5 JPG, PNG, or WebP photos, maximum 2 MB each.</span>
                            </label>
                            <button class="btn small" type="submit">Submit rating</button>
                        </form>
                    <?php endif; ?>
                </div>
            </section>
        <?php endforeach; ?>
        <div class="review-modal-actions">
            <button type="button" class="btn secondary" id="reviewPromptDismiss">Done for now</button>
            <a class="btn secondary" href="review.php?order_id=<?= $reviewPromptOrderId ?>">Open full review page</a>
        </div>
    </dialog>
    <script>
        const reviewPromptModal = document.getElementById('reviewPromptModal');
        document.getElementById('reviewPromptDismiss').addEventListener('click', function () {
            reviewPromptModal.close();
        });
        reviewPromptModal.showModal();
    </script>
<?php endif; ?>

<?php require 'footer.php'; ?>