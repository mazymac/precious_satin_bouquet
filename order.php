<?php
require_once 'config.php';
require_login();

$id  = (int)($_GET['id'] ?? 0);
$uid = (int)user()['id'];

/*
|--------------------------------------------------------------------------
| LOAD ORDER
|--------------------------------------------------------------------------
*/
$st = $conn->prepare(
    'SELECT orders.*,
            (SELECT GROUP_CONCAT(
                DISTINCT CONCAT(\'PSB\', LPAD(product_id, 2, \'0\'))
                ORDER BY product_id SEPARATOR \', \'
             )
             FROM order_items
             WHERE order_id = orders.id) AS product_codes
     FROM orders
     WHERE id = ? AND user_id = ?'
);
$st->bind_param('ii', $id, $uid);
$st->execute();

$o = $st->get_result()->fetch_assoc();

if (!$o) {
    redirect('orders.php');
}

/*
|--------------------------------------------------------------------------
| LOAD ORDER ITEMS
|--------------------------------------------------------------------------
*/
$it = $conn->prepare(
    'SELECT * FROM order_items WHERE order_id = ?'
);
$it->bind_param('i', $id);
$it->execute();

$items = $it->get_result();

/*
|--------------------------------------------------------------------------
| FLOWER SHOP JOURNEY
|--------------------------------------------------------------------------
*/
$timeline = [
    'Pending Approval' => [
        'title' => 'Order Received',
        'description' => 'Your order has arrived safely at our flower shop and is waiting for owner approval.',
        'icon' => '♡'
    ],

    'Order Processing' => [
        'title' => 'Order Approved',
        'description' => 'Your order has been approved and our team is preparing everything you selected.',
        'icon' => '✦'
    ],

    'Preparing Bouquet' => [
        'title' => 'Creating Your Bouquet',
        'description' => 'Our flower team is carefully crafting your satin bouquet with love and attention to detail.',
        'icon' => '✿'
    ],

    'Ready for Delivery' => [
        'title' => 'Ready for Delivery',
        'description' => 'Your bouquet is finished, wrapped, and ready to begin its journey to you.',
        'icon' => '🎀'
    ],

    'Out for Delivery' => [
        'title' => 'On the Way',
        'description' => 'Your bouquet has left the shop and is making its way to your delivery address.',
        'icon' => '♡'
    ],

    'Delivered' => [
        'title' => 'Delivered With Love',
        'description' => 'Your bouquet has arrived. We hope it makes your special moment even more beautiful.',
        'icon' => '♥'
    ]
];

$keys = array_keys($timeline);

$current = array_search(
    $o['order_status'],
    $keys,
    true
);

if ($current === false) {
    $current = -1;
}

/*
|--------------------------------------------------------------------------
| STATUS MESSAGE
|--------------------------------------------------------------------------
*/
$statusMessages = [
    'Pending Approval' =>
        'Your bouquet order has been received and is waiting for approval.',

    'Order Processing' =>
        'Wonderful! Your order has been approved and is now being processed.',

    'Preparing Bouquet' =>
        'Your bouquet is being handcrafted especially for you.',

    'Ready for Delivery' =>
        'Your bouquet is complete and ready to leave our shop.',

    'Out for Delivery' =>
        'Your bouquet is on its way to your delivery address.',

    'Delivered' =>
        'Your beautiful bouquet has arrived. Thank you for choosing us.',

    'Cancelled by Customer' =>
        'This order was cancelled before approval.'
];

$currentMessage =
    $statusMessages[$o['order_status']]
    ?? 'Your order is currently being reviewed.';

$page_title = 'Order ' . $o['order_no'];

require 'header.php';
?>

<style>

/* =========================================================
   ORDER RECEIPT PAGE
========================================================= */

.order-page {
    max-width: 1180px;
    margin: 0 auto;
    padding: 15px 0 70px;
}

/* HERO */

.order-hero {
    position: relative;
    overflow: hidden;
    border-radius: 32px;
    padding: 42px;
    margin-bottom: 26px;
    background:
        radial-gradient(
            circle at 90% 15%,
            rgba(184,91,146,.18),
            transparent 30%
        ),
        radial-gradient(
            circle at 5% 100%,
            rgba(238,231,246,.75),
            transparent 35%
        ),
        linear-gradient(
            135deg,
            #fffdfd,
            #fdf3f8
        );
    border: 1px solid var(--line);
    box-shadow: var(--shadow);
}

.order-hero::after {
    content: "✿";
    position: absolute;
    right: 42px;
    bottom: -30px;
    font-size: 170px;
    color: rgba(184,91,146,.07);
    font-family: Georgia, serif;
    pointer-events: none;
}

.order-hero-top {
    display: flex;
    justify-content: space-between;
    gap: 25px;
    align-items: flex-start;
}

.order-kicker {
    text-transform: uppercase;
    letter-spacing: .18em;
    font-size: 11px;
    color: var(--rose);
    font-weight: 800;
    margin-bottom: 8px;
}

.order-number {
    font: 700 clamp(38px,5vw,62px)/.95
        'Cormorant Garamond', serif;
    margin: 0;
    color: #3b2a36;
}

.order-date {
    margin-top: 10px;
    color: var(--muted);
    font-size: 14px;
}

.order-status-large {
    position: relative;
    z-index: 2;
    padding: 13px 19px;
    border-radius: 999px;
    background: #fff;
    border: 1px solid var(--line);
    box-shadow: 0 8px 25px rgba(83,52,72,.07);
    color: var(--plum);
    font-size: 13px;
    font-weight: 800;
    white-space: nowrap;
}

.order-status-message {
    position: relative;
    z-index: 2;
    margin-top: 28px;
    max-width: 700px;
    padding: 17px 20px;
    border-radius: 18px;
    background: rgba(255,255,255,.72);
    border: 1px solid rgba(234,223,231,.9);
    color: var(--muted);
    line-height: 1.7;
}

.order-status-message strong {
    color: var(--ink);
}

/* MAIN GRID */

.order-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.45fr) minmax(310px, .75fr);
    gap: 24px;
    align-items: start;
}

