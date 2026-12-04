<?php
require_once 'config.php';
require_login();

$uid = (int) user()['id'];

/* Keep photo messaging compatible with an existing installation. */
$conn->query("CREATE TABLE IF NOT EXISTS message_attachments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    message_id INT UNSIGNED NOT NULL,
    reply_id INT UNSIGNED DEFAULT NULL,
    sender_role ENUM('customer','admin') NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ma_message (message_id),
    INDEX idx_ma_reply (reply_id),
    INDEX idx_ma_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$uploadDir = __DIR__ . '/uploads/messages/';
$uploadWebPath = 'uploads/messages/';
if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);

function save_message_photo(mysqli $conn, int $messageId, int $replyId, string $role, array $file, string $uploadDir, string $uploadWebPath): bool {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return false;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The photo could not be uploaded.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new RuntimeException('Photo must be 5 MB or smaller.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Only valid JPG, PNG, WebP, or GIF images are allowed.');
    }

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('The message photo folder is unavailable.');
    }

    $safeName = 'msg_' . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $destination = $uploadDir . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('The photo could not be saved.');
    }

    $path = $uploadWebPath . $safeName;
    $original = mb_substr((string)($file['name'] ?? 'photo'), 0, 255);
    $size = (int)$file['size'];

    $stmt = $conn->prepare('INSERT INTO message_attachments (message_id, reply_id, sender_role, original_name, file_path, mime_type, file_size) VALUES (?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) {
        @unlink($destination);
        throw new RuntimeException('The photo attachment could not be recorded.');
    }
    $stmt->bind_param('iissssi', $messageId, $replyId, $role, $original, $path, $mime, $size);
    if (!$stmt->execute()) {
        $stmt->close();
        @unlink($destination);
        throw new RuntimeException('The photo attachment could not be saved.');
    }
    $stmt->close();
    return true;
}

/* Customer reply action: text, photo, or both. */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $messageId = (int) ($_POST['message_id'] ?? 0);
    $replyText = trim($_POST['message'] ?? '');
    $hasFile = isset($_FILES['photo']) && ($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    if ($messageId <= 0 || ($replyText === '' && !$hasFile)) {
        flash('error', 'Please enter a message or attach a photo.');
        redirect('messages.php' . ($messageId > 0 ? '?id=' . $messageId : ''));
    }

    if (mb_strlen($replyText) > 5000) {
        flash('error', 'Your message is too long.');
        redirect('messages.php?id=' . $messageId);
    }

    $check = $conn->prepare('SELECT id, subject FROM messages WHERE id = ? AND user_id = ? LIMIT 1');
    $check->bind_param('ii', $messageId, $uid);
    $check->execute();
    $thread = $check->get_result()->fetch_assoc();
    $check->close();

    if (!$thread) {
        flash('error', 'Message conversation not found.');
        redirect('messages.php');
    }

    $replyId = 0;
    try {
        $conn->begin_transaction();

        $role = 'customer';
        $reply = $conn->prepare('INSERT INTO message_replies (message_id, sender_role, sender_id, message) VALUES (?, ?, ?, ?)');
        $reply->bind_param('isis', $messageId, $role, $uid, $replyText);
        if (!$reply->execute()) throw new RuntimeException('Your reply could not be sent.');
        $replyId = (int)$conn->insert_id;
        $reply->close();

        if ($hasFile) {
            save_message_photo($conn, $messageId, $replyId, 'customer', $_FILES['photo'], $uploadDir, $uploadWebPath);
        }

        $status = 'New';
        $clear = $conn->prepare('UPDATE messages SET status = ?, read_at = NULL WHERE id = ? AND user_id = ?');
        $clear->bind_param('sii', $status, $messageId, $uid);
        $clear->execute();
        $clear->close();

        $conn->commit();
        flash('success', 'Your reply has been sent to the owner.');
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('Customer message reply error: ' . $e->getMessage());
        flash('error', $e->getMessage());
    }

    redirect('messages.php?id=' . $messageId);
}

