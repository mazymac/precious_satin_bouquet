<?php
require_once 'config.php';
require_login();

$uid = (int) user()['id'];

$st = $conn->prepare(
    'SELECT
        c.*,
        p.name,
        p.price,
        p.stock,
        p.image,
        p.active
     FROM cart c
     JOIN products p ON p.id = c.product_id
     WHERE c.user_id = ?
     ORDER BY c.id DESC'
);

$st->bind_param('i', $uid);
$st->execute();
$rs = $st->get_result();

$rows = [];
$subtotal = 0.0;

function checkout_image_url(?string $image): string
{
    $image = trim((string) $image);

    if ($image === '') {
        return 'assets/img/PS.jpg';
    }

    if (
        str_starts_with($image, 'http://') ||
        str_starts_with($image, 'https://')
    ) {
        return $image;
    }

    if (str_starts_with($image, 'assets/')) {
        return $image;
    }

    return 'assets/img/products/' . ltrim($image, '/');
}

while ($row = $rs->fetch_assoc()) {

    if (!(int) $row['active']) {
        continue;
    }

    $quantity = max(1, (int) $row['quantity']);

    $unit = $row['custom_total'] !== null
        ? (float) $row['custom_total']
        : (float) $row['price'];

    $row['unit_price'] = $unit;
    $row['quantity'] = $quantity;
    $row['line_total'] = $unit * $quantity;

    $row['image_url'] = checkout_image_url($row['image'] ?? '');

    $custom = json_decode($row['addons'] ?? '{}', true);
    $row['customization'] = is_array($custom) ? $custom : [];

    $subtotal += $row['line_total'];
    $rows[] = $row;
}

if (!$rows) {
    redirect('cart.php');
}

$me = user();

$addressLine = trim((string) ($me['address_line'] ?? ''));
$barangay = trim((string) ($me['barangay'] ?? ''));
$city = trim((string) ($me['city'] ?? ''));
$province = trim((string) ($me['province'] ?? ''));
$postalCode = trim((string) ($me['postal_code'] ?? ''));

$page_title = 'Checkout · ' . SHOP_NAME;

require 'header.php';
?>

<style>
.checkout-page {
    max-width: 1220px;
    margin: 0 auto;
    padding: 34px 18px 80px;
}

.checkout-heading {
    margin-bottom: 24px;
}

.checkout-heading .eyebrow {
    display: block;
    color: #a06b82;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 5px;
}

.checkout-heading h1 {
    margin: 0;
    color: #40373d;
    font-family: 'Cormorant Garamond', serif;
    font-size: 42px;
    line-height: 1;
}

.checkout-heading p {
    margin: 8px 0 0;
    color: #7c6e75;
}

.checkout-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 365px;
    gap: 22px;
    align-items: start;
}

.checkout-card,
.checkout-summary {
    background: #fff;
    border: 1px solid #eadfe5;
    border-radius: 20px;
    box-shadow: 0 12px 34px rgba(70, 48, 61, .06);
}

.checkout-card {
    padding: 24px;
}

.checkout-summary {
    padding: 22px;
    position: sticky;
    top: 20px;
}

.checkout-section {
    padding-bottom: 24px;
    margin-bottom: 24px;
    border-bottom: 1px solid #eee5e9;
}

.checkout-section:last-child {
    border-bottom: 0;
    padding-bottom: 0;
    margin-bottom: 0;
}

.checkout-section-title {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 18px;
}

.checkout-section-number {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: grid;
    place-items: center;
    background: #f5e7ed;
    color: #8b5b70;
    font-size: 13px;
    font-weight: 800;
}

.checkout-section-title h2 {
    margin: 0;
    color: #40373d;
    font-family: 'Cormorant Garamond', serif;
    font-size: 28px;
}

.checkout-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.checkout-field {
    margin-bottom: 14px;
}

.checkout-field.full {
    grid-column: 1 / -1;
}