.order-main,
.order-sidebar {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

/* RECEIPT CARD */

.receipt-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 28px;
    box-shadow: 0 12px 40px rgba(83,52,72,.07);
    overflow: hidden;
}

.receipt-card-header {
    padding: 25px 28px;
    border-bottom: 1px dashed #dfd1db;
    background: linear-gradient(
        180deg,
        #fff,
        #fffafb
    );
}

.receipt-card-header h2 {
    font: 700 32px 'Cormorant Garamond', serif;
    margin: 0;
}

.receipt-card-header p {
    margin: 5px 0 0;
}

/* PRODUCTS */

.receipt-items {
    padding: 8px 28px;
}

.receipt-item {
    display: grid;
    grid-template-columns: 90px minmax(0,1fr) auto;
    gap: 17px;
    align-items: center;
    padding: 19px 0;
    border-bottom: 1px solid var(--line);
}

.receipt-item:last-child {
    border-bottom: 0;
}

.receipt-item-image {
    width: 90px;
    height: 90px;
    border-radius: 18px;
    object-fit: cover;
    background: #faf4f8;
    border: 1px solid var(--line);
}

.receipt-item-image.placeholder {
    display: grid;
    place-items: center;
    color: var(--rose);
    font-size: 30px;
}

.receipt-item-name {
    font: 700 23px 'Cormorant Garamond', serif;
    margin: 0 0 4px;
}

.receipt-item-meta {
    color: var(--muted);
    font-size: 13px;
    line-height: 1.6;
}

.receipt-item-price {
    text-align: right;
}

.receipt-item-price strong {
    display: block;
    color: var(--plum);
    font-size: 16px;
}

