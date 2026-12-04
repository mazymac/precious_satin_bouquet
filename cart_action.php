<?php

require_once 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

verify_csrf();

$action = trim($_POST['action'] ?? '');

$uid = (int) user()['id'];


/*
|--------------------------------------------------------------------------
| REMOVE ITEM
|--------------------------------------------------------------------------
*/

if ($action === 'remove') {

    $cartId = (int) ($_POST['cart_id'] ?? 0);

    if ($cartId <= 0) {
        flash('error', 'Invalid cart item.');
        redirect('cart.php');
    }

    $stmt = $conn->prepare(
        'DELETE FROM cart
         WHERE id = ?
           AND user_id = ?'
    );

    $stmt->bind_param(
        'ii',
        $cartId,
        $uid
    );

    $stmt->execute();
    $stmt->close();

    flash('success', 'Item removed from your cart.');

    redirect('cart.php');
}


/*
|--------------------------------------------------------------------------
| UPDATE QUANTITY
|--------------------------------------------------------------------------
*/

if ($action === 'update') {

    $cartId = (int) ($_POST['cart_id'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 0);

    if ($cartId <= 0 || $quantity < 1 || $quantity > MAX_CART_QUANTITY) {
        flash('error', 'Invalid quantity.');
        redirect('cart.php');
    }

    $stmt = $conn->prepare(
        'SELECT
            c.product_id,
            p.stock,
            p.active
         FROM cart c
         JOIN products p ON p.id = c.product_id
         WHERE c.id = ?
           AND c.user_id = ?
         LIMIT 1'
    );

    $stmt->bind_param(
        'ii',
        $cartId,
        $uid
    );

    $stmt->execute();

    $item = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$item) {
        flash('error', 'Cart item not found.');
        redirect('cart.php');
    }

    if (!(int) $item['active']) {
        flash('error', 'This product is no longer available.');
        redirect('cart.php');
    }

    $stock = (int) $item['stock'];

    if ($stock <= 0) {
        flash('error', 'This product is currently out of stock.');
        redirect('cart.php');
    }

    if ($quantity > MAX_CART_QUANTITY || $quantity > $stock) {
        flash(
            'error',
            'Quantity must be between 1 and ' . MAX_CART_QUANTITY . ' and cannot exceed current stock (' . $stock . ').'
        );

        redirect('cart.php');
    }

    $update = $conn->prepare(
        'UPDATE cart
         SET quantity = ?
         WHERE id = ?
           AND user_id = ?'
    );

    $update->bind_param(
        'iii',
        $quantity,
        $cartId,
        $uid
    );

    $update->execute();
    $update->close();

    flash('success', 'Cart quantity updated.');

    redirect('cart.php');
}


/*
|--------------------------------------------------------------------------
| ADD CUSTOMIZED PRODUCT
|--------------------------------------------------------------------------
*/

if ($action !== 'add') {
    flash('error', 'Invalid cart action.');
    redirect('cart.php');
}


$productId = (int) ($_POST['product_id'] ?? 0);
$quantity = (int) ($_POST['quantity'] ?? 1);

$wrapperColor  = trim($_POST['wrapper_color'] ?? '');
$wrapperDesign = trim($_POST['wrapper_design'] ?? 'Plain');
$ribbon = trim($_POST['ribbon'] ?? '');

$letterMessage = trim(
    $_POST['letter_message'] ?? ''
);

$flowersJson = $_POST['flowers_data'] ?? '[]';


/*
|--------------------------------------------------------------------------
| BASIC VALIDATION
|--------------------------------------------------------------------------
*/

if ($productId <= 0) {
    flash('error', 'Invalid product.');
    redirect('shop.php');
}

if ($quantity < 1 || $quantity > MAX_CART_QUANTITY) {
    flash('error', 'Invalid quantity.');
    redirect('customize.php?id=' . $productId);
}


/*
|--------------------------------------------------------------------------
| PRODUCT
|--------------------------------------------------------------------------
*/

$productStmt = $conn->prepare(
    'SELECT
        id,
        name,
        price,
        category,
        stock,
        active
     FROM products
     WHERE id = ?
     LIMIT 1'
);

$productStmt->bind_param(
    'i',
    $productId
);

$productStmt->execute();