.checkout-field label {
    display: block;
    margin-bottom: 7px;
    color: #51474d;
    font-size: 13px;
    font-weight: 750;
}

.checkout-field input,
.checkout-field textarea,
.checkout-field select {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #ddd1d8;
    border-radius: 12px;
    background: #fff;
    padding: 12px 13px;
    color: #40373d;
    font: inherit;
    outline: none;
    transition: .18s ease;
}

.checkout-field input:focus,
.checkout-field textarea:focus,
.checkout-field select:focus {
    border-color: #a66d83;
    box-shadow: 0 0 0 3px rgba(166, 109, 131, .10);
}

.checkout-field textarea {
    min-height: 92px;
    resize: vertical;
}

.field-help {
    margin-top: 6px;
    color: #8a7c83;
    font-size: 12px;
}

.map-box {
    overflow: hidden;
    border: 1px solid #ddd1d8;
    border-radius: 16px;
    background: #faf6f8;
}

#checkoutMap {
    width: 100%;
    height: 320px;
}

.map-toolbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 11px 13px;
    background: #fff;
    border-top: 1px solid #eee5e9;
}

.map-status {
    color: #786b72;
    font-size: 12px;
}

.map-button {
    border: 0;
    border-radius: 10px;
    background: #8f5d72;
    color: #fff;
    padding: 9px 13px;
    font-weight: 750;
    cursor: pointer;
}

.map-button:hover {
    background: #75495d;
}

.payment-methods {
    display: grid;
    gap: 12px;
}

.payment-option {
    position: relative;
}

.payment-option input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.payment-card {
    display: grid;
    grid-template-columns: 54px 1fr 24px;
    gap: 14px;
    align-items: center;
    border: 1px solid #e3d7dd;
    border-radius: 16px;
    padding: 15px;
    cursor: pointer;
    background: #fff;
    transition: .18s ease;
}

.payment-card:hover {
    border-color: #c99daf;
    transform: translateY(-1px);
}

.payment-option input:checked + .payment-card {
    border-color: #9c637a;
    background: #fcf4f7;
    box-shadow: 0 0 0 3px rgba(156, 99, 122, .08);
}

.payment-logo {
    width: 54px;
    height: 54px;
    border-radius: 13px;
    background: #f8f1f4;
    display: grid;
    place-items: center;
    overflow: hidden;
    border: 1px solid #eee1e7;
}

.payment-logo img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    padding: 7px;
    box-sizing: border-box;
}

.payment-copy strong {
    display: block;
    color: #40373d;
    font-size: 15px;
    margin-bottom: 3px;
}

.payment-copy span {
    color: #83757c;
    font-size: 12px;
    line-height: 1.45;
}

.payment-check {
    width: 20px;
    height: 20px;
    border: 2px solid #cdbbc4;
    border-radius: 50%;
    position: relative;
}

.payment-option input:checked + .payment-card .payment-check {
    border-color: #925c73;
    background: #925c73;
}

.payment-option input:checked + .payment-card .payment-check::after {
    content: '';
    position: absolute;
    inset: 4px;
    background: #fff;
    border-radius: 50%;
}

.gcash-panel {
    display: none;
    margin-top: 15px;
    padding: 18px;
    border: 1px solid #ead8e0;
    border-radius: 16px;
    background: #fffafd;
}

.gcash-panel.show {
    display: block;
}

.gcash-payment-layout {
    display: grid;
    grid-template-columns: 175px 1fr;
    gap: 20px;
    align-items: center;
}

.gcash-qr {
    width: 175px;
    height: 175px;
    object-fit: contain;
    border: 1px solid #e3d7dd;
    border-radius: 14px;
    background: #fff;
    padding: 8px;
    box-sizing: border-box;
}

.gcash-details h4 {
    margin: 0 0 5px;
    color: #40373d;
    font-size: 17px;
}