.receipt-item-price small {
    color: var(--muted);
}

/* SECTION */

.receipt-section {
    padding: 26px 28px;
    border-top: 1px dashed #dfd1db;
}

.receipt-section:first-child {
    border-top: 0;
}

.receipt-section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font: 700 27px 'Cormorant Garamond', serif;
    margin: 0 0 17px;
}

.section-symbol {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: var(--pink);
    color: var(--rose);
    font-size: 16px;
}

/* DETAILS */

.detail-box {
    padding: 18px;
    border-radius: 18px;
    background: #fdf9fc;
    border: 1px solid var(--line);
}

.detail-label {
    text-transform: uppercase;
    letter-spacing: .1em;
    font-size: 10px;
    font-weight: 800;
    color: var(--muted);
    margin-bottom: 6px;
}

.detail-value {
    color: var(--ink);
    line-height: 1.7;
}

/* PAYMENT */

.payment-box {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 19px;
    border: 1px solid var(--line);
    border-radius: 18px;
    background: #fff;
}

.payment-method {
    display: flex;
    align-items: center;
    gap: 13px;
}

.payment-icon {
    width: 48px;
    height: 48px;
    border-radius: 15px;
    display: grid;
    place-items: center;
    background: var(--pink);
    color: var(--plum);
    font-size: 22px;
}

.payment-method strong {
    display: block;
}

.payment-method small {
    display: block;
    margin-top: 3px;
    color: var(--muted);
}

.payment-status {
    padding: 8px 13px;
    border-radius: 999px;
    background: #f5edf5;
    color: var(--plum);
    font-size: 12px;
    font-weight: 800;
}

/* NOTE */

.customer-note {
    position: relative;
    padding: 20px 22px;
    border-radius: 20px;
    background: #fff7fb;
    border: 1px solid #efdce8;
    color: var(--muted);
    line-height: 1.8;
}

.customer-note::before {
    content: "“";
    position: absolute;
    top: -5px;
    left: 12px;
    font: 700 55px Georgia, serif;
    color: rgba(184,91,146,.2);
}

/* TOTAL */

.total-card {
    padding: 25px 28px;
    background:
        linear-gradient(
            135deg,
            #342934,
            #5c3c53
        );
    color: white;
    border-radius: 28px;
    box-shadow: 0 18px 45px rgba(52,41,52,.2);
}

.total-label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .14em;
    opacity: .7;
}

.total-price {
    font: 700 48px 'Cormorant Garamond', serif;
    margin: 5px 0 0;
}

.total-payment {
    margin-top: 8px;
    font-size: 13px;
    color: #eadfe7;
}

/* JOURNEY */

.journey-card {
    background: #fff;
    border: 1px solid var(--line);
    border-radius: 28px;
    padding: 27px;
    box-shadow: 0 12px 40px rgba(83,52,72,.07);
}

.journey-heading {
    text-align: center;
    margin-bottom: 25px;
}

.journey-flower {
    width: 54px;
    height: 54px;
    margin: 0 auto 10px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: var(--pink);
    color: var(--rose);
    font-size: 24px;
}

.journey-heading h2 {
    font: 700 31px 'Cormorant Garamond', serif;
    margin: 0;
}

.journey-heading p {
    margin: 5px 0 0;
    color: var(--muted);
    font-size: 13px;
}

/* TIMELINE */

.flower-timeline {
    position: relative;
}

.flower-timeline::before {
    content: "";
    position: absolute;
    left: 20px;
    top: 22px;
    bottom: 22px;
    width: 2px;
    background: #eadfe7;
}

.timeline-step {
    position: relative;
    display: grid;
    grid-template-columns: 42px 1fr;
    gap: 13px;
    padding: 0 0 23px;
}

.timeline-step:last-child {
    padding-bottom: 0;
}

