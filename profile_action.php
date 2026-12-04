<?php
require_once 'config.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('profile.php');
verify_csrf();

$uid = (int)user()['id'];

$name = trim($_POST['full_name'] ?? '');
$username = trim($_POST['username'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$phone = trim($_POST['phone'] ?? '');
$facebook = trim($_POST['facebook'] ?? '');
$gender = trim($_POST['gender'] ?? 'Prefer not to say');
$address = trim($_POST['address_line'] ?? '');
$barangay = trim($_POST['barangay'] ?? '');
$city = trim($_POST['city'] ?? '');
$province = trim($_POST['province'] ?? '');
$postal = trim($_POST['postal_code'] ?? '');

if ($name === '' || mb_strlen($name) > 150 ||
    !preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username) ||
    !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('error', 'Please check your name, username, and email.');
    redirect('profile.php');
}

if ($phone !== '' && !preg_match('/^\d{10,15}$/', $phone)) {
    flash('error', 'Please enter a valid phone number.');
    redirect('profile.php');
}

if (!in_array($gender, ['Female','Male','Prefer not to say'], true)) {
    $gender = 'Prefer not to say';
}

if (mb_strlen($facebook) > 255 || mb_strlen($address) > 255 ||
    mb_strlen($barangay) > 100 || mb_strlen($city) > 100 ||
    mb_strlen($province) > 100 || mb_strlen($postal) > 20) {
    flash('error', 'One or more profile fields are too long.');
    redirect('profile.php');
}

$lat = null;
$lng = null;
if (($_POST['latitude'] ?? '') !== '' && is_numeric($_POST['latitude'])) $lat = (float)$_POST['latitude'];
if (($_POST['longitude'] ?? '') !== '' && is_numeric($_POST['longitude'])) $lng = (float)$_POST['longitude'];

if ($lat !== null && ($lat < -90 || $lat > 90)) $lat = null;
if ($lng !== null && ($lng < -180 || $lng > 180)) $lng = null;

/* Prevent two accounts from taking the same username/email. */
$check = $conn->prepare(
    'SELECT id FROM users WHERE (username=? OR email=?) AND id<>? LIMIT 1'
);
$check->bind_param('ssi', $username, $email, $uid);
$check->execute();
if ($check->get_result()->num_rows > 0) {
    $check->close();
    flash('error', 'That username or email is already in use.');
    redirect('profile.php');
}
$check->close();

$avatar = (string)(user()['avatar'] ?? '');
$newAvatarFile = '';

if (isset($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $file = $_FILES['avatar'];

    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > MAX_UPLOAD_BYTES) {
        flash('error', 'Profile photo must be a valid image up to 2 MB.');
        redirect('profile.php');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];

    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        flash('error', 'Profile photo must be a valid JPG, PNG, or WebP image.');
        redirect('profile.php');
    }

    $uploadDir = __DIR__ . '/uploads/';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        flash('error', 'The profile photo folder is unavailable.');
        redirect('profile.php');
    }

    $newAvatarFile = 'avatar_' . bin2hex(random_bytes(12)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newAvatarFile)) {
        flash('error', 'The profile photo could not be saved.');
        redirect('profile.php');
    }

    $avatar = 'uploads/' . $newAvatarFile;
}

$newPassword = $_POST['new_password'] ?? '';
$currentPassword = $_POST['current_password'] ?? '';

$conn->begin_transaction();

try {
    $passwordHash = null;

    if ($newPassword !== '') {
        $passwordQuery = $conn->prepare('SELECT password_hash FROM users WHERE id=? FOR UPDATE');
        $passwordQuery->bind_param('i', $uid);
        $passwordQuery->execute();
        $account = $passwordQuery->get_result()->fetch_assoc();
        $passwordQuery->close();

        [$score, $tips] = password_score($newPassword);
        if (!$account || !password_verify($currentPassword, $account['password_hash']) || $score < 5) {
            throw new RuntimeException('Your current password is incorrect or the new password is not strong enough.');
        }

        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    }

    if ($passwordHash !== null) {
        $stmt = $conn->prepare(
            'UPDATE users SET full_name=?,username=?,email=?,phone=?,facebook=?,gender=?,avatar=?,address_line=?,barangay=?,city=?,province=?,postal_code=?,latitude=?,longitude=?,password_hash=? WHERE id=?'
        );
        $stmt->bind_param(
            'ssssssssssssddsi',
            $name,$username,$email,$phone,$facebook,$gender,$avatar,$address,$barangay,
            $city,$province,$postal,$lat,$lng,$passwordHash,$uid
        );
    } else {
        $stmt = $conn->prepare(
            'UPDATE users SET full_name=?,username=?,email=?,phone=?,facebook=?,gender=?,avatar=?,address_line=?,barangay=?,city=?,province=?,postal_code=?,latitude=?,longitude=? WHERE id=?'
        );
        $stmt->bind_param(
            'ssssssssssssddi',
            $name,$username,$email,$phone,$facebook,$gender,$avatar,$address,$barangay,
            $city,$province,$postal,$lat,$lng,$uid
        );
    }

    if (!$stmt->execute()) {
        throw new RuntimeException('Your profile could not be saved.');
    }
    $stmt->close();

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    if ($newAvatarFile !== '') @unlink(__DIR__ . '/' . $avatar);
    error_log('Profile update error: ' . $e->getMessage());
    flash('error', $e->getMessage());
    redirect('profile.php');
}

$q = $conn->prepare('SELECT * FROM users WHERE id=? LIMIT 1');
$q->bind_param('i', $uid);
$q->execute();
$_SESSION['user'] = $q->get_result()->fetch_assoc();
$q->close();

flash('success', 'Profile saved successfully.');
redirect('profile.php');
