<?php

require_once 'config.php';

$id = (int)($_GET['id'] ?? 0);


$st = $conn->prepare(
    'SELECT *
     FROM products
     WHERE id = ?
     AND active = 1'
);

$st->bind_param(
    'i',
    $id
);

$st->execute();

$p = $st
    ->get_result()
    ->fetch_assoc();


if (!$p) {
    redirect('shop.php');
}

$ratingStmt = $conn->prepare(
    'SELECT COUNT(*) AS review_count, COALESCE(ROUND(AVG(rating), 1), 0) AS avg_rating
     FROM reviews
     WHERE product_id=?'
);
if (!$ratingStmt) {
    error_log('Unable to prepare product rating summary.');
    http_response_code(500);
    exit('Unable to load product ratings.');
}
$ratingStmt->bind_param('i', $id);
$ratingStmt->execute();
$ratingSummary = $ratingStmt->get_result()->fetch_assoc() ?: ['review_count' => 0, 'avg_rating' => 0];
$ratingStmt->close();

$reviewStmt = $conn->prepare(
    'SELECT r.id, r.rating, r.review, r.created_at, u.full_name, ri.file_path
     FROM reviews r
     JOIN users u ON u.id=r.user_id
     LEFT JOIN review_images ri ON ri.review_id=r.id
     WHERE r.product_id=?
     ORDER BY r.created_at DESC, r.id DESC, ri.id ASC'
);
if (!$reviewStmt) {
    error_log('Unable to prepare product reviews.');
    http_response_code(500);
    exit('Unable to load product reviews.');
}
$reviewStmt->bind_param('i', $id);
$reviewStmt->execute();
$reviewResult = $reviewStmt->get_result();
$productReviews = [];
while ($reviewRow = $reviewResult->fetch_assoc()) {
    $reviewId = (int)$reviewRow['id'];
    if (!isset($productReviews[$reviewId])) {
        $productReviews[$reviewId] = [
            'rating' => (int)$reviewRow['rating'],
            'review' => (string)$reviewRow['review'],
            'created_at' => (string)$reviewRow['created_at'],
            'full_name' => (string)$reviewRow['full_name'],
            'photos' => [],
        ];
    }
    if (!empty($reviewRow['file_path'])) {
        $productReviews[$reviewId]['photos'][] = (string)$reviewRow['file_path'];
    }
}
$reviewStmt->close();

$averageRating = (float)$ratingSummary['avg_rating'];
$ratingPercent = (int)round($averageRating * 20);

$page_title =
    $p['name'] .
    ' · ' .
    SHOP_NAME;


require 'header.php';


$productImage = product_image_url($p['image'] ?? '');

/*
 * Satin Bouquet and Glitter are priced by the flowers the customer
 * picks on the customize page, so no price (and no quick "Add to cart")
 * is shown for them.
 */
$isCustomPriced = in_array(
    trim((string) ($p['category'] ?? '')),
    ['Satin Bouquet', 'Glitter'],
    true
);

?>

<div class="checkout-grid">


    <!-- PRODUCT PHOTO -->

    <div>

        <div
            class="card"
            style="
                border-radius:28px;
                overflow:hidden;
            "
        >

            <img
                class="product-img"
                src="<?= e($productImage) ?>"
                alt="<?= e($p['name']) ?>"
            >

        </div>

    </div>



    <!-- PRODUCT INFORMATION -->

    <div
        class="form-card"
        style="margin:0;"
    >

        <div class="eyebrow">
            <?= e(strtoupper($p['category'] ?? 'SATIN BOUQUET')) ?>
        </div>


        <h1
            style="
                font:700 56px 'Cormorant Garamond', serif;
                margin:10px 0;
            "
        >
            <?= e($p['name']) ?>
        </h1>

        <?php if (!$isCustomPriced): ?>
            <div class="price">
                <?= money($p['price']) ?>
            </div>
        <?php endif; ?>


        <?php if (!empty($p['description'])): ?>

            <p class="muted">
                <?= e($p['description']) ?>
            </p>

        <?php endif; ?>


        <div class="reference-note">
            <div>
                <strong>Lovely note</strong>
                Product photos are provided for inspiration. As each bouquet is handcrafted, the finished design may vary slightly. You can personalize your bouquet or request a custom design.
            </div>
        </div>


        <p>

            Stock:

            <strong>
                <?= (int)$p['stock'] ?>
            </strong>

        </p>


        <div class="actions">


            <a
                class="btn"
                href="customize.php?id=<?= (int)$p['id'] ?>"
            >
                Personalize bouquet
            </a>


            <?php if (!$isCustomPriced): ?>
            <form
                method="post"
                action="cart_action.php"
                style="margin:0;"
            >

                <input
                    type="hidden"
                    name="csrf"
                    value="<?= e(csrf_token()) ?>"
                >


                <input
                    type="hidden"
                    name="action"
                    value="add"
                >


                <input
                    type="hidden"
                    name="product_id"
                    value="<?= (int)$p['id'] ?>"
                >


                <input
                    type="hidden"
                    name="quantity"
                    value="1"
                >


                <button
                    class="btn secondary"
                    type="submit"
                    <?= ((int)$p['stock'] <= 0)
                        ? 'disabled'
                        : ''
                    ?>
                >

                    <?= ((int)$p['stock'] <= 0)
                        ? 'Out of stock'
                        : 'Add to cart'
                    ?>

                </button>

            </form>
            <?php endif; ?>


        </div>

    </div>

