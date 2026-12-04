<?php
require_once 'config.php';
require_login();

$uid = (int) user()['id'];

$st = $conn->prepare(
    'SELECT
        c.id,
        c.product_id,
        c.quantity,
        c.wrapper,
        c.ribbon,
        c.addons,
        c.custom_total,
        p.name,
        p.image,
        p.price,
        p.stock,
        p.active
     FROM cart c
     JOIN products p ON p.id = c.product_id
     WHERE c.user_id = ?
     ORDER BY c.id DESC'
);
$st->bind_param('i', $uid);
$st->execute();
$result = $st->get_result();

$rows = [];
$subtotal = 0.0;

while ($row = $result->fetch_assoc()) {
    $unitPrice = $row['custom_total'] !== null
        ? (float) $row['custom_total']
        : (float) $row['price'];

    $row['unit_price'] = $unitPrice;
    $row['line_total'] = $unitPrice * (int) $row['quantity'];

    $customization = json_decode(
        $row['addons'] ?? '{}',
        true
    );

    $row['customization'] = is_array($customization)
        ? $customization
        : [];

    $image = trim($row['image'] ?? '');

    if ($image !== '' && str_starts_with($image, 'assets/')) {
        $row['image_url'] = $image;
    } else {
        $row['image_url'] =
            'assets/img/products/' . ltrim($image, '/');
    }

    $subtotal += $row['line_total'];
    $rows[] = $row;
}

$page_title = 'Cart · ' . SHOP_NAME;
require 'header.php';
?>

