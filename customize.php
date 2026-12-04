<?php

require_once 'config.php';
require_login();

$productId = (int) ($_GET['id'] ?? 0);

if ($productId <= 0) {
    redirect('shop.php');
}

$stmt = $conn->prepare(
    'SELECT
        id,
        name,
        description,
        price,
        stock,
        image,
        category
     FROM products
     WHERE id = ?
       AND active = 1
     LIMIT 1'
);

$stmt->bind_param('i', $productId);
$stmt->execute();

$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    flash('error', 'Product not found.');
    redirect('shop.php');
}


/*
|--------------------------------------------------------------------------
| CUSTOMIZATION OPTIONS
|--------------------------------------------------------------------------
*/

$catalog = require __DIR__ . '/catalog_options.php';

$wrapperOptions = $catalog['wrappers'];
$designOptions  = $catalog['designs'];
$ribbonOptions  = $catalog['ribbons'];

// Flower type / number of flowers depend on the product category
$categoryKey   = strtolower(trim((string) ($product['category'] ?? '')));
$flowerOptions = $catalog['flowers'][$categoryKey] ?? [];
$hasFlowers    = !empty($flowerOptions);


/*
|--------------------------------------------------------------------------
| PRODUCT IMAGE
|--------------------------------------------------------------------------
*/

$image = trim((string) ($product['image'] ?? ''));

if ($image === '') {
    $imageUrl = 'assets/img/PS.jpg';
} elseif (
    str_starts_with($image, 'http://') ||
    str_starts_with($image, 'https://')
) {
    $imageUrl = $image;
} elseif (str_starts_with($image, 'assets/')) {
    $imageUrl = $image;
} else {
    $imageUrl = 'assets/img/products/' . ltrim($image, '/');
}

$stock = (int) ($product['stock'] ?? 0);
$basePrice = (float) ($product['price'] ?? 0);

$minFlowerPrice = 0;

if ($hasFlowers) {
    $allPrices = [];

    foreach ($flowerOptions as $flowerInfo) {
        foreach ($flowerInfo['tiers'] as $tierPrice) {
            $allPrices[] = (float) $tierPrice;
        }
    }

    $minFlowerPrice = min($allPrices);

    $firstType  = reset($flowerOptions);
    $firstTiers = $firstType['tiers'];
    $basePrice  = (float) reset($firstTiers);
}

$page_title = 'Customize ' . $product['name'] . ' · ' . SHOP_NAME;

require 'header.php';
?>

<style>
.customize-page {
    max-width: 1180px;
    margin: 0 auto;
    padding: 35px 18px 80px;
}

.customize-header {
    margin-bottom: 24px;
}

.customize-eyebrow {
    display: block;
    color: #a06b82;
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 5px;
}

.customize-header h1 {
    margin: 0;
    color: #40373d;
    font-family: 'Cormorant Garamond', serif;
    font-size: 42px;
}

.customize-header p {
    color: #7b6d74;
    margin: 7px 0 0;
}

.customize-layout {
    display: grid;
    grid-template-columns: 390px minmax(0, 1fr);
    gap: 24px;
    align-items: start;
}

.product-preview {
    position: sticky;
    top: 20px;
    background: #fff;
    border: 1px solid #eadfe5;
    border-radius: 20px;
    padding: 18px;
    box-shadow: 0 12px 34px rgba(70, 48, 61, .06);
}

.product-preview-image {
    width: 100%;
    height: 410px;
    object-fit: cover;
    border-radius: 15px;
    background: #f7f0f3;
}

.product-preview h2 {
    margin: 17px 0 5px;
    color: #40373d;
    font-family: 'Cormorant Garamond', serif;
    font-size: 29px;
}

.product-description {
    color: #7d6e76;
    font-size: 13px;
    line-height: 1.6;
}

.product-price {
    margin-top: 12px;
    color: #8c5c72;
    font-family: 'Cormorant Garamond', serif;
    font-size: 30px;
    font-weight: 800;
}

.stock-status {
    margin-top: 8px;
    color: #6e6269;
    font-size: 12px;
    font-weight: 700;
}

