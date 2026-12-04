<?php

require_once 'config.php';

$page_title = 'Flowers · ' . SHOP_NAME;


/*
|--------------------------------------------------------------------------
| PRODUCT CATEGORIES
|--------------------------------------------------------------------------
*/

$categories = [
    'Satin Bouquet',
    'Fuzzy Wire',
    'Glitter',
    'Ready Made'
];


/*
|--------------------------------------------------------------------------
| LOAD ACTIVE PRODUCTS
|--------------------------------------------------------------------------
*/

$products = $conn->query(
    "SELECT *
     FROM products
     WHERE active = 1
     ORDER BY category, name"
);

if (!$products) {
    die(
        'Unable to load products: ' .
        $conn->error
    );
}


/*
|--------------------------------------------------------------------------
| GROUP PRODUCTS BY CATEGORY
|--------------------------------------------------------------------------
*/

$productsByCategory = [];

foreach ($categories as $category) {
    $productsByCategory[$category] = [];
}

while ($p = $products->fetch_assoc()) {

    $category = trim(
        $p['category'] ?? ''
    );

    /*
     * Older products with no valid category
     * will appear under Satin.
     */
    if (!in_array($category, $categories, true)) {
        $category = 'Satin Bouquet';
    }

    $productsByCategory[$category][] = $p;
}


require 'header.php';

?>


<!-- =========================================================
     PAGE HEADER
     ========================================================= -->

<div class="section-head">

    <div>

        <div class="eyebrow">
            THE COLLECTION
        </div>

        <h2>
            Satin flowers
        </h2>

        <p class="muted">
            Browse without an account.
            Login when you're ready to order.
        </p>

    </div>

</div>


<!-- =========================================================
     CATEGORY NAVIGATION
     ========================================================= -->

<div class="shop-category-nav">

    <?php foreach ($categories as $category): ?>

        <?php if (!empty($productsByCategory[$category])): ?>

            <a
                href="#<?= e(
                    strtolower(
                        str_replace(
                            [' ', '-'],
                            '-',
                            $category
                        )
                    )
                ) ?>"
            >
                <?= e($category) ?>
            </a>

        <?php endif; ?>

    <?php endforeach; ?>

</div>


<?php

$hasProducts = false;

foreach ($categories as $category):

    $categoryProducts =
        $productsByCategory[$category];

    if (empty($categoryProducts)) {
        continue;
    }

    $hasProducts = true;

    $categoryId = strtolower(
        str_replace(
            [' ', '-'],
            '-',
            $category
        )
    );

?>


<!-- =========================================================
     CATEGORY SECTION
     ========================================================= -->

<section
    class="shop-category-section"
    id="<?= e($categoryId) ?>"
>

    <div class="shop-category-heading">

        <div>

            <div class="eyebrow">
                THE COLLECTION
            </div>

            <h2>
                <?= e($category) ?>
            </h2>

        </div>

        <span class="shop-category-count">
            <?= count($categoryProducts) ?>
            <?= count($categoryProducts) === 1
                ? 'Product'
                : 'Products'
            ?>
        </span>

    </div>


    <div class="grid">

        <?php foreach ($categoryProducts as $p): ?>

            <?php

            $productImage = product_image_url($p['image'] ?? '');

            ?>


            <article class="card">


                <!-- CLICKABLE PRODUCT PHOTO -->

                <a
                    href="product.php?id=<?= (int)$p['id'] ?>"
                    class="product-image-link"
                    aria-label="View <?= e($p['name']) ?>"
                >

                    <img
                        class="product-img"
                        src="<?= e($productImage) ?>"
                        alt="<?= e($p['name']) ?>"
                    >

                </a>


                <div class="card-body">


                    <h3>
                        <?= e($p['name']) ?>
                    </h3>

                    <?php if (!empty($p['description'])): ?>

                        <p class="muted">
                            <?= e($p['description']) ?>
                        </p>

                    <?php endif; ?>


                    <?php
                    /*
                     * Satin Bouquet and Glitter are priced by the
                     * flowers the customer picks, so no price is shown.
                     */
                    $hidePrice = in_array(
                        $category,
                        ['Satin Bouquet', 'Glitter'],
                        true
                    );
                    ?>

                    <?php if (!$hidePrice): ?>
                        <div class="price">
                            <?= money($p['price']) ?>
                        </div>
                    <?php endif; ?>


                    <p class="help">

                        <?= (int)$p['stock'] ?>
                        available

                    </p>


                    <div class="actions">


                        <a
                            class="btn small"
                            href="product.php?id=<?= (int)$p['id'] ?>"
                        >
                            Details
                        </a>


                        <a
                            class="btn secondary small"
                            href="customize.php?id=<?= (int)$p['id'] ?>"
                        >
                            Personalize
                        </a>


                    </div>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

</section>


<?php endforeach; ?>


<!-- =========================================================
     NO PRODUCTS
     ========================================================= -->

<?php if (!$hasProducts): ?>

    <div
        class="card"
        style="
            text-align:center;
            padding:55px 25px;
        "
    >

        <div class="eyebrow">
            COMING SOON
        </div>

        <h3>
            Our satin flowers are being prepared.
        </h3>

        <p class="muted">
            No bouquets are available yet.
            Please check back soon.
        </p>

    </div>

<?php endif; ?>


<style>

/* =========================================================
   CATEGORY NAVIGATION
   ========================================================= */

.shop-category-nav {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;

    margin: 25px 0 55px;
    padding-bottom: 18px;

    border-bottom: 1px solid #eadfe5;
}

.shop-category-nav a {
    display: inline-flex;
    align-items: center;
    justify-content: center;

    min-height: 38px;
    padding: 0 17px;

    border: 1px solid #ded1d8;
    border-radius: 999px;

    background: #fff;
    color: #6f5c66;

    text-decoration: none;

    font-size: 11px;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;

    transition: .2s ease;
}

.shop-category-nav a:hover {
    background: #3a2531;
    border-color: #3a2531;
    color: #fff;
}


/* =========================================================
   CATEGORY SECTIONS
   ========================================================= */

.shop-category-section {
    margin-bottom: 75px;
}

.shop-category-heading {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;

    gap: 20px;

    margin-bottom: 25px;
}

.shop-category-heading h2 {
    margin: 4px 0 0;
}

.shop-category-count {
    color: #8d7e86;

    font-size: 11px;
    font-weight: 700;
    letter-spacing: .08em;
    text-transform: uppercase;
}


/* =========================================================
   CLICKABLE PRODUCT IMAGE
   ========================================================= */

.product-image-link {
    display: block;
    overflow: hidden;
    text-decoration: none;
}

.product-image-link .product-img {
    display: block;
    width: 100%;

    transition: transform .4s ease;
}

.product-image-link:hover .product-img {
    transform: scale(1.03);
}


/* =========================================================
   MOBILE
   ========================================================= */

@media (max-width: 650px) {

    .shop-category-nav {
        margin-bottom: 40px;
    }

    .shop-category-nav a {
        flex: 1 1 calc(50% - 8px);
    }

    .shop-category-heading {
        align-items: flex-start;
        flex-direction: column;
        gap: 6px;
    }

    .shop-category-section {
        margin-bottom: 55px;
    }

}

</style>


<?php require 'footer.php'; ?>