$product = $productStmt
    ->get_result()
    ->fetch_assoc();

$productStmt->close();

if (!$product) {
    flash('error', 'Product not found.');
    redirect('shop.php');
}

if (!(int) $product['active']) {
    flash('error', 'This product is no longer available.');
    redirect('shop.php');
}

$productStock = (int) $product['stock'];

if ($productStock <= 0) {
    flash('error', 'This product is currently out of stock.');
    redirect('customize.php?id=' . $productId);
}

if ($quantity > MAX_CART_QUANTITY || $quantity > $productStock) {
    flash(
        'error',
        'Only ' . $productStock . ' item(s) are currently available.'
    );

    redirect('customize.php?id=' . $productId);
}


/*
|--------------------------------------------------------------------------
| OPTIONS (prices live in catalog_options.php)
|--------------------------------------------------------------------------
*/

$catalog = require __DIR__ . '/catalog_options.php';


/*
|--------------------------------------------------------------------------
| VALIDATE WRAPPER (color + design)
|--------------------------------------------------------------------------
*/

$allowedWrappers = $catalog['wrappers'];
$allowedDesigns  = $catalog['designs'];

if (!isset($allowedWrappers[$wrapperColor])) {
    $wrapperColor = (string) array_key_first($allowedWrappers);
}

if (!isset($allowedDesigns[$wrapperDesign])) {
    $wrapperDesign = 'Plain';
}

$wrapperPrice =
    (float) $allowedWrappers[$wrapperColor][0] +
    (float) $allowedDesigns[$wrapperDesign];

$wrapper = $wrapperColor .
    ($wrapperDesign !== 'Plain' ? ' (' . $wrapperDesign . ')' : '');


/*
|--------------------------------------------------------------------------
| VALIDATE RIBBON
|--------------------------------------------------------------------------
*/

$allowedRibbons = $catalog['ribbons'];

if (!isset($allowedRibbons[$ribbon])) {
    $ribbon = (string) array_key_first($allowedRibbons);
}

$ribbonPrice = (float) $allowedRibbons[$ribbon][0];


/*
|--------------------------------------------------------------------------
| VALIDATE PERSONAL MESSAGE
|--------------------------------------------------------------------------
*/

if (strlen($letterMessage) > 500) {

    flash(
        'error',
        'The personal message is too long.'
    );

    redirect(
        'customize.php?id=' . $productId
    );
}


/*
|--------------------------------------------------------------------------
| FLOWERS (Satin Bouquet and Glitter only)
|--------------------------------------------------------------------------
|
| The chosen flower tier(s) REPLACE the base bouquet price. The price is
| always taken from catalog_options.php, never from the browser.
|
*/

$categoryKey = strtolower(
    trim((string) ($product['category'] ?? ''))
);

$flowerOptions = $catalog['flowers'][$categoryKey] ?? [];

$cleanFlowers = [];
$flowerTotal  = 0.0;
$flowerNotes  = [];

if (!empty($flowerOptions)) {

    $decodedFlowers = json_decode($flowersJson, true);

    if (!is_array($decodedFlowers)) {
        $decodedFlowers = [];
    }

    $seenTypes = [];

    foreach ($decodedFlowers as $choice) {

        if (!is_array($choice)) {
            continue;
        }

        $type  = trim((string) ($choice['type'] ?? ''));
        $count = (int) ($choice['count'] ?? 0);

        if (
            !isset($flowerOptions[$type]) ||
            isset($seenTypes[$type]) ||
            !isset($flowerOptions[$type]['tiers'][$count])
        ) {
            flash(
                'error',
                'Please choose a valid flower option.'
            );

            redirect('customize.php?id=' . $productId);
        }

        $seenTypes[$type] = true;

        $tierPrice = (float) $flowerOptions[$type]['tiers'][$count];

        $word = $count === 1
            ? $flowerOptions[$type]['one']
            : $flowerOptions[$type]['many'];

        $cleanFlowers[] = [
            'type'  => $type,
            'count' => $count,
            'price' => $tierPrice
        ];

        $flowerNotes[] = $count . ' ' . $word;
        $flowerTotal  += $tierPrice;
    }

    if (empty($cleanFlowers)) {

        flash(
            'error',
            'Please choose the flowers for your bouquet.'
        );

        redirect('customize.php?id=' . $productId);
    }
}