$selectedId = (int) ($_GET['id'] ?? 0);
$selected = null;

if ($selectedId > 0) {
    $selectedQuery = $conn->prepare('SELECT id, subject, message, status, created_at, read_at, replied_at FROM messages WHERE id = ? AND user_id = ? LIMIT 1');
    $selectedQuery->bind_param('ii', $selectedId, $uid);
    $selectedQuery->execute();
    $selected = $selectedQuery->get_result()->fetch_assoc();
    $selectedQuery->close();
    if (!$selected) $selectedId = 0;
}

$list = $conn->prepare('SELECT m.id, m.subject, m.status, m.created_at, m.read_at, m.replied_at,
    (SELECT MAX(r.created_at) FROM message_replies r WHERE r.message_id=m.id AND r.sender_role="customer") AS last_customer_reply,
    (SELECT MAX(r.created_at) FROM message_replies r WHERE r.message_id=m.id) AS last_reply_at,
    (SELECT r.sender_role FROM message_replies r WHERE r.message_id=m.id ORDER BY r.created_at DESC, r.id DESC LIMIT 1) AS last_sender
    FROM messages m WHERE m.user_id=? ORDER BY COALESCE((SELECT MAX(r2.created_at) FROM message_replies r2 WHERE r2.message_id=m.id),m.created_at) DESC,m.id DESC');
$list->bind_param('i', $uid);
$list->execute();
$threads = $list->get_result();

$replies = null;
$attachments = [];
$originalAttachments = [];
if ($selectedId > 0) {
    $replyQuery = $conn->prepare('SELECT id, sender_role, message, created_at FROM message_replies WHERE message_id=? ORDER BY created_at ASC,id ASC');
    $replyQuery->bind_param('i', $selectedId);
    $replyQuery->execute();
    $replies = $replyQuery->get_result();

    $aq = $conn->prepare('SELECT id, reply_id, sender_role, original_name, file_path, mime_type, file_size, created_at FROM message_attachments WHERE message_id=? ORDER BY id ASC');
    $aq->bind_param('i', $selectedId);
    $aq->execute();
    $ar = $aq->get_result();
    while ($a = $ar->fetch_assoc()) {
        if (!empty($a['reply_id'])) $attachments[(int)$a['reply_id']][] = $a;
        else $originalAttachments[] = $a;
    }
    $aq->close();
}

$page_title = 'Messages · ' . SHOP_NAME;
require 'header.php';
?>
<style>
.customer-messages-shell{max-width:1180px;margin:0 auto;padding:38px 22px 70px}.customer-messages-head{margin-bottom:24px}.customer-messages-head .eyebrow{font-size:10px;letter-spacing:.2em;color:#a66d83;font-weight:700}.customer-messages-head h1{font:600 clamp(38px,5vw,56px)/1 'Cormorant Garamond',serif;color:#443a40;margin:7px 0}.customer-messages-head p{margin:0;color:#8d7e86;font-size:13px;line-height:1.7}.customer-message-layout{display:grid;grid-template-columns:330px minmax(0,1fr);gap:18px;align-items:start}.customer-thread-list,.customer-thread-panel{background:#fff;border:1px solid #eadfe5;border-radius:20px;box-shadow:0 14px 40px rgba(70,48,61,.07);overflow:hidden}.customer-thread-list-head,.customer-thread-panel-head{padding:17px 19px;border-bottom:1px solid #eadfe5;background:#fcf8fa}.customer-thread-list-head strong,.customer-thread-panel-head strong{font:600 22px 'Cormorant Garamond',serif;color:#51454d}.customer-thread{display:block;padding:16px 18px;border-bottom:1px solid #f1e9ed;text-decoration:none;color:#40373d}.customer-thread:hover{background:#fdf9fb}.customer-thread.active{background:#f7edf1}.customer-thread-title{display:flex;justify-content:space-between;gap:10px;align-items:flex-start}.customer-thread-title strong{font-size:13px;line-height:1.4}.customer-thread small{display:block;margin-top:6px;color:#978991;font-size:10px;line-height:1.5}.customer-thread-status{display:inline-flex;white-space:nowrap;padding:5px 8px;border-radius:999px;font-size:9px;font-weight:700}.customer-thread-status.unread{background:#faf2df;color:#856a3d}.customer-thread-status.read{background:#edf4ef;color:#5d7967}.customer-thread-status.replied{background:#f5e8ee;color:#86566a}.customer-thread-panel{min-height:520px}.customer-thread-empty{padding:70px 30px;text-align:center;color:#8d7e86}.customer-thread-empty h2{font:600 32px 'Cormorant Garamond',serif;color:#51454d;margin:0 0 7px}.thread-subject{font:600 28px 'Cormorant Garamond',serif;color:#51454d;margin:0 0 5px}.thread-meta{font-size:11px;color:#978991}.thread-body{padding:20px;display:grid;gap:14px;max-height:520px;overflow:auto;background:#fff}.thread-bubble{max-width:82%;padding:13px 15px;border-radius:16px;font-size:13px;line-height:1.65;overflow-wrap:anywhere}.thread-bubble.customer{margin-left:auto;background:#f6e9ef;color:#5c4650;border-bottom-right-radius:5px}.thread-bubble.admin{margin-right:auto;background:#f5f2f4;color:#51474d;border-bottom-left-radius:5px}.thread-bubble-meta{display:block;margin-top:6px;font-size:9px;opacity:.65}.thread-original{background:#fdf9fb;border:1px solid #eee3e8;padding:14px;border-radius:14px;white-space:pre-wrap;font-size:13px;line-height:1.65;color:#574b52}.message-photo{display:block;max-width:300px;max-height:300px;width:auto;height:auto;object-fit:cover;border-radius:12px;margin-top:9px;border:1px solid rgba(0,0,0,.08)}.photo-file{font-size:10px;opacity:.7;margin-top:6px;display:block}.thread-reply-form{padding:17px 20px;border-top:1px solid #eadfe5;background:#fcf8fa}.thread-reply-form textarea{width:100%;min-height:95px;resize:vertical;border:1px solid #eadfe5;border-radius:13px;padding:12px;background:#fff;outline:none}.thread-reply-form textarea:focus{border-color:#c7aab8;box-shadow:0 0 0 4px rgba(166,109,131,.08)}.photo-picker{display:flex;align-items:center;gap:10px;margin-top:10px}.photo-picker input{font-size:11px;max-width:100%}.thread-reply-actions{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:9px}.thread-reply-actions small{color:#978991;font-size:10px}@media(max-width:800px){.customer-message-layout{grid-template-columns:1fr}.customer-thread-list{max-height:330px;overflow:auto}.thread-body{max-height:none}.thread-bubble{max-width:92%}}

.message-text{white-space:pre-line;margin:0}
.message-attachment{display:block;width:fit-content;max-width:100%;margin-top:10px;text-decoration:none;color:inherit}
.message-attachment .message-photo{margin-top:0}
.thread-reply-form textarea{font-size:14px;line-height:1.5}
.photo-picker{flex-wrap:wrap;gap:8px 12px}
.photo-picker label{margin:0}
.photo-picker input[type=file]{width:auto;flex:1 1 230px;min-height:0;padding:9px 10px;font-size:12px}
.thread-reply-actions{margin-top:14px}
.thread-reply-actions small{line-height:1.5}
.thread-reply-actions .btn{white-space:nowrap;min-width:150px;flex-shrink:0}
@media(max-width:560px){.thread-reply-actions{flex-direction:column-reverse;align-items:stretch}.thread-reply-actions .btn{width:100%}}
</style>

<div class="customer-messages-shell">
    <div class="customer-messages-head"><div class="eyebrow">YOUR CONVERSATIONS</div><h1>Messages</h1><br><p>Chat with the owner and exchange inspiration or reference photos for your bouquet.</p></div>
    <div class="customer-message-layout">
        <aside class="customer-thread-list">
            <div class="customer-thread-list-head"><strong>Your conversations</strong></div>
            <?php if ($threads->num_rows === 0): ?>
                <div class="customer-thread-empty" style="padding:45px 20px"><h2>No messages yet</h2><p>When you contact the owner, your conversation will appear here.</p><a class="btn" href="contact.php">Send a message</a></div>
            <?php else: while ($thread = $threads->fetch_assoc()): ?>
                <?php $lastCustomerAt=$thread['last_customer_reply']?:$thread['created_at']; $isRead=!empty($thread['read_at'])&&strtotime($thread['read_at'])>=strtotime($lastCustomerAt); $hasAdminReply=$thread['last_sender']==='admin'; ?>
                <a class="customer-thread <?= $selectedId===(int)$thread['id']?'active':'' ?>" href="messages.php?id=<?= (int)$thread['id'] ?>"><div class="customer-thread-title"><strong><?= e($thread['subject']) ?></strong><?php if($hasAdminReply): ?><span class="customer-thread-status replied">OWNER REPLIED</span><?php elseif($isRead): ?><span class="customer-thread-status read">READ</span><?php else: ?><span class="customer-thread-status unread">NOT READ</span><?php endif; ?></div><small><?= e(date('M d, Y · h:i A',strtotime($thread['created_at']))) ?></small></a>
            <?php endwhile; endif; ?>
        </aside>
        <section class="customer-thread-panel">
        <?php if (!$selected): ?>
            <div class="customer-thread-empty"><div style="font-size:36px;margin-bottom:10px">✉</div><h2>Select a conversation</h2><p>Choose a conversation to chat with the owner.</p></div>
        <?php else: ?>
            <div class="customer-thread-panel-head"><h2 class="thread-subject"><?= e($selected['subject']) ?></h2><div class="thread-meta">Started <?= e(date('M d, Y · h:i A',strtotime($selected['created_at']))) ?></div></div>
            <div class="thread-body">
                <div class="thread-bubble customer"><div class="message-text"><?= e($selected['message']) ?></div><span class="thread-bubble-meta">You · <?= e(date('M d, Y · h:i A',strtotime($selected['created_at']))) ?></span>
                    <?php foreach($originalAttachments as $a): ?><a class="message-attachment" href="<?= e($a['file_path']) ?>" target="_blank" rel="noopener"><img class="message-photo" src="<?= e($a['file_path']) ?>" alt="Customer attachment"><span class="photo-file"><?= e($a['original_name']) ?></span></a><?php endforeach; ?>
                </div>
                <?php if ($replies): while ($reply=$replies->fetch_assoc()): ?>
                    <div class="thread-bubble <?= $reply['sender_role']==='admin'?'admin':'customer' ?>"><div class="message-text"><?= e($reply['message']) ?></div><span class="thread-bubble-meta"><?= $reply['sender_role']==='admin'?'Precious Satin Bouquet · Owner':'You' ?> · <?= e(date('M d, Y · h:i A',strtotime($reply['created_at']))) ?></span>
                        <?php foreach(($attachments[(int)$reply['id']]??[]) as $a): ?><a class="message-attachment" href="<?= e($a['file_path']) ?>" target="_blank" rel="noopener"><img class="message-photo" src="<?= e($a['file_path']) ?>" alt="Message attachment"><span class="photo-file"><?= e($a['original_name']) ?></span></a><?php endforeach; ?>
                    </div>
                <?php endwhile; endif; ?>
            </div>
            <form class="thread-reply-form" method="post" action="messages.php?id=<?= $selectedId ?>" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="message_id" value="<?= $selectedId ?>">
                <textarea name="message" maxlength="5000" placeholder="Reply to the owner..."></textarea>
                <div class="photo-picker"><label for="customerPhoto"><small>Photo</small></label><input id="customerPhoto" type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif"></div>
                <div class="thread-reply-actions"><small>Send a message, a photo, or both. JPG, PNG, WebP, or GIF · max 5 MB</small><button class="btn" type="submit">Send Reply</button></div>
            </form>
        <?php endif; ?>
        </section>
    </div>
</div>
<?php require 'footer.php'; ?>