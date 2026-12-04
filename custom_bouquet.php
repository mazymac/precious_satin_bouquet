<?php
require_once 'config.php';

$next = 'custom_bouquet.php';
if (!user()) {
    redirect('login.php?next=' . rawurlencode($next));
}

$uid = (int) user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $flowers = trim($_POST['flowers'] ?? '');
    $colors = trim($_POST['colors'] ?? '');
    $wrapping = trim($_POST['wrapping'] ?? '');
    $ribbon = trim($_POST['ribbon'] ?? '');
    $size = trim($_POST['size'] ?? '');
    $occasion = trim($_POST['occasion'] ?? '');
    $budget = trim($_POST['budget'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if ($flowers === '' || $colors === '' || $occasion === '' || $budget === '') {
        flash('error', 'Please complete the flower, color, occasion, and budget fields.');
        redirect('custom_bouquet.php');
    }

    foreach ([$flowers,$colors,$wrapping,$ribbon,$size,$occasion,$budget] as $value) {
        if (mb_strlen($value) > 255) {
            flash('error', 'One or more custom bouquet fields are too long.');
            redirect('custom_bouquet.php');
        }
    }
    if (mb_strlen($notes) > 5000) {
        flash('error', 'Your custom bouquet description is too long.');
        redirect('custom_bouquet.php');
    }

    $name = trim((string)(user()['full_name'] ?? 'Customer'));
    $email = trim((string)(user()['email'] ?? ''));
    $subject = 'Custom Bouquet Request';
    $message = "CUSTOM BOUQUET REQUEST\n\n"
             . "Flowers / bouquet idea: {$flowers}\n"
             . "Preferred colors: {$colors}\n"
             . "Wrapping: " . ($wrapping !== '' ? $wrapping : 'No preference') . "\n"
             . "Ribbon: " . ($ribbon !== '' ? $ribbon : 'No preference') . "\n"
             . "Size: " . ($size !== '' ? $size : 'No preference') . "\n"
             . "Occasion: {$occasion}\n"
             . "Budget: {$budget}\n\n"
             . "Additional details:\n" . ($notes !== '' ? $notes : 'None');

    $attachment = null;
    if (isset($_FILES['inspiration']) && ($_FILES['inspiration']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['inspiration'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int)$file['size'] > MAX_UPLOAD_BYTES) {
            flash('error', 'The inspiration photo must be a valid image up to 2 MB.');
            redirect('custom_bouquet.php');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
        if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
            flash('error', 'Please upload a valid JPG, PNG, WebP, or GIF image.');
            redirect('custom_bouquet.php');
        }
        $dir = __DIR__ . '/uploads/messages/';
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            flash('error', 'The inspiration photo folder is unavailable.');
            redirect('custom_bouquet.php');
        }
        $fileName = 'inspiration_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
        if (!move_uploaded_file($file['tmp_name'], $dir . $fileName)) {
            flash('error', 'The inspiration photo could not be saved.');
            redirect('custom_bouquet.php');
        }
        $attachment = ['path'=>'uploads/messages/' . $fileName, 'name'=>$file['name'], 'mime'=>$mime, 'size'=>(int)$file['size'], 'absolute'=>$dir . $fileName];
    }

    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare('INSERT INTO messages (user_id,name,email,subject,message,status) VALUES (?,?,?,?,?,"New")');
        $stmt->bind_param('issss', $uid, $name, $email, $subject, $message);
        $stmt->execute();
        $messageId = (int)$conn->insert_id;
        $stmt->close();

        if ($attachment) {
            $a = $conn->prepare('INSERT INTO message_attachments (message_id,reply_id,sender_role,file_path,original_name,mime_type,file_size) VALUES (?,NULL,"customer",?,?,?,?)');
            $a->bind_param('isssi', $messageId, $attachment['path'], $attachment['name'], $attachment['mime'], $attachment['size']);
            $a->execute();
            $a->close();
        }
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        if ($attachment) @unlink($attachment['absolute']);
        error_log('Custom bouquet request error: ' . $e->getMessage());
        flash('error', 'Your custom bouquet request could not be sent. Please try again.');
        redirect('custom_bouquet.php');
    }

    flash('success', 'Your custom bouquet request has been sent to the owner.');
    redirect('messages.php?id=' . $messageId);
}

