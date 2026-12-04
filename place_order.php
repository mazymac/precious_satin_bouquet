<?php

require_once 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('checkout.php');
}

verify_csrf();

$uid = (int) user()['id'];


/*
|--------------------------------------------------------------------------
| DELIVERY INFORMATION
|--------------------------------------------------------------------------
*/

$addressLine = trim($_POST['address_line'] ?? '');
$barangay = trim($_POST['barangay'] ?? '');
$city = trim($_POST['city'] ?? '');
$province = trim($_POST['province'] ?? '');
$postalCode = trim($_POST['postal_code'] ?? '');
$deliveryInstructions = trim($_POST['delivery_instructions'] ?? '');

if (
    $addressLine === '' ||
    $barangay === '' ||
    $city === '' ||
    $province === ''
) {
    flash('error', 'Please complete your delivery address.');
    redirect('checkout.php');
}

if (
    strlen($addressLine) > 255 ||
    strlen($barangay) > 100 ||
    strlen($city) > 100 ||
    strlen($province) > 100 ||
    strlen($postalCode) > 20 ||
    strlen($deliveryInstructions) > 1000
) {
    flash('error', 'One or more delivery fields are too long.');
    redirect('checkout.php');
}


/*
|--------------------------------------------------------------------------
| CREATE COMPLETE DELIVERY ADDRESS
|--------------------------------------------------------------------------
*/

$addressParts = [
    $addressLine,
    'Barangay ' . $barangay,
    $city,
    $province
];

if ($postalCode !== '') {
    $addressParts[] = 'Postal Code ' . $postalCode;
}

$deliveryAddress = implode(', ', $addressParts);


/*
|--------------------------------------------------------------------------
| PAYMENT
|--------------------------------------------------------------------------
*/

$method = trim($_POST['payment_method'] ?? 'Cash on Delivery');

$allowedMethods = [
    'Cash on Delivery',
    'GCash'
];

if (!in_array($method, $allowedMethods, true)) {
    flash('error', 'Invalid payment method.');
    redirect('checkout.php');
}

$reference = trim($_POST['gcash_reference'] ?? '');
$notes = trim($_POST['notes'] ?? '');

if (strlen($notes) > 1000) {
    flash('error', 'The order note is too long.');
    redirect('checkout.php');
}


/*
|--------------------------------------------------------------------------
| GCASH PAYMENT PROOF
|--------------------------------------------------------------------------
*/

/*
 * The gcash_proof column is NOT NULL, so use an empty string
 * (not NULL) for Cash on Delivery orders.
 */
$gcashProofPath = '';

if ($method === 'GCash') {

    if ($reference === '') {
        flash('error', 'Please enter your GCash reference number.');
        redirect('checkout.php');
    }

    if (strlen($reference) > 80) {
        flash('error', 'The GCash reference number is too long.');
        redirect('checkout.php');
    }

    if (
        !isset($_FILES['gcash_proof']) ||
        $_FILES['gcash_proof']['error'] !== UPLOAD_ERR_OK
    ) {
        flash('error', 'Please upload your GCash payment proof.');
        redirect('checkout.php');
    }

    $file = $_FILES['gcash_proof'];

    if ((int) $file['size'] > 2 * 1024 * 1024) {
        flash('error', 'GCash payment proof must not exceed 2 MB.');
        redirect('checkout.php');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($allowedMimes[$mime])) {
        flash('error', 'GCash payment proof must be JPG, PNG, or WEBP.');
        redirect('checkout.php');
    }

    $uploadDir = __DIR__ . '/uploads/gcash/';

    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            flash('error', 'Unable to create the GCash upload folder.');
            redirect('checkout.php');
        }
    }

    $extension = $allowedMimes[$mime];

    $filename =
        'gcash_' .
        $uid .
        '_' .
        date('Ymd_His') .
        '_' .
        bin2hex(random_bytes(5)) .
        '.' .
        $extension;

    $destination = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        flash('error', 'Unable to save the GCash payment proof.');
        redirect('checkout.php');
    }

    $gcashProofPath = 'uploads/gcash/' . $filename;
}


/*
|--------------------------------------------------------------------------
| TRANSACTION
|--------------------------------------------------------------------------
*/

$conn->begin_transaction();