.gcash-details p {
    margin: 5px 0;
    color: #776a72;
    font-size: 13px;
    line-height: 1.5;
}

.gcash-number {
    display: inline-block;
    margin: 7px 0 13px;
    padding: 8px 11px;
    border-radius: 9px;
    background: #f6e9ef;
    color: #8a5970;
    font-weight: 800;
}

.upload-box {
    margin-top: 13px;
}

.upload-box input[type="file"] {
    padding: 9px;
    background: #fff;
}

.checkout-items {
    margin-top: 5px;
}

.checkout-item {
    display: grid;
    grid-template-columns: 64px 1fr auto;
    gap: 12px;
    align-items: start;
    padding: 13px 0;
    border-bottom: 1px solid #f0e8ec;
}

.checkout-item:last-child {
    border-bottom: 0;
}

.checkout-item img {
    width: 64px;
    height: 64px;
    object-fit: cover;
    border-radius: 12px;
    background: #f7f0f3;
}

.checkout-item-info strong {
    display: block;
    color: #40373d;
    font-size: 14px;
    margin-bottom: 3px;
}

.checkout-item-info small {
    color: #887a82;
    font-size: 11px;
}

.checkout-item-price {
    color: #86566a;
    font-weight: 800;
    white-space: nowrap;
}

.customization-list {
    margin-top: 8px;
    color: #7c6d75;
    font-size: 11px;
    line-height: 1.55;
}

.customization-list strong {
    color: #63555c;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin-top: 12px;
    color: #73666d;
    font-size: 14px;
}

.summary-row.total {
    margin-top: 17px;
    padding-top: 17px;
    border-top: 1px solid #eadfe5;
    color: #40373d;
    font-weight: 800;
}

.summary-row.total strong {
    color: #86566a;
    font-family: 'Cormorant Garamond', serif;
    font-size: 30px;
}

.checkout-submit {
    width: 100%;
    margin-top: 18px;
    border: 0;
    border-radius: 13px;
    padding: 14px 18px;
    background: #8e5b71;
    color: #fff;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    transition: .18s ease;
}

.checkout-submit:hover {
    background: #75495d;
    transform: translateY(-1px);
}

.checkout-submit:disabled {
    opacity: .6;
    cursor: not-allowed;
    transform: none;
}

.secure-note {
    margin-top: 12px;
    text-align: center;
    color: #8a7c83;
    font-size: 11px;
    line-height: 1.5;
}

@media (max-width: 900px) {
    .checkout-layout {
        grid-template-columns: 1fr;
    }

    .checkout-summary {
        position: static;
    }
}

@media (max-width: 650px) {
    .checkout-grid {
        grid-template-columns: 1fr;
    }

    .checkout-field.full {
        grid-column: auto;
    }

    .gcash-payment-layout {
        grid-template-columns: 1fr;
    }

    .gcash-qr {
        margin: 0 auto;
    }

    .checkout-heading h1 {
        font-size: 35px;
    }

    .checkout-card {
        padding: 18px;
    }
}

/* ---------------------------------------------------------
   Order Summary: lighter text so it is readable on the
   dark panel (only text colors are changed)
   --------------------------------------------------------- */
.checkout-summary h2,
.checkout-summary .checkout-section-title h2 {
    color: #ffffff !important;
}

.checkout-summary .checkout-item-info strong {
    color: #ffffff !important;
}

.checkout-summary .checkout-item-info small {
    color: #ead7e0 !important;
}

.checkout-summary .customization-list {
    color: #ead7e0 !important;
}

.checkout-summary .customization-list strong {
    color: #ffffff !important;
}

.checkout-summary .checkout-item-price {
    color: #f6bfd6 !important;
}

.checkout-summary .summary-row {
    color: #f1e2e9 !important;
}

.checkout-summary .summary-row strong {
    color: #ffffff !important;
}

.checkout-summary .summary-row.total {
    color: #ffffff !important;
}