$page_title = 'Custom Bouquet · ' . SHOP_NAME;
require 'header.php';
?>
<style>
.custom-request{max-width:920px;margin:0 auto;padding:38px 22px 70px}.custom-request-head{margin-bottom:24px}.custom-request-head .eyebrow{font-size:10px;letter-spacing:.2em;color:#a66d83;font-weight:700}.custom-request-head h1{font:600 clamp(40px,6vw,58px)/1 'Cormorant Garamond',serif;color:#443a40;margin:7px 0}.custom-request-head p{color:#8d7e86;line-height:1.7;max-width:700px}.custom-request-card{background:#fff;border:1px solid #eadfe5;border-radius:20px;padding:24px;box-shadow:0 14px 40px rgba(70,48,61,.07)}.custom-grid{display:grid;grid-template-columns:1fr 1fr;gap:17px}.custom-field{display:flex;flex-direction:column;gap:7px}.custom-field.full{grid-column:1/-1}.custom-field label{font-size:12px;font-weight:750;color:#5b4d55}.custom-field input,.custom-field textarea,.custom-field select{width:100%;box-sizing:border-box;border:1px solid #dfd2d9;border-radius:12px;padding:12px;background:#fff;font:inherit;color:#4d4148}.custom-field textarea{min-height:135px;resize:vertical}.custom-field small{font-size:10px;color:#95868e}.custom-field input:focus,.custom-field textarea:focus,.custom-field select:focus{outline:none;border-color:#a66d83;box-shadow:0 0 0 4px rgba(166,109,131,.08)}.custom-upload{border:1px dashed #cbb3bf;background:#fcf7fa;border-radius:15px;padding:17px}.custom-upload input{padding:0;border:0}.custom-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:22px}@media(max-width:700px){.custom-grid{grid-template-columns:1fr}.custom-field.full{grid-column:auto}.custom-request-card{padding:17px}.custom-actions{flex-direction:column}.custom-actions .btn{width:100%}}
</style>
<main class="custom-request">
<div class="custom-request-head"><div class="eyebrow">PERSONAL BOUQUET SERVICE</div><h1>Tell Us Your Dream Bouquet</h1><p>Didn't find exactly what you want? Describe your idea below and send an inspiration photo. The owner will review it and discuss the design, price, and availability with you before you place an order.</p></div>
<div class="custom-request-card">
<form method="post" enctype="multipart/form-data">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<div class="custom-grid">
<div class="custom-field"><label>What flowers or bouquet style do you want? *</label><input name="flowers" maxlength="255" required placeholder="e.g. pink roses with baby's breath"></div>
<div class="custom-field"><label>Preferred colors *</label><input name="colors" maxlength="255" required placeholder="e.g. blush pink, white, and champagne"></div>
<div class="custom-field"><label>Wrapping</label><input name="wrapping" maxlength="255" placeholder="e.g. satin, lace, minimalist"></div>
<div class="custom-field"><label>Ribbon</label><input name="ribbon" maxlength="255" placeholder="e.g. ivory ribbon"></div>
<div class="custom-field"><label>Size</label><select name="size"><option value="">No preference</option><option>Small</option><option>Medium</option><option>Large</option><option>Extra large</option></select></div>
<div class="custom-field"><label>Occasion *</label><input name="occasion" maxlength="255" required placeholder="e.g. birthday, graduation, anniversary"></div>
<div class="custom-field"><label>Budget *</label><input name="budget" maxlength="255" required placeholder="e.g. ₱1,000–₱1,500"></div>
<div class="custom-field full"><label>Additional details</label><textarea name="notes" maxlength="5000" placeholder="Tell the owner anything else that matters: recipient, preferred arrangement, add-ons, message card, deadline, etc."></textarea></div>
<div class="custom-field full"><label>Inspiration photo</label><div class="custom-upload"><input type="file" name="inspiration" accept="image/jpeg,image/png,image/webp,image/gif"><small>Optional. JPG, PNG, WebP, or GIF · maximum 2 MB</small></div></div>
</div>
<div class="custom-actions"><a class="btn secondary" href="shop.php">Back to Collection</a><button class="btn" type="submit">Send Custom Request</button></div>
</form>
</div>
</main>
<?php require 'footer.php'; ?>
