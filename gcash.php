<?php
require_once 'config.php';
require_login();

$id = (int) ($_GET['id'] ?? 0);
$uid = (int) user()['id'];

$st = $conn->prepare(
    'SELECT * FROM orders
     WHERE id = ? AND user_id = ? AND payment_method = "GCash"'
);
$st->bind_param('ii', $id, $uid);
$st->execute();
$o = $st->get_result()->fetch_assoc();

if (!$o) {
    redirect('orders.php');
}

if ($o['payment_status'] === 'Paid') {
    redirect('order.php?id=' . $id);
}

$page_title = 'GCash Payment · ' . SHOP_NAME;
require 'header.php';
?>

<div class="form-card">

    <div class="eyebrow">GCASH PAYMENT</div>

    <h2>Payment for <?= e($o['order_no']) ?></h2>

    <p>
        Send <strong><?= money($o['total']) ?></strong>
        to <strong><?= e(GCash_NUMBER) ?></strong>.
    </p>

    <?php if (defined('GCASH_QR_IMAGE') && GCASH_QR_IMAGE !== ''): ?>
        <img
            src="<?= e(GCASH_QR_IMAGE) ?>"
            alt="GCash payment QR code"
            style="max-width:260px;width:100%;border-radius:14px;"
        >
    <?php endif; ?>

    <?php if ($o['payment_status'] === 'Rejected' && !empty($o['payment_rejection_reason'])): ?>
        <div class="notice error" style="margin:16px 0">
            <strong>Payment proof rejected:</strong><br>
            <?= e($o['payment_rejection_reason']) ?>
        </div>
    <?php endif; ?>

    <p class="muted">
        Upload a clear screenshot of your successful GCash payment and enter
        the GCash reference number. Your order remains pending until the admin
        verifies the payment.
    </p>

    <?php if ($o['payment_status'] === 'Pending Verification'): ?>
        <div class="notice success" style="margin-top:16px">
            Your payment proof is already submitted and is waiting for owner verification.
            You do not need to upload it again.
        </div>
        <a class="btn secondary" href="order.php?id=<?= (int)$o['id'] ?>">Back to Order</a>
    <?php else: ?>
    <form method="post" action="gcash_submit.php" enctype="multipart/form-data">

        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">

        <div class="form-grid">

            <div class="field">
                <label for="reference">GCash reference *</label>
                <input
                    id="reference"
                    name="reference"
                    value="<?= e($o['gcash_reference'] ?? '') ?>"
                    maxlength="80"
                    required
                >
            </div>

            <div class="field">
                <label for="proof">Payment proof *</label>
                <input
                    id="proof"
                    type="file"
                    name="proof"
                    accept="image/jpeg,image/png,image/webp"
                    required
                >
                <small class="help">JPG, PNG, or WebP · maximum 2 MB</small>
            </div>

        </div>

        <button class="btn" type="submit">
            Submit GCash payment proof
        </button>

    </form>
    <?php endif; ?>

</div>

<?php require 'footer.php'; ?>