try {

    /*
     * Lock the customer's cart rows.
     */
    $cartStmt = $conn->prepare(
        'SELECT
            c.id,
            c.product_id,
            c.quantity,
            c.wrapper,
            c.ribbon,
            c.addons,
            c.custom_total,
            p.name,
            p.price,
            p.stock,
            p.active
         FROM cart c
         JOIN products p ON p.id = c.product_id
         WHERE c.user_id = ?
         FOR UPDATE'
    );

    $cartStmt->bind_param('i', $uid);
    $cartStmt->execute();

    $cartResult = $cartStmt->get_result();

    if ($cartResult->num_rows === 0) {
        throw new Exception('Your cart is empty.');
    }

    $cartItems = [];
    $total = 0.0;

    while ($item = $cartResult->fetch_assoc()) {

        if (!(int) $item['active']) {
            throw new Exception(
                'One of the products in your cart is no longer available.'
            );
        }

        $quantity = (int) $item['quantity'];

        if ($quantity < 1 || $quantity > MAX_CART_QUANTITY) {
            throw new Exception('Invalid product quantity.');
        }

        /*
         * IMPORTANT:
         * Stock is checked here but NOT deducted.
         *
         * Stock is deducted later by the admin when the order is approved.
         */
        if ((int) $item['stock'] < $quantity) {
            throw new Exception(
                'Not enough stock for "' .
                $item['name'] .
                '". Available stock: ' .
                (int) $item['stock']
            );
        }

        $unitPrice = $item['custom_total'] !== null
            ? (float) $item['custom_total']
            : (float) $item['price'];

        if ($unitPrice < 0) {
            throw new Exception('Invalid product price.');
        }

        $lineTotal = $unitPrice * $quantity;

        $customization = [];

        $decodedAddons = json_decode(
            $item['addons'] ?? '{}',
            true
        );

        if (is_array($decodedAddons)) {
            $customization = $decodedAddons;
        }

        /*
         * Preserve the cart customization structure.
         */
        if (!isset($customization['wrapper'])) {
            $customization['wrapper'] = $item['wrapper'] ?? '';
        }

        if (!isset($customization['ribbon'])) {
            $customization['ribbon'] = $item['ribbon'] ?? '';
        }

        if (!isset($customization['letter_message'])) {
            $customization['letter_message'] =
                $item['letter_message'] ?? '';
        }

        $cartItems[] = [
            'product_id' => (int) $item['product_id'],
            'product_name' => $item['name'],
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'customization' => $customization
        ];

        $total += $lineTotal;
    }


    $orderNo = 'TMP-' . strtoupper(bin2hex(random_bytes(12)));


    /*
     * Payment status
     */
    $paymentStatus = $method === 'GCash'
        ? 'Pending Verification'
        : 'Unpaid';


    /*
     * IMPORTANT:
     *
     * Order starts as Pending Approval.
     * No stock is deducted here.
     *
     * Latitude and longitude are intentionally saved as NULL.
     * The customer no longer enters those fields.
     */
    $orderStatus = 'Pending Approval';

    $orderNotes = $notes;

    if ($deliveryInstructions !== '') {

        if ($orderNotes !== '') {
            $orderNotes .= "\n\n";
        }

        $orderNotes .=
            'Delivery Instructions: ' .
            $deliveryInstructions;
    }


    /*
     * INSERT ORDER
     *
     * latitude and longitude are explicitly NULL.
     */
    $insertOrder = $conn->prepare(
        'INSERT INTO orders
        (
            user_id,
            order_no,
            total,
            payment_method,
            payment_status,
            order_status,
            delivery_address,
            latitude,
            longitude,
            notes,
            gcash_reference,
            gcash_proof
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            NULL,
            NULL,
            ?,
            ?,
            ?
        )'
    );

    $insertOrder->bind_param(
        'isdsssssss',
        $uid,
        $orderNo,
        $total,
        $method,
        $paymentStatus,
        $orderStatus,
        $deliveryAddress,
        $orderNotes,
        $reference,
        $gcashProofPath
    );

    if (!$insertOrder->execute()) {
        error_log('Order insert failed: ' . $insertOrder->error);

        throw new Exception(
            'Unable to create your order.'
        );
    }

    $orderId = (int) $conn->insert_id;

    $orderNo = 'ORD-' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT);
    $updateOrderNumber = $conn->prepare('UPDATE orders SET order_no=? WHERE id=?');
    if (!$updateOrderNumber) {
        throw new Exception('Unable to assign your order number.');
    }
    $updateOrderNumber->bind_param('si', $orderNo, $orderId);
    if (!$updateOrderNumber->execute()) {
        throw new Exception('Unable to assign your order number.');
    }
    $updateOrderNumber->close();

    /*
     * INSERT ORDER ITEMS
     */
    $insertItem = $conn->prepare(
        'INSERT INTO order_items
        (
            order_id,
            product_id,
            product_name,
            quantity,
            unit_price,
            customization
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            ?,
            ?
        )'
    );

    foreach ($cartItems as $item) {

        $customizationJson = json_encode(
            $item['customization'],
            JSON_UNESCAPED_UNICODE |
            JSON_UNESCAPED_SLASHES
        );

        if ($customizationJson === false) {
            $customizationJson = '{}';
        }

        $insertItem->bind_param(
            'iisids',
            $orderId,
            $item['product_id'],
            $item['product_name'],
            $item['quantity'],
            $item['unit_price'],
            $customizationJson
        );

        if (!$insertItem->execute()) {
            throw new Exception(
                'Unable to save one of the order items.'
            );
        }
    }


    /*
     * CLEAR CART
     */
    $clearCart = $conn->prepare(
        'DELETE FROM cart WHERE user_id = ?'
    );

    $clearCart->bind_param('i', $uid);
    $clearCart->execute();


    /*
     * CUSTOMER NOTIFICATION
     */
    $notificationMessage =
        'Your order ' .
        $orderNo .
        ' has been received and is waiting for admin approval.';

    if ($method === 'GCash') {
        $notificationMessage .=
            ' Your GCash payment is also pending verification.';
    }

    /*
     * This assumes the existing notifications table has:
     * user_id, title, message, is_read
     */
    $notificationStmt = $conn->prepare(
        'INSERT INTO notifications
        (
            user_id,
            title,
            message,
            is_read
        )
        VALUES
        (
            ?,
            ?,
            ?,
            0
        )'
    );

    $notificationTitle = 'Order Received';

    $notificationStmt->bind_param(
        'iss',
        $uid,
        $notificationTitle,
        $notificationMessage
    );

    $notificationStmt->execute();


    /*
     * COMMIT
     */
    $conn->commit();

    flash(
        'success',
        'Order ' . $orderNo . ' has been placed successfully.'
    );

    redirect(
        'order.php?id=' . $orderId
    );

} catch (Throwable $e) {

    $conn->rollback();

    /*
     * If GCash proof was uploaded but the transaction failed,
     * remove the uploaded file.
     */
    if ($gcashProofPath) {

        $uploadedFile =
            __DIR__ . '/' . $gcashProofPath;

        if (is_file($uploadedFile)) {
            @unlink($uploadedFile);
        }
    }

    flash(
        'error',
        $e->getMessage()
    );

    redirect('checkout.php');
}