.checkout-summary .summary-row.total strong {
    color: #f6bfd6 !important;
}

.checkout-summary .secure-note {
    color: #e4d0da !important;
}

.checkout-summary .secure-note strong {
    color: #ffffff !important;
}

</style>

<main class="checkout-page">

    <div class="checkout-heading">
        <span class="eyebrow">Fleur de Satin Collection</span>
        <h1>Complete Your Order</h1>
        <p>Please provide your complete delivery details and payment information.</p>
    </div>

    <form
        method="post"
        action="place_order.php"
        enctype="multipart/form-data"
        id="checkoutForm"
    >

        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrf_token()) ?>"
        >

        <div class="checkout-layout">

            <div class="checkout-card">

                <!-- DELIVERY INFORMATION -->
                <section class="checkout-section">

                    <div class="checkout-section-title">
                        <span class="checkout-section-number">1</span>
                        <h2>Delivery Information</h2>
                    </div>

                    <div class="checkout-grid">

                        <div class="checkout-field full">
                            <label for="address_line">
                                House / Unit / Street / Building
                            </label>

                            <input
                                type="text"
                                id="address_line"
                                name="address_line"
                                value="<?= e($addressLine) ?>"
                                placeholder="e.g. Unit 4, 123 Rizal Street, Green Village"
                                required
                            >
                        </div>

                        <div class="checkout-field">
                            <label for="barangay">Barangay</label>

                            <input
                                type="text"
                                id="barangay"
                                name="barangay"
                                value="<?= e($barangay) ?>"
                                placeholder="Enter barangay"
                                required
                            >
                        </div>

                        <div class="checkout-field">
                            <label for="city">City / Municipality</label>

                            <input
                                type="text"
                                id="city"
                                name="city"
                                value="<?= e($city) ?>"
                                placeholder="Enter city or municipality"
                                required
                            >
                        </div>

                        <div class="checkout-field">
                            <label for="province">Province</label>

                            <input
                                type="text"
                                id="province"
                                name="province"
                                value="<?= e($province) ?>"
                                placeholder="Enter province"
                                required
                            >
                        </div>

                        <div class="checkout-field">
                            <label for="postal_code">Postal Code</label>

                            <input
                                type="text"
                                id="postal_code"
                                name="postal_code"
                                value="<?= e($postalCode) ?>"
                                placeholder="e.g. 8000"
                                maxlength="10"
                            >
                        </div>

                        <div class="checkout-field full">
                            <label for="delivery_instructions">
                                Delivery Instructions
                            </label>

                            <textarea
                                id="delivery_instructions"
                                name="delivery_instructions"
                                placeholder="Landmark, gate instructions, preferred drop-off location, or other helpful details."
                            ></textarea>

                            <div class="field-help">
                                Please make the address as complete as possible so our rider can locate you easily.
                            </div>
                        </div>

                    </div>

                </section>

                <!-- PAYMENT -->
                <section class="checkout-section">

                    <div class="checkout-section-title">
                        <span class="checkout-section-number">2</span>
                        <h2>Payment Method</h2>
                    </div>

                    <div class="payment-methods">

                        <div class="payment-option">

                            <input
                                type="radio"
                                name="payment_method"
                                id="paymentCash"
                                value="Cash on Delivery"
                                checked
                            >

                            <label
                                for="paymentCash"
                                class="payment-card"
                            >

                                <div class="payment-logo">
                                    <img
                                        src="assets/img/cash.jpg"
                                        alt="Cash on Delivery"
                                    >
                                </div>

                                <div class="payment-copy">
                                    <strong>Cash on Delivery</strong>
                                    <span>
                                        Pay the rider in cash when your bouquet is delivered.
                                    </span>
                                </div>

                                <span class="payment-check"></span>

                            </label>

                        </div>

                        <div class="payment-option">

                            <input
                                type="radio"
                                name="payment_method"
                                id="paymentGcash"
                                value="GCash"
                            >

                            <label
                                for="paymentGcash"
                                class="payment-card"
                            >

                                <div class="payment-logo">
                                    <img
                                        src="assets/img/gcash.png"
                                        alt="GCash"
                                    >
                                </div>

                                <div class="payment-copy">
                                    <strong>GCash</strong>
                                    <span>
                                        Pay through GCash and upload your payment proof for verification.
                                    </span>
                                </div>

                                <span class="payment-check"></span>

                            </label>

                        </div>

                    </div>

                    <div
                        class="gcash-panel"
                        id="gcashPanel"
                    >

                        <div class="gcash-payment-layout">

                            <img
                                src="assets/img/gcash.png"
                                alt="GCash QR Code"
                                class="gcash-qr"
                            >

                            <div class="gcash-details">

                                <h4>Pay using GCash</h4>

                                <p>
                                    Scan the QR code using your GCash app, complete the payment, then enter your reference number below.
                                </p>

                                <span class="gcash-number">
                                    GCash: <?= e(GCash_NUMBER) ?>
                                </span>

                                <div class="checkout-field">
                                    <label for="gcash_reference">
                                        GCash Reference Number
                                    </label>

                                    <input
                                        type="text"
                                        id="gcash_reference"
                                        name="gcash_reference"
                                        placeholder="Enter your GCash reference number"
                                        maxlength="100"
                                    >
                                </div>

                                <div class="checkout-field upload-box">
                                    <label for="gcash_proof">
                                        Payment Proof
                                    </label>

                                    <input
                                        type="file"
                                        id="gcash_proof"
                                        name="gcash_proof"
                                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                    >

                                    <div class="field-help">
                                        JPG, PNG, or WEBP. Maximum file size: 2 MB.
                                    </div>
                                </div>

                            </div>

                        </div>

                    </div>

                </section>

                <!-- ORDER NOTE -->
                <section class="checkout-section">

                    <div class="checkout-section-title">
                        <span class="checkout-section-number">3</span>
                        <h2>Order Note</h2>
                    </div>

                    <div class="checkout-field">
                        <label for="notes">
                            Additional Order Note
                        </label>

                        <textarea
                            id="notes"
                            name="notes"
                            maxlength="1000"
                            placeholder="Add any additional request for your order, such as delivery timing, greeting preferences, or special instructions."
                        ></textarea>

                        <div class="field-help">
                            If you selected Chocolate or Makeup as an add-on, your specific preference should be entered in the customization section of the product.
                        </div>
                    </div>

                </section>

            </div>

            <!-- ORDER SUMMARY -->
            <aside class="checkout-summary">

                <div class="checkout-section-title">
                    <span class="checkout-section-number">4</span>
                    <h2>Order Summary</h2>
                </div>

                <div class="checkout-items">

                    <?php foreach ($rows as $row): ?>

                        <div class="checkout-item">

                            <img
                                src="<?= e($row['image_url']) ?>"
                                alt="<?= e($row['name']) ?>"
                                onerror="this.src='assets/img/PS.jpg';"
                            >

                            <div class="checkout-item-info">

                                <strong>
                                    <?= e($row['name']) ?>
                                </strong>

                                <small>
                                    <?= (int) $row['quantity'] ?> × <?= money($row['unit_price']) ?>
                                </small>

                                <?php
                                $customization = $row['customization'];

                                $wrapper = trim((string) ($customization['wrapper'] ?? ''));
                                $ribbon = trim((string) ($customization['ribbon'] ?? ''));
                                $addons = $customization['addons'] ?? [];
                                $letter = trim((string) ($customization['letter_message'] ?? ''));
                                ?>

                                <?php if ($wrapper || $ribbon || !empty($addons) || $letter): ?>

                                    <div class="customization-list">

                                        <?php if ($wrapper): ?>
                                            <div>
                                                <strong>Wrapper:</strong>
                                                <?= e($wrapper) ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($ribbon): ?>
                                            <div>
                                                <strong>Ribbon:</strong>
                                                <?= e($ribbon) ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if (is_array($addons)): ?>

                                            <?php foreach ($addons as $addonName => $addonData): ?>

                                                <?php
                                                $addonPrice = 0;
                                                $addonNote = '';

                                                if (is_array($addonData)) {
                                                    $addonPrice = (float) ($addonData['price'] ?? 0);
                                                    $addonNote = trim((string) ($addonData['note'] ?? ''));
                                                } else {
                                                    $addonPrice = (float) $addonData;
                                                }
                                                ?>

                                                <div>
                                                    <strong><?= e($addonName) ?>:</strong>
                                                    <?= money($addonPrice) ?>

                                                    <?php if ($addonNote): ?>
                                                        — <?= e($addonNote) ?>
                                                    <?php endif; ?>
                                                </div>

                                            <?php endforeach; ?>

                                        <?php endif; ?>

                                        <?php if ($letter): ?>
                                            <div>
                                                <strong>Letter:</strong>
                                                <?= e($letter) ?>
                                            </div>
                                        <?php endif; ?>

                                    </div>

                                <?php endif; ?>

                            </div>

                            <div class="checkout-item-price">
                                <?= money($row['line_total']) ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

                <div class="summary-row">
                    <span>Subtotal</span>
                    <strong><?= money($subtotal) ?></strong>
                </div>

                <div class="summary-row">
                    <span>Delivery Fee</span>
                    <strong>₱0.00</strong>
                </div>

                <div class="summary-row total">
                    <span>Total</span>
                    <strong><?= money($subtotal) ?></strong>
                </div>

                <button
                    type="submit"
                    class="checkout-submit"
                    id="placeOrderButton"
                >
                    Place Order
                </button>

                <div class="secure-note">
                    Your order will be submitted as
                    <strong>Pending Approval</strong>.
                    Stock is only deducted after admin approval.
                </div>

            </aside>

        </div>

    </form>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const gcashRadio = document.getElementById('paymentGcash');
    const cashRadio = document.getElementById('paymentCash');

    const gcashPanel = document.getElementById('gcashPanel');
    const gcashReference = document.getElementById('gcash_reference');
    const gcashProof = document.getElementById('gcash_proof');

    function updatePaymentUI() {

        const isGcash = gcashRadio.checked;

        gcashPanel.classList.toggle('show', isGcash);

        gcashReference.required = isGcash;
        gcashProof.required = isGcash;
    }

    gcashRadio.addEventListener('change', updatePaymentUI);
    cashRadio.addEventListener('change', updatePaymentUI);

    updatePaymentUI();


    /*
     * CHECKOUT VALIDATION
     */

    document
        .getElementById('checkoutForm')
        .addEventListener('submit', function (event) {

            const addressLine = document
                .getElementById('address_line')
                .value
                .trim();

            const barangay = document
                .getElementById('barangay')
                .value
                .trim();

            const city = document
                .getElementById('city')
                .value
                .trim();

            const province = document
                .getElementById('province')
                .value
                .trim();

            if (!addressLine || !barangay || !city || !province) {

                event.preventDefault();

                showAppNotice(
                    'Please complete your delivery address, including house/unit/street, barangay, city/municipality, and province.'
                );

                return;
            }

            if (gcashRadio.checked) {

                if (!gcashReference.value.trim()) {

                    event.preventDefault();

                    showAppNotice('Please enter your GCash reference number.')
                        .then(function () {
                            gcashReference.focus();
                        });

                    return;
                }

                if (!gcashProof.files.length) {

                    event.preventDefault();

                    showAppNotice('Please upload your GCash payment proof.')
                        .then(function () {
                            gcashProof.focus();
                        });

                    return;
                }
            }

            const button = document.getElementById('placeOrderButton');

            button.disabled = true;
            button.textContent = 'Submitting Order...';
        });

});
</script>