<style>
.cart-page{max-width:1180px;margin:0 auto;padding:32px 18px 70px}
.cart-layout{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:20px;align-items:start}
.cart-items{display:flex;flex-direction:column;gap:14px}
.cart-item{display:grid;grid-template-columns:105px minmax(0,1fr) auto;gap:16px;align-items:center;background:#fff;border:1px solid #eadfe5;border-radius:18px;padding:14px;box-shadow:0 10px 30px rgba(70,48,61,.05)}
.cart-item-image{width:105px;height:105px;object-fit:cover;border-radius:14px;background:#f5e8ee}
.cart-item h3{margin:0 0 5px;font-family:'Cormorant Garamond',serif;font-size:25px;color:#40373d}
.cart-custom{display:flex;flex-wrap:wrap;gap:6px;margin:8px 0;color:#8d7e86;font-size:12px}.cart-custom span{background:#fcf8fa;border:1px solid #eadfe5;border-radius:999px;padding:5px 9px}
.cart-price{font-weight:700;color:#86566a}.cart-actions{display:flex;gap:8px;align-items:center;justify-content:flex-end;flex-wrap:wrap}.cart-actions input{width:70px}.cart-actions form{display:flex;gap:7px;align-items:center;margin:0}
.cart-line{text-align:right;white-space:nowrap}.cart-line strong{display:block;font-family:'Cormorant Garamond',serif;font-size:25px;color:#86566a}.cart-line small{color:#8d7e86}
.cart-summary{background:#fff;border:1px solid #eadfe5;border-radius:18px;padding:22px;box-shadow:0 10px 30px rgba(70,48,61,.05);position:sticky;top:20px}.cart-summary h3{font-family:'Cormorant Garamond',serif;font-size:28px;margin:0 0 18px}.summary-row{display:flex;justify-content:space-between;gap:15px;padding:8px 0;color:#6f6269}.summary-total{border-top:1px solid #eadfe5;margin-top:8px;padding-top:15px;font-size:20px;font-weight:700;color:#40373d}.summary-total strong{font-family:'Cormorant Garamond',serif;font-size:30px;color:#86566a}.cart-summary .btn{width:100%;margin-top:16px;text-align:center}.cart-empty{background:#fff;border:1px solid #eadfe5;border-radius:20px;text-align:center;padding:55px 25px}.cart-empty h2{font-family:'Cormorant Garamond',serif;font-size:34px;color:#40373d}.cart-empty p{color:#8d7e86}
@media(max-width:850px){.cart-layout{grid-template-columns:1fr}.cart-summary{position:static}.cart-item{grid-template-columns:85px minmax(0,1fr)}.cart-item-image{width:85px;height:85px}.cart-line{grid-column:2;text-align:left}.cart-actions{justify-content:flex-start}}
@media(max-width:560px){.cart-item{grid-template-columns:70px minmax(0,1fr);gap:11px}.cart-item-image{width:70px;height:70px}.cart-item h3{font-size:21px}.cart-actions form{width:100%}}
</style>

<main class="cart-page">
    <div class="section-head">
        <div>
            <div class="eyebrow">YOUR BAG</div>
            <h2>Shopping Cart</h2>
            <p class="muted">Review your bouquets and personalization before checkout.</p>
        </div>
    </div>

    <?php if (!$rows): ?>
        <div class="cart-empty">
            <h2>Your cart is waiting for something beautiful.</h2>
            <p>Choose a bouquet and personalize it your way.</p>
            <a class="btn" href="shop.php">Browse flowers</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <section class="cart-items">
                <?php foreach ($rows as $row): ?>
                    <article class="cart-item">
                        <img
                            class="cart-item-image"
                            src="<?= e($row['image_url']) ?>"
                            alt="<?= e($row['name']) ?>"
                            onerror="this.style.display='none'"
                        >

                        <div>
                            <h3><?= e($row['name']) ?></h3>
                            <div class="cart-price">
                                <?= money($row['unit_price']) ?> each
                            </div>

                            <div class="cart-custom">
                                <?php if (!empty($row['customization']['wrapper']) && $row['customization']['wrapper'] !== 'none'): ?>
                                    <span>Wrapper: <?= e($row['customization']['wrapper']) ?></span>
                                <?php elseif (!empty($row['wrapper']) && $row['wrapper'] !== 'none'): ?>
                                    <span>Wrapper: <?= e($row['wrapper']) ?></span>
                                <?php endif; ?>

                                <?php if (!empty($row['customization']['ribbon']) && $row['customization']['ribbon'] !== 'none'): ?>
                                    <span>Ribbon: <?= e($row['customization']['ribbon']) ?></span>
                                <?php elseif (!empty($row['ribbon']) && $row['ribbon'] !== 'none'): ?>
                                    <span>Ribbon: <?= e($row['ribbon']) ?></span>
                                <?php endif; ?>

                                <?php if (!empty($row['customization']['addons']) && is_array($row['customization']['addons'])): ?>
                                    <?php foreach ($row['customization']['addons'] as $addonName => $addon): ?>
                                        <span><?= e($addonName) ?><?= isset($addon['price']) && (float)$addon['price'] > 0 ? ': ' . money($addon['price']) : '' ?></span>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <?php if (!empty($row['customization']['letter_message'])): ?>
                                    <span>Letter added</span>
                                <?php endif; ?>
                            </div>

                            <div class="cart-actions">
                                <form method="post" action="cart_action.php">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="cart_id" value="<?= (int)$row['id'] ?>">
                                    <input type="number" name="quantity" min="1" max="<?= max(1,(int)$row['stock']) ?>" value="<?= (int)$row['quantity'] ?>" aria-label="Quantity">
                                    <button class="btn secondary small" type="submit" name="action" value="update">Update</button>
                                </form>

                                <form method="post" action="cart_action.php">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="cart_id" value="<?= (int)$row['id'] ?>">
                                    <button class="btn danger small" type="submit" name="action" value="remove">Remove</button>
                                </form>
                            </div>
                        </div>

                        <div class="cart-line">
                            <small><?= (int)$row['quantity'] ?> × <?= money($row['unit_price']) ?></small>
                            <strong><?= money($row['line_total']) ?></strong>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>

            <aside class="cart-summary">
                <h3>Order Summary</h3>
                <div class="summary-row"><span>Subtotal</span><strong><?= money($subtotal) ?></strong></div>
                <div class="summary-row"><span>Delivery</span><strong>₱0.00</strong></div>
                <div class="summary-row summary-total"><span>Total</span><strong><?= money($subtotal) ?></strong></div>
                <a class="btn" href="checkout.php">Proceed to Checkout</a>
            </aside>
        </div>
    <?php endif; ?>
</main>

<?php require 'footer.php'; ?>