.stock-status.out {
    color: #a54848;
}

.customize-card {
    background: #fff;
    border: 1px solid #eadfe5;
    border-radius: 20px;
    padding: 23px;
    box-shadow: 0 12px 34px rgba(70, 48, 61, .06);
}

.customize-section {
    margin-bottom: 27px;
}

.customize-section:last-child {
    margin-bottom: 0;
}

.customize-section h3 {
    margin: 0 0 13px;
    color: #40373d;
    font-family: 'Cormorant Garamond', serif;
    font-size: 27px;
}

.option-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

.choice {
    position: relative;
}

.choice input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
}

.choice label {
    display: block;
    padding: 13px;
    border: 1px solid #e1d5db;
    border-radius: 13px;
    cursor: pointer;
    color: #564950;
    font-size: 13px;
    transition: .18s ease;
}

.choice label:hover {
    border-color: #bf8da1;
}

.choice input:checked + label {
    border-color: #955d74;
    background: #fcf3f6;
    box-shadow: 0 0 0 3px rgba(149, 93, 116, .08);
    color: #805067;
    font-weight: 750;
}

.choice small {
    color: #9b7887;
    font-size: 11px;
    font-weight: 600;
}

.choice label.has-swatch {
    display: flex;
    align-items: center;
    gap: 10px;
}

.swatch {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    border: 1px solid #d6cbd1;
    flex: 0 0 auto;
}

.flower-block {
    margin-bottom: 16px;
}

.flower-block .option-grid.flower-tiers {
    margin-top: 10px;
}

.option-grid.flower-tiers {
    display: none;
}

.option-grid.flower-tiers.show {
    display: grid;
}

.wrapper-subtitle {
    margin: 18px 0 10px;
    color: #62545b;
    font-size: 13px;
    font-weight: 750;
}

.addon-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

.addon-card {
    border: 1px solid #e2d6dc;
    border-radius: 15px;
    padding: 14px;
    transition: .18s ease;
}

.addon-card.active {
    border-color: #9b6279;
    background: #fcf4f7;
}

.addon-top {
    display: flex;
    gap: 11px;
    align-items: flex-start;
}

.addon-icon {
    width: 40px;
    height: 40px;
    border-radius: 11px;
    display: grid;
    place-items: center;
    background: #f7eaf0;
    font-size: 20px;
    flex: 0 0 auto;
}

.addon-content {
    flex: 1;
}

.addon-content strong {
    display: block;
    color: #40373d;
    font-size: 14px;
    margin-bottom: 3px;
}

.addon-content p {
    margin: 0;
    color: #83747c;
    font-size: 11px;
    line-height: 1.45;
}

.addon-toggle {
    margin-left: auto;
    width: 19px;
    height: 19px;
    accent-color: #8e5b71;
    cursor: pointer;
    flex: 0 0 auto;
}

.addon-detail {
    display: none;
    margin-top: 13px;
    padding-top: 13px;
    border-top: 1px solid #eadfe5;
}

.addon-card.active .addon-detail {
    display: block;
}

.addon-detail label {
    display: block;
    margin-bottom: 6px;
    color: #62545b;
    font-size: 11px;
    font-weight: 750;
}

.addon-detail input {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #ddcfd7;
    border-radius: 10px;
    padding: 10px;
    background: #fff;
    font: inherit;
    font-size: 12px;
}

.addon-detail input:focus {
    outline: none;
    border-color: #a66d83;
    box-shadow: 0 0 0 3px rgba(166, 109, 131, .08);
}