/*
|--------------------------------------------------------------------------
| CALCULATE CUSTOM PRICE
|--------------------------------------------------------------------------
*/

$basePrice = !empty($cleanFlowers)
    ? $flowerTotal
    : (float) $product['price'];

$customTotal = round(
    $basePrice +
    $wrapperPrice +
    $ribbonPrice,
    2
);

/*
 * Shown with the item in the cart and in orders,
 * the same way add-on notes were shown before.
 */
$cleanAddons = [];

if (!empty($flowerNotes)) {
    $cleanAddons['Flowers'] = [
        'price' => 0,
        'note'  => implode(' + ', $flowerNotes)
    ];
}


/*
|--------------------------------------------------------------------------
| SAVE ALL CUSTOMIZATION IN addons JSON
|--------------------------------------------------------------------------
|
| IMPORTANT:
| We do NOT use a separate cart.letter_message column.
|
| The personal message is stored inside the existing
| cart.addons JSON field.
|
*/

$customization = [
    'wrapper' => $wrapper,
    'wrapper_price' => $wrapperPrice,

    'ribbon' => $ribbon,
    'ribbon_price' => $ribbonPrice,

    'addons' => $cleanAddons,

    'flowers' => $cleanFlowers,
    'base_price' => $basePrice,

    'letter_message' => $letterMessage
];

$customizationJson = json_encode(
    $customization,
    JSON_UNESCAPED_UNICODE |
    JSON_UNESCAPED_SLASHES
);

if ($customizationJson === false) {

    flash(
        'error',
        'Unable to save your customization.'
    );

    redirect(
        'customize.php?id=' . $productId
    );
}


/*
|--------------------------------------------------------------------------
| CHECK FOR SAME CUSTOMIZATION
|--------------------------------------------------------------------------
*/

$findExisting = $conn->prepare(
    'SELECT
        id,
        quantity
     FROM cart
     WHERE user_id = ?
       AND product_id = ?
       AND wrapper = ?
       AND ribbon = ?
       AND addons = ?
     LIMIT 1'
);

$findExisting->bind_param(
    'iisss',
    $uid,
    $productId,
    $wrapper,
    $ribbon,
    $customizationJson
);

$findExisting->execute();

$existing = $findExisting
    ->get_result()
    ->fetch_assoc();

$findExisting->close();


/*
|--------------------------------------------------------------------------
| UPDATE EXISTING CART ITEM
|--------------------------------------------------------------------------
*/

if ($existing) {

    $existingId = (int) $existing['id'];

    $newQuantity =
        (int) $existing['quantity'] +
        $quantity;


    if ($newQuantity > $productStock) {

        flash(
            'error',
            'You cannot add that quantity. Only ' .
            $productStock .
            ' item(s) are available.'
        );

        redirect('cart.php');
    }


    $update = $conn->prepare(
        'UPDATE cart
         SET
            quantity = ?,
            custom_total = ?,
            addons = ?
         WHERE id = ?
           AND user_id = ?'
    );

    $update->bind_param(
        'idsii',
        $newQuantity,
        $customTotal,
        $customizationJson,
        $existingId,
        $uid
    );

    $update->execute();
    $update->close();


    flash(
        'success',
        'Your customized bouquet was updated in your cart.'
    );

    redirect('cart.php');
}


/*
|--------------------------------------------------------------------------
| INSERT NEW CART ITEM
|--------------------------------------------------------------------------
*/

$insert = $conn->prepare(
    'INSERT INTO cart
    (
        user_id,
        product_id,
        quantity,
        wrapper,
        ribbon,
        addons,
        custom_total
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        ?
    )'
);

$insert->bind_param(
    'iiisssd',
    $uid,
    $productId,
    $quantity,
    $wrapper,
    $ribbon,
    $customizationJson,
    $customTotal
);


if (!$insert->execute()) {

    $insert->close();

    flash(
        'error',
        'Unable to add the customized bouquet to your cart.'
    );

    redirect(
        'customize.php?id=' . $productId
    );
}

$insert->close();


/*
|--------------------------------------------------------------------------
| SUCCESS
|--------------------------------------------------------------------------
*/

flash(
    'success',
    'Your customized bouquet has been added to your cart.'
);

redirect('cart.php');