</div>

<section class="product-rating-section">
    <details class="product-rating-details">
        <summary>
            <span>
                <strong>Customer reviews</strong>
                <?php if ((int)$ratingSummary['review_count'] > 0): ?>
                    <span class="product-rating-score"><?= number_format($averageRating, 1) ?> / 5</span>
                    <span class="product-rating-summary-stars" style="--rating-fill:<?= $ratingPercent ?>%" aria-label="<?= number_format($averageRating, 1) ?> out of 5 stars"></span>
                    <small><?= $ratingPercent ?>% rating score · <?= (int)$ratingSummary['review_count'] ?> rating<?= (int)$ratingSummary['review_count'] === 1 ? '' : 's' ?></small>
                <?php else: ?>
                    <small>No ratings yet</small>
                <?php endif; ?>
            </span>
            <span class="product-rating-toggle"><span class="closed-label">Click to see all reviews</span><span class="open-label">Hide reviews</span> <span aria-hidden="true">⌄</span></span>
        </summary>
        <div class="product-rating-list">
            <?php if (!$productReviews): ?>
                <p class="muted">No customer reviews yet. Be the first to share your experience.</p>
            <?php else: ?>
                <?php foreach ($productReviews as $productReview): ?>
                    <?php $stars = max(1, min(5, (int)$productReview['rating'])); ?>
                    <article class="product-rating-review">
                        <div class="product-rating-review-head">
                            <span class="product-rating-stars" aria-label="<?= $stars ?> out of 5 stars"><?= str_repeat('★', $stars) . str_repeat('☆', 5 - $stars) ?></span>
                            <strong><?= $stars ?> / 5</strong>
                            <time datetime="<?= e(date('c', strtotime($productReview['created_at']))) ?>"><?= e(date('M d, Y', strtotime($productReview['created_at']))) ?></time>
                        </div>
                        <div class="product-rating-reviewer"><?= e($productReview['full_name']) ?></div>
                        <?php if (trim($productReview['review']) !== ''): ?>
                            <p><?= nl2br(e($productReview['review'])) ?></p>
                        <?php else: ?>
                            <p class="muted">Rated this bouquet without a written comment.</p>
                        <?php endif; ?>
                        <?php if ($productReview['photos']): ?>
                            <div class="product-rating-photos">
                                <?php foreach ($productReview['photos'] as $photo): ?>
                                    <img src="<?= e($photo) ?>" alt="Customer photo from a review">
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </details>
</section>

<style>
.product-rating-section{margin:28px 0 52px}
.product-rating-details{overflow:hidden;border:1px solid #eadfe5;border-radius:18px;background:#fff;box-shadow:0 12px 35px rgba(70,48,61,.05)}
.product-rating-details summary{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:20px 24px;cursor:pointer;list-style:none}
.product-rating-details summary::-webkit-details-marker{display:none}
.product-rating-details summary>span:first-child{display:grid;grid-template-columns:auto auto auto;align-items:center;gap:4px 12px}
.product-rating-details summary strong{grid-column:1/-1;color:#3a2531;font:600 25px 'Cormorant Garamond',Georgia,serif}
.product-rating-score{color:#3a2531;font-size:19px;font-weight:700}
.product-rating-stars{color:#a66d83;letter-spacing:2px;white-space:nowrap}
.product-rating-summary-stars{position:relative;display:inline-block;color:#d9cbd1;letter-spacing:2px;white-space:nowrap}
.product-rating-summary-stars::before{content:"★★★★★"}
.product-rating-summary-stars::after{position:absolute;inset:0 auto 0 0;width:var(--rating-fill);overflow:hidden;color:#a66d83;content:"★★★★★";white-space:nowrap}
.product-rating-details summary small{grid-column:1/-1;color:#8d7e86;font-size:11px}
.product-rating-toggle{color:#8a2b5c;font-size:12px;font-weight:700;white-space:nowrap}
.product-rating-toggle .open-label{display:none}
.product-rating-details[open] .product-rating-toggle .closed-label{display:none}
.product-rating-details[open] .product-rating-toggle .open-label{display:inline}
.product-rating-list{padding:0 24px 12px}
.product-rating-review{padding:16px 0;border-top:1px solid #f0e8ec}
.product-rating-review-head{display:flex;align-items:center;gap:10px}
.product-rating-review-head strong{font-size:12px;color:#40373d}
.product-rating-review-head time{margin-left:auto;color:#8d7e86;font-size:11px}
.product-rating-reviewer{margin-top:7px;color:#40373d;font-size:12px;font-weight:700}
.product-rating-review p{margin:7px 0 0;color:#66535d;font-size:13px;line-height:1.6}
.product-rating-photos{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
.product-rating-photos img{width:72px;height:72px;object-fit:cover;border-radius:9px}
@media(max-width:600px){.product-rating-details summary{align-items:flex-start;flex-direction:column;padding:17px}.product-rating-details summary>span:first-child{grid-template-columns:auto auto;gap:5px 10px}.product-rating-list{padding:0 17px 8px}.product-rating-review-head{flex-wrap:wrap}.product-rating-review-head time{margin-left:0}}
</style>

<?php require 'footer.php'; ?>