.quantity-box {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.quantity-box input {
    width: 100px;
    padding: 12px;
    border: 1px solid #ddd0d7;
    border-radius: 11px;
    font: inherit;
}

.quantity-box input:focus {
    outline: none;
    border-color: #a66d83;
    box-shadow: 0 0 0 3px rgba(166, 109, 131, .08);
}

.quantity-box span {
    color: #786a72;
    font-size: 12px;
}

.letter-box textarea {
    width: 100%;
    box-sizing: border-box;
    min-height: 100px;
    resize: vertical;
    border: 1px solid #ddd0d7;
    border-radius: 12px;
    padding: 12px;
    font: inherit;
}

.letter-box textarea:focus {
    outline: none;
    border-color: #a66d83;
    box-shadow: 0 0 0 3px rgba(166, 109, 131, .08);
}

.letter-help {
    margin-top: 7px;
    color: #8a7b83;
    font-size: 11px;
}

.price-box {
    margin-top: 20px;
    padding: 17px;
    border-radius: 15px;
    background: #faf3f6;
    border: 1px solid #ead9e1;
}

.price-row {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    color: #71636a;
    font-size: 13px;
    margin: 6px 0;
}

.price-row strong {
    color: #574952;
}

.price-row.total {
    padding-top: 12px;
    margin-top: 12px;
    border-top: 1px solid #e5d4dc;
    color: #40373d;
    font-weight: 800;
}

.price-row.total strong {
    color: #8a5870;
    font-family: 'Cormorant Garamond', serif;
    font-size: 30px;
}

.add-cart-button {
    width: 100%;
    margin-top: 14px;
    border: 0;
    border-radius: 13px;
    padding: 14px 18px;
    background: #8e5b71;
    color: #fff;
    font-weight: 800;
    cursor: pointer;
    transition: .18s ease;
}

.add-cart-button:hover {
    background: #75495d;
}

.add-cart-button:disabled {
    background: #c8b8c0;
    cursor: not-allowed;
}

@media (max-width: 900px) {
    .customize-layout {
        grid-template-columns: 1fr;
    }

    .product-preview {
        position: static;
    }
}

@media (max-width: 600px) {
    .customize-page {
        padding-left: 12px;
        padding-right: 12px;
    }

    .customize-header h1 {
        font-size: 35px;
    }

    .customize-card {
        padding: 17px;
    }

    .option-grid,
    .addon-grid {
        grid-template-columns: 1fr;
    }

    .product-preview-image {
        height: 330px;
    }
}
</style>

<main class="customize-page">

    <div class="customize-header">
        <span class="customize-eyebrow">
            <?= e(SHOP_TAGLINE) ?>
        </span>

        <h1>Customize Your Bouquet</h1>

        <p>
            Personalize your bouquet before adding it to your cart.
        </p>
    </div>

    <div class="reference-note top">
        <div>
            <strong>Lovely note</strong>
            Product photos are provided for inspiration. As each bouquet is handcrafted, the finished design may vary slightly. You can personalize your bouquet or request a custom design.
        </div>
    </div>

    <div class="customize-layout">

        <!-- PRODUCT PREVIEW -->
        <aside class="product-preview">

            <img
                src="<?= e($imageUrl) ?>"
                alt="<?= e($product['name']) ?>"
                class="product-preview-image"
                onerror="this.src='assets/img/PS.jpg';"
            >

            <h2><?= e($product['name']) ?></h2>

            <?php if (!empty($product['description'])): ?>
                <div class="product-description">
                    <?= nl2br(e($product['description'])) ?>
                </div>
            <?php endif; ?>

            <div class="product-price" id="productPrice">
                <?= money($basePrice) ?>
            </div>

            <div class="stock-status <?= $stock <= 0 ? 'out' : '' ?>">
                <?php if ($stock > 0): ?>
                    <?= $stock ?> available
                <?php else: ?>
                    Out of stock
                <?php endif; ?>
            </div>

        </aside>


        <!-- CUSTOMIZATION FORM -->
        <form
            method="post"
            action="cart_action.php"
            class="customize-card"
            id="customizeForm"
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
                value="<?= (int) $product['id'] ?>"
            >

            <input
                type="hidden"
                name="addons_data"
                id="addonsData"
                value="{}"
            >

            <input
                type="hidden"
                name="flowers_data"
                id="flowersData"
                value="[]"
            >

            <input
                type="hidden"
                name="custom_total"
                id="customTotal"
                value="<?= e(number_format($basePrice, 2, '.', '')) ?>"
            >


            <?php if ($hasFlowers): ?>
            <!-- FLOWERS: pick one type or both (Glitter and Satin) -->
            <section class="customize-section">

                <h3>Choose Your Flowers</h3>

                <div class="wrapper-subtitle" style="margin-top: 0;">
                    Pick one or both. The prices add together.
                </div>

                <?php
                $typeIndex = 0;
                $tierId = 0;
                foreach ($flowerOptions as $type => $info):
                ?>
                    <div class="flower-block">

                        <div class="choice">
                            <input
                                type="checkbox"
                                class="flower-type-toggle"
                                id="flowerType<?= $typeIndex ?>"
                                value="<?= e($type) ?>"
                                data-index="<?= $typeIndex ?>"
                                <?= $typeIndex === 0 ? 'checked' : '' ?>
                            >
                            <label for="flowerType<?= $typeIndex ?>">
                                <?= e($type) ?>
                            </label>
                        </div>

                        <div
                            class="option-grid flower-tiers <?= $typeIndex === 0 ? 'show' : '' ?>"
                            data-index="<?= $typeIndex ?>"
                        >
                            <?php
                            $tierIndex = 0;
                            foreach ($info['tiers'] as $count => $price):
                                $word = $count === 1 ? $info['one'] : $info['many'];
                            ?>
                                <div class="choice">
                                    <input
                                        type="radio"
                                        name="flower_count_<?= $typeIndex ?>"
                                        id="tier<?= $tierId ?>"
                                        value="<?= (int) $count ?>"
                                        data-price="<?= (float) $price ?>"
                                        data-label="<?= e($count . ' ' . $word) ?>"
                                        <?= $tierIndex === 0 ? 'checked' : '' ?>
                                    >
                                    <label for="tier<?= $tierId ?>">
                                        <?= (int) $count ?> <?= e($word) ?>
                                        <small> · <?= money($price) ?></small>
                                    </label>
                                </div>
                            <?php
                            $tierIndex++;
                            $tierId++;
                            endforeach;
                            ?>
                        </div>

                    </div>
                <?php
                $typeIndex++;
                endforeach;
                ?>

            </section>
            <?php endif; ?>


            <!-- WRAPPER -->
            <section class="customize-section">

                <h3>Choose Your Wrapper</h3>

                <input type="hidden" name="wrapper" id="wrapperValue" value="">

                <div class="option-grid">
                    <?php
                    $wrapperIndex = 0;
                    foreach ($wrapperOptions as $wrapper => $info):
                        [$extra, $swatch] = $info;
                    ?>
                        <div class="choice">
                            <input
                                type="radio"
                                name="wrapper_color"
                                id="wrapper<?= $wrapperIndex ?>"
                                value="<?= e($wrapper) ?>"
                                data-price="<?= (float) $extra ?>"
                                <?= $wrapperIndex === 0 ? 'checked' : '' ?>
                            >
                            <label for="wrapper<?= $wrapperIndex ?>" class="has-swatch">
                                <span class="swatch" style="background: <?= e($swatch) ?>;"></span>
                                <span>
                                    <?= e($wrapper) ?>
                                    <?php if ($extra > 0): ?>
                                        <small> · +<?= money($extra) ?></small>
                                    <?php else: ?>
                                        <small> · Included</small>
                                    <?php endif; ?>
                                </span>
                            </label>
                        </div>
                    <?php
                    $wrapperIndex++;
                    endforeach;
                    ?>
                </div>

                <div class="wrapper-subtitle">Wrapper Style</div>

                <div class="option-grid">
                    <?php
                    $designIndex = 0;
                    foreach ($designOptions as $design => $extra):
                    ?>
                        <div class="choice">
                            <input
                                type="radio"
                                name="wrapper_design"
                                id="design<?= $designIndex ?>"
                                value="<?= e($design) ?>"
                                data-price="<?= (float) $extra ?>"
                                <?= $designIndex === 0 ? 'checked' : '' ?>
                            >
                            <label for="design<?= $designIndex ?>">
                                <?= e($design) ?>
                                <?php if ($extra > 0): ?>
                                    <small> · +<?= money($extra) ?></small>
                                <?php else: ?>
                                    <small> · Included</small>
                                <?php endif; ?>
                            </label>
                        </div>
                    <?php
                    $designIndex++;
                    endforeach;
                    ?>
                </div>

            </section>


            <!-- RIBBON -->
            <section class="customize-section">

                <h3>Choose Your Ribbon</h3>

                <div class="option-grid">
                    <?php
                    $ribbonIndex = 0;
                    foreach ($ribbonOptions as $ribbon => $info):
                        [$extra, $swatch] = $info;
                    ?>
                        <div class="choice">
                            <input
                                type="radio"
                                name="ribbon"
                                id="ribbon<?= $ribbonIndex ?>"
                                value="<?= e($ribbon) ?>"
                                data-price="<?= (float) $extra ?>"
                                <?= $ribbonIndex === 0 ? 'checked' : '' ?>
                            >
                            <label for="ribbon<?= $ribbonIndex ?>" class="has-swatch">
                                <span class="swatch" style="background: <?= e($swatch) ?>;"></span>
                                <span>
                                    <?= e($ribbon) ?>
                                    <?php if ($extra > 0): ?>
                                        <small> · +<?= money($extra) ?></small>
                                    <?php else: ?>
                                        <small> · Included</small>
                                    <?php endif; ?>
                                </span>
                            </label>
                        </div>
                    <?php
                    $ribbonIndex++;
                    endforeach;
                    ?>
                </div>

            </section>


            <!-- PERSONAL MESSAGE -->
            <section class="customize-section letter-box">

                <h3>Personal Message</h3>

                <textarea
                    name="letter_message"
                    id="letterMessage"
                    maxlength="500"
                    placeholder="Optional: write a short message to be included with the bouquet."
                ></textarea>

                <div class="letter-help">
                    Your message can be handwritten and included with the bouquet.
                </div>

            </section>


            <!-- QUANTITY -->
            <section class="customize-section">

                <h3>Quantity</h3>

                <div class="quantity-box">

                    <input
                        type="number"
                        name="quantity"
                        id="quantity"
                        min="1"
                        max="<?= max(1, $stock) ?>"
                        value="1"
                        required
                        <?= $stock <= 0 ? 'disabled' : '' ?>
                    >

                    <span>
                        <?= $stock ?> available
                    </span>

                </div>

            </section>


            <!-- PRICE -->
            <div class="price-box">

                <div class="price-row">
                    <span>Bouquet</span>
                    <strong id="basePrice">
                        <?= money($basePrice) ?>
                    </strong>
                </div>

                <div class="price-row">
                    <span>Wrapper &amp; Ribbon</span>
                    <strong id="stylePrice">
                        ₱0.00
                    </strong>
                </div>

                <div class="price-row total">
                    <span>Total per Bouquet</span>

                    <strong id="totalPrice">
                        <?= money($basePrice) ?>
                    </strong>
                </div>

            </div>


            <button
                type="submit"
                class="add-cart-button"
                id="addCartButton"
                <?= $stock <= 0 ? 'disabled' : '' ?>
            >
                <?= $stock > 0 ? 'Add Customized Bouquet to Cart' : 'Out of Stock' ?>
            </button>

        </form>

    </div>

</main>


<script>
document.addEventListener('DOMContentLoaded', function () {

    let basePrice = <?= json_encode($basePrice) ?>;

    const form = document.getElementById('customizeForm');
    const addonsDataInput = document.getElementById('addonsData');
    const customTotalInput = document.getElementById('customTotal');
    const quantityInput = document.getElementById('quantity');

    const basePriceElement = document.getElementById('basePrice');
    const stylePriceElement = document.getElementById('stylePrice');
    const addonPriceElement = document.getElementById('addonPrice');
    const totalPriceElement = document.getElementById('totalPrice');
    const productPriceElement = document.getElementById('productPrice');
    const hasFlowers = <?= json_encode($hasFlowers) ?>;

    const addonValues = {};


    function peso(value) {
        return '₱' + Number(value).toLocaleString(
            'en-PH',
            {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }
        );
    }


    function getAddonCard(name) {

        const cards = document.querySelectorAll('.addon-card');

        for (const card of cards) {

            if (card.dataset.addon === name) {
                return card;
            }

        }

        return null;
    }


    function calculateTotal() {

        /* Flowers: price is the sum of the selected tier of each chosen type */
        if (hasFlowers) {

            let flowerTotal = 0;
            const flowerChoices = [];

            document
                .querySelectorAll('.flower-type-toggle:checked')
                .forEach(function (toggle) {

                    const tier =
                        document.querySelector(
                            'input[name="flower_count_' +
                            toggle.dataset.index +
                            '"]:checked'
                        );

                    if (tier) {
                        flowerTotal += Number(tier.dataset.price || 0);
                        flowerChoices.push({
                            type: toggle.value,
                            count: Number(tier.value)
                        });
                    }
                });

            basePrice = flowerTotal;

            document.getElementById('flowersData').value =
                JSON.stringify(flowerChoices);
        }

        const selectedWrapper =
            document.querySelector(
                'input[name="wrapper_color"]:checked'
            );

        const selectedDesign =
            document.querySelector(
                'input[name="wrapper_design"]:checked'
            );

        const selectedRibbon =
            document.querySelector(
                'input[name="ribbon"]:checked'
            );


        let stylePrice = 0;


        if (selectedWrapper) {
            stylePrice += Number(selectedWrapper.dataset.price || 0);
        }

        if (selectedDesign) {
            stylePrice += Number(selectedDesign.dataset.price || 0);
        }

        /* Combined value sent to PHP as "wrapper" */
        if (selectedWrapper) {
            let wrapperText = selectedWrapper.value;

            if (selectedDesign && selectedDesign.value !== 'Plain') {
                wrapperText += ' (' + selectedDesign.value + ')';
            }

            document.getElementById('wrapperValue').value = wrapperText;
        }


        if (selectedRibbon) {
            stylePrice += Number(selectedRibbon.dataset.price || 0);
        }


        let addonsPrice = 0;


        Object.keys(addonValues).forEach(function (name) {

            const addon = addonValues[name];

            addonsPrice += Number(
                addon.price || 0
            );

        });


        const total =
            basePrice +
            stylePrice +
            addonsPrice;


        basePriceElement.textContent =
            peso(basePrice);

        stylePriceElement.textContent =
            peso(stylePrice);

        if (addonPriceElement) {
            addonPriceElement.textContent =
                peso(addonsPrice);
        }

        totalPriceElement.textContent =
            peso(total);

        /* Keep the price on the product card in sync with the selection */
        if (productPriceElement && hasFlowers) {
            productPriceElement.textContent = peso(total);
        }


        customTotalInput.value =
            total.toFixed(2);

        addonsDataInput.value =
            JSON.stringify(addonValues);
    }


    function clearAddon(name) {

        delete addonValues[name];

        const card =
            getAddonCard(name);

        if (card) {
            card.classList.remove('active');
        }
    }


    function handleBudgetAddon(checkbox) {

        const name =
            checkbox.dataset.name;

        const existing =
            addonValues[name] || {};


        if (!checkbox.checked) {

            clearAddon(name);

            calculateTotal();

            return;
        }


        const currentBudget =
            existing.price || '';


        showAppPrompt(
            'Enter your budget for ' +
            name +
            ' in Philippine pesos:',
            currentBudget,
            {
                title: 'Set your budget',
                fieldLabel: 'Budget in Philippine pesos',
                fieldPlaceholder: 'Enter an amount',
                inputMode: 'decimal',
                confirmLabel: 'Save budget'
            }
        ).then(function (answer) {

        if (answer === null) {

            checkbox.checked = false;

            clearAddon(name);

            calculateTotal();

            return;
        }


        const price =
            Number(
                String(answer).replace(/,/g, '').trim()
            );


        if (
            !Number.isFinite(price) ||
            price <= 0
        ) {

            checkbox.checked = false;

            clearAddon(name);

            showAppNotice(
                'Please enter a valid amount greater than ₱0.'
            );

            calculateTotal();

            return;
        }


        addonValues[name] = {
            price: Number(price.toFixed(2)),
            note: existing.note || ''
        };


        const card =
            getAddonCard(name);

        if (card) {
            card.classList.add('active');
        }


        calculateTotal();
        });
    }


    document
        .querySelectorAll('.addon-toggle')
        .forEach(function (checkbox) {

            checkbox.addEventListener(
                'change',
                function () {

                    const name =
                        checkbox.dataset.name;

                    const priceType =
                        checkbox.dataset.priceType;


                    if (priceType === 'fixed') {

                        if (checkbox.checked) {

                            const fixedPrice =
                                Number(
                                    checkbox.dataset.fixedPrice || 0
                                );


                            addonValues[name] = {
                                price: fixedPrice
                            };


                            const card =
                                getAddonCard(name);

                            if (card) {
                                card.classList.add('active');
                            }

                        } else {

                            clearAddon(name);
                        }


                        calculateTotal();

                        return;
                    }


                    handleBudgetAddon(checkbox);
                }
            );
        });


    /*
     * Chocolate / Makeup / Money notes
     */
    document
        .querySelectorAll('.addon-note')
        .forEach(function (input) {

            input.addEventListener(
                'input',
                function () {

                    const name =
                        input.dataset.name;


                    if (!addonValues[name]) {
                        return;
                    }


                    addonValues[name].note =
                        input.value.trim();


                    calculateTotal();
                }
            );
        });


    /*
     * Wrapper and ribbon changes
     */
    document
        .querySelectorAll(
            'input[name^="flower_count"], input[name="wrapper_color"], input[name="wrapper_design"], input[name="ribbon"]'
        )
        .forEach(function (input) {

            input.addEventListener(
                'change',
                calculateTotal
            );

        });


    /*
     * Flowers: show the tiers of each checked type (at least one stays checked)
     */
    document
        .querySelectorAll('.flower-type-toggle')
        .forEach(function (toggle) {

            toggle.addEventListener('change', function () {

                if (!document.querySelector('.flower-type-toggle:checked')) {
                    toggle.checked = true;
                }

                document
                    .querySelectorAll('.flower-tiers')
                    .forEach(function (group) {

                        const owner =
                            document.querySelector(
                                '.flower-type-toggle[data-index="' +
                                group.dataset.index +
                                '"]'
                            );

                        group.classList.toggle(
                            'show',
                            !!(owner && owner.checked)
                        );
                    });

                calculateTotal();
            });
        });


    /*
     * Form validation
     */
    form.addEventListener(
        'submit',
        function (event) {

            const quantity =
                Number(quantityInput.value);


            if (
                !Number.isInteger(quantity) ||
                quantity < 1
            ) {

                event.preventDefault();

                showAppNotice(
                    'Please enter a valid quantity.'
                ).then(function () {
                    quantityInput.focus();
                });

                return;
            }


            /*
             * Chocolate and Makeup require
             * a preference/note.
             */
            const requiredNotes = [
                'Chocolate',
                'Makeup'
            ];


            for (const name of requiredNotes) {

                if (!addonValues[name]) {
                    continue;
                }


                const note =
                    String(
                        addonValues[name].note || ''
                    ).trim();


                if (!note) {

                    event.preventDefault();


                    const noteInput =
                        document.querySelector(
                            '.addon-note[data-name="' +
                            name.replace(/"/g, '\\"') +
                            '"]'
                        );


                    showAppNotice(
                        'Please tell us what type or preference you want for ' +
                        name +
                        '.'
                    ).then(function () {
                        if (noteInput) {
                            noteInput.focus();
                        }
                    });


                    return;
                }
            }


            /*
             * Make sure the final customization
             * data is sent to PHP.
             */
            addonsDataInput.value =
                JSON.stringify(addonValues);


            calculateTotal();
        }
    );


    calculateTotal();

});
</script>