.timeline-dot {
    position: relative;
    z-index: 2;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: #f6f0f5;
    border: 3px solid #fff;
    box-shadow: 0 3px 12px rgba(83,52,72,.08);
    color: #aa9ba6;
    font-size: 16px;
}

.timeline-step.done .timeline-dot {
    background: var(--rose);
    color: #fff;
}

.timeline-step.current .timeline-dot {
    background: var(--plum);
    color: #fff;
    box-shadow:
        0 0 0 6px rgba(184,91,146,.13),
        0 5px 16px rgba(83,52,72,.15);
}

.timeline-content {
    padding-top: 3px;
}

.timeline-content strong {
    display: block;
    font-size: 14px;
    color: var(--ink);
}

.timeline-content small {
    display: block;
    margin-top: 4px;
    color: var(--muted);
    line-height: 1.55;
    font-size: 12px;
}

.timeline-step:not(.done):not(.current) .timeline-content {
    opacity: .48;
}

/* DELIVERY MAP */

.order-map {
    height: 260px;
    border-radius: 18px;
    overflow: hidden;
    border: 1px solid var(--line);
    margin-top: 15px;
}

/* ACTIONS */

.order-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

/* CANCEL */

.cancel-box {
    padding: 19px;
    border-radius: 18px;
    background: #fff7f7;
    border: 1px solid #f1d9de;
}

.cancel-box p {
    margin: 0 0 12px;
    color: #8a5865;
    font-size: 13px;
}

/* RESPONSIVE */

@media (max-width: 900px) {

    .order-layout {
        grid-template-columns: 1fr;
    }

    .order-sidebar {
        order: -1;
    }

    .order-hero {
        padding: 30px 24px;
    }

}

@media (max-width: 600px) {

    .order-page {
        padding-top: 0;
    }

    .order-hero {
        border-radius: 22px;
        padding: 25px 20px;
    }

    .order-hero-top {
        flex-direction: column;
    }

    .order-status-large {
        align-self: flex-start;
    }

    .receipt-card,
    .journey-card,
    .total-card {
        border-radius: 21px;
    }

    .receipt-card-header,
    .receipt-items,
    .receipt-section {
        padding-left: 19px;
        padding-right: 19px;
    }

    .receipt-item {
        grid-template-columns: 68px minmax(0,1fr);
    }

    .receipt-item-image {
        width: 68px;
        height: 68px;
    }

    .receipt-item-price {
        grid-column: 2;
        text-align: left;
    }

    .payment-box {
        align-items: flex-start;
        flex-direction: column;
    }

    .total-price {
        font-size: 42px;
    }
}

</style>

<div class="order-page">

    <!-- =====================================================
         ORDER HERO
    ====================================================== -->

    <section class="order-hero">

        <div class="order-hero-top">

            <div>

                <div class="order-kicker">
                    Order number · Precious Satin Bouquet tracking
                </div>

                <h1 class="order-number">
                    <?= e($o['order_no']) ?>
                </h1>

                <div class="order-date">
                    Product ID(s): <?= e($o['product_codes'] ?? 'Not available') ?>
                </div>

                <div class="order-date">
                    Thank you for choosing us for your special moment ♡
                </div>

            </div>

            <div class="order-status-large">
                <?= e($o['order_status']) ?>
            </div>

        </div>

        <div class="order-status-message">

            <strong>
                <?= e(
                    $timeline[$o['order_status']]['title']
                    ?? 'Your Order'
                ) ?>
            </strong>

            <br>

            <?= e($currentMessage) ?>

        </div>

    </section>


    <!-- =====================================================
         PAGE LAYOUT
    ====================================================== -->

    <div class="order-layout">

        <main class="order-main">

            <!-- =================================================
                 RECEIPT / ORDER ITEMS
            ================================================== -->

            <section class="receipt-card">

                <div class="receipt-card-header">

                    <div class="order-kicker">
                        Your bouquet
                    </div>

                    <h2>
                        Order Receipt
                    </h2>

                    <p class="muted">
                        Everything included in this order.
                    </p>

                </div>


                <div class="receipt-items">

                    <?php
                    $hasItems = false;

                    while ($r = $items->fetch_assoc()):
                        $hasItems = true;

                        /*
                         * Product image.
                         *
                         * The database normally stores only the filename.
                         * Example:
                         * rose-bouquet.jpg
                         *
                         * If your database already stores a full path,
                         * this also avoids duplicating the path.
                         */
                        $image = trim((string)($r['image'] ?? ''));

                        if ($image !== '') {

                            if (
                                strpos($image, 'assets/') !== 0 &&
                                strpos($image, 'http://') !== 0 &&
                                strpos($image, 'https://') !== 0
                            ) {
                                $image =
                                    'assets/img/products/' .
                                    ltrim($image, '/');
                            }
                        }
                    ?>

                        <div class="receipt-item">

                            <?php if ($image !== ''): ?>

                                <img
                                    class="receipt-item-image"
                                    src="<?= e($image) ?>"
                                    alt="<?= e($r['product_name']) ?>"
                                    onerror="this.style.display='none';this.nextElementSibling.style.display='grid';"
                                >

                                <div
                                    class="receipt-item-image placeholder"
                                    style="display:none;"
                                >
                                    ✿
                                </div>

                            <?php else: ?>

                                <div class="receipt-item-image placeholder">
                                    ✿
                                </div>

                            <?php endif; ?>


                            <div>

                                <h3 class="receipt-item-name">
                                    <?= e($r['product_name']) ?>
                                </h3>

                                <div class="receipt-item-meta">
                                    Quantity:
                                    <strong>
                                        <?= (int)$r['quantity'] ?>
                                    </strong>

                                    <br>

                                    Unit price:
                                    <?= money($r['unit_price']) ?>

                                </div>

                            </div>


                            <div class="receipt-item-price">

                                <strong>
                                    <?= money(
                                        (float)$r['unit_price'] *
                                        (int)$r['quantity']
                                    ) ?>
                                </strong>

                                <small>
                                    <?= (int)$r['quantity'] ?> ×
                                    <?= money($r['unit_price']) ?>
                                </small>

                            </div>

                        </div>

                    <?php endwhile; ?>


                    <?php if (!$hasItems): ?>

                        <div class="empty">
                            No items were found for this order.
                        </div>

                    <?php endif; ?>

                </div>


                <!-- =================================================
                     DELIVERY
                ================================================== -->

                <div class="receipt-section">

                    <h3 class="receipt-section-title">
                        <span class="section-symbol">⌖</span>
                        Delivery Details
                    </h3>

                    <div class="detail-box">

                        <div class="detail-label">
                            Delivery Address
                        </div>

                        <div class="detail-value">
                            <?= nl2br(
                                e($o['delivery_address'])
                            ) ?>
                        </div>

                    </div>


                    <?php
                    if (
                        isset($o['latitude']) &&
                        isset($o['longitude']) &&
                        $o['latitude'] !== null &&
                        $o['longitude'] !== null &&
                        $o['latitude'] !== '' &&
                        $o['longitude'] !== ''
                    ):
                    ?>

                        <div
                            id="trackMap"
                            class="order-map"
                        ></div>

                    <?php endif; ?>

                </div>


                <!-- =================================================
                     ORDER NOTE
                ================================================== -->

                <?php if (!empty($o['notes'])): ?>

                    <div class="receipt-section">

                        <h3 class="receipt-section-title">
                            <span class="section-symbol">♡</span>
                            Your Note
                        </h3>

                        <div class="customer-note">
                            <?= nl2br(e($o['notes'])) ?>
                        </div>

                    </div>

                <?php endif; ?>


                <!-- =================================================
                     PAYMENT
                ================================================== -->

                <div class="receipt-section">

                    <h3 class="receipt-section-title">
                        <span class="section-symbol">₱</span>
                        Payment
                    </h3>

                    <div class="payment-box">

                        <div class="payment-method">

                            <div class="payment-icon">

                                <?php if (
                                    $o['payment_method'] === 'GCash'
                                ): ?>

                                    ₱

                                <?php else: ?>

                                    ♡

                                <?php endif; ?>

                            </div>

                            <div>

                                <strong>
                                    <?= e(
                                        $o['payment_method']
                                        ?: 'Payment'
                                    ) ?>
                                </strong>

                                <small>
                                    Payment status:
                                    <?= e(
                                        $o['payment_status']
                                        ?: 'Pending'
                                    ) ?>
                                </small>

                            </div>

                        </div>


                        <span class="payment-status">
                            <?= e(
                                $o['payment_status']
                                ?: 'Pending'
                            ) ?>
                        </span>

                    </div>


                    <?php if (
                        $o['payment_method'] === 'GCash'
                    ): ?>

                        <div style="margin-top:15px;">

                            <?php if (!empty($o['gcash_proof'])): ?>

                                <div class="detail-box">

                                    <div class="detail-label">
                                        GCash Payment
                                    </div>

                                    <div class="detail-value">

                                        Payment proof submitted.

                                        <?php if (
                                            !empty(
                                                $o['gcash_reference']
                                            )
                                        ): ?>

                                            <br>

                                            Reference:
                                            <strong>
                                                <?= e(
                                                    $o['gcash_reference']
                                                ) ?>
                                            </strong>

                                        <?php endif; ?>

                                    </div>

                                </div>


                                <?php if (
                                    $o['payment_status'] === 'Rejected'
                                ): ?>

                                    <div style="margin-top:12px;">

                                        <a
                                            class="btn"
                                            href="gcash.php?id=<?= (int)$o['id'] ?>"
                                        >
                                            Submit New GCash Proof
                                        </a>

                                    </div>

                                <?php endif; ?>

                            <?php elseif (
                                $o['payment_status'] !== 'Paid'
                                && $o['payment_status'] !== 'Pending Verification'
                            ): ?>

                                <a
                                    class="btn"
                                    href="gcash.php?id=<?= (int)$o['id'] ?>"
                                >
                                    Upload GCash Proof
                                </a>

                            <?php endif; ?>


                            <p class="help" style="margin-top:12px;">

                                GCash payments are not automatically
                                approved. The owner must verify your
                                payment before the order is approved.

                            </p>

                        </div>

                    <?php else: ?>

                        <p class="help" style="margin-top:12px;">

                            Cash is collected when your bouquet is
                            delivered.

                        </p>

                    <?php endif; ?>

                </div>


                <!-- =================================================
                     CANCEL
                ================================================== -->

                <?php if (
                    $o['order_status'] === 'Pending Approval'
                    && !($o['payment_method'] === 'GCash' && $o['payment_status'] === 'Paid')
                ): ?>

                    <div class="receipt-section">

                        <div class="cancel-box">

                            <p>
                                You can cancel this order while it is
                                still waiting for approval.
                            </p>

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
                                    class="btn secondary"
                                    type="submit"
                                >
                                    Cancel Order
                                </button>

                            </form>

                        </div>

                    </div>

                <?php endif; ?>


            </section>


            <!-- =================================================
                 BOTTOM ACTIONS
            ================================================== -->

            <div class="order-actions">

                <a
                    href="orders.php"
                    class="btn secondary"
                >
                    ← Back to My Orders
                </a>

                <?php if ($o['order_status'] === 'Delivered'): ?>

                    <?php if (array_key_exists('received_at', $o) && empty($o['received_at'])): ?>

                        <form
                            method="post"
                            action="order_received.php"
                            style="margin:0;"
                            data-confirm-modal
                            data-confirm-title="Confirm order received"
                            data-confirm-message="Confirm that you received this order?"
                            data-confirm-label="Confirm receipt"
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

                            <button class="btn" type="submit">
                                Order Received ✓
                            </button>

                        </form>

                    <?php elseif (array_key_exists('received_at', $o) && !empty($o['received_at'])): ?>

                        <a
                            href="review.php?order_id=<?= (int)$o['id'] ?>"
                            class="btn"
                        >
                            Write a Review ★
                        </a>

                    <?php endif; ?>

                <?php endif; ?>

                <a
                    href="shop.php"
                    class="btn"
                >
                    Continue Shopping ✿
                </a>

            </div>

        </main>


        <!-- =====================================================
             SIDEBAR
        ====================================================== -->

        <aside class="order-sidebar">


            <!-- TOTAL -->

            <section class="total-card">

                <div class="total-label">
                    Order Total
                </div>

                <div class="total-price">
                    <?= money($o['total']) ?>
                </div>

                <div class="total-payment">

                    Payment:
                    <?= e(
                        $o['payment_method']
                        ?: 'Not specified'
                    ) ?>

                </div>

            </section>


            <!-- =================================================
                 FLOWER JOURNEY
            ================================================== -->

            <section class="journey-card">

                <div class="journey-heading">

                    <div class="journey-flower">
                        ✿
                    </div>

                    <h2>
                        Your Bouquet Journey
                    </h2>

                    <p>
                        From our hands to yours ♡
                    </p>

                </div>


                <div class="flower-timeline">

                    <?php foreach (
                        $timeline as $key => $step
                    ):

                        $idx = array_search(
                            $key,
                            $keys,
                            true
                        );

                        $done =
                            $current >= $idx &&
                            $current >= 0;

                        $isCurrent =
                            $o['order_status'] === $key;

                    ?>

                        <div
                            class="
                                timeline-step
                                <?= $done ? 'done' : '' ?>
                                <?= $isCurrent ? 'current' : '' ?>
                            "
                        >

                            <div class="timeline-dot">

                                <?= $done
                                    ? '✓'
                                    : e($step['icon']) ?>

                            </div>


                            <div class="timeline-content">

                                <strong>
                                    <?= e(
                                        $step['title']
                                    ) ?>
                                </strong>

                                <small>
                                    <?= e(
                                        $step['description']
                                    ) ?>
                                </small>

                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            </section>


            <!-- =================================================
                 CANCELLED MESSAGE
            ================================================== -->

            <?php if (
                $o['order_status'] ===
                'Cancelled by Customer'
            ): ?>

                <div class="admin-alert error" role="alert">

                    This order was cancelled by you
                    while it was still awaiting approval.

                    <br><br>

                    No inventory was deducted.

                </div>

            <?php endif; ?>


        </aside>

    </div>

</div>


<?php
/*
|--------------------------------------------------------------------------
| DELIVERY MAP
|--------------------------------------------------------------------------
*/
?>

<?php
if (
    isset($o['latitude']) &&
    isset($o['longitude']) &&
    $o['latitude'] !== null &&
    $o['longitude'] !== null &&
    $o['latitude'] !== '' &&
    $o['longitude'] !== ''
):
?>

<script>

document.addEventListener('DOMContentLoaded', function () {

    if (typeof L === 'undefined') {
        return;
    }

    const latitude =
        <?= (float)$o['latitude'] ?>;

    const longitude =
        <?= (float)$o['longitude'] ?>;

    const mapElement =
        document.getElementById('trackMap');

    if (!mapElement) {
        return;
    }

    const map =
        L.map('trackMap')
        .setView(
            [latitude, longitude],
            16
        );

    L.tileLayer(
        'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
        {
            attribution:
                '© OpenStreetMap contributors'
        }
    ).addTo(map);

    L.marker(
        [latitude, longitude]
    )
    .addTo(map)
    .bindPopup(
        '<strong>Delivery Location</strong><br>Precious Satin Bouquet'
    )
    .openPopup();

});

</script>

<?php endif; ?>


<?php require 'footer.php'; ?>