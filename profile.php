<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/inc/layout.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

$id_user = (int) $_SESSION['id_user'];
$success = '';
$error   = '';

function current_user(mysqli $conn, int $id_user): array
{
    $stmt = $conn->prepare("SELECT * FROM user WHERE ID_User = ?");
    $stmt->bind_param('i', $id_user);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();
    return $user;
}

$user = current_user($conn, $id_user);

/* ------------------------------------------------------------------
   Profile / email update
   ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');

    if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a name and a valid email address.';
    } else {
        $dup = $conn->prepare("SELECT ID_User FROM user WHERE Email = ? AND ID_User <> ?");
        $dup->bind_param('si', $email, $id_user);
        $dup->execute();
        $taken = $dup->get_result()->num_rows > 0;
        $dup->close();

        if ($taken) {
            $error = 'That email is already used by another account.';
        } else {
            $upd = $conn->prepare("UPDATE user SET Username = ?, Email = ? WHERE ID_User = ?");
            $upd->bind_param('ssi', $username, $email, $id_user);

            if ($upd->execute()) {
                $_SESSION['username'] = $username;
                $success = 'Profile details saved.';
                $user = current_user($conn, $id_user);
            } else {
                $error = 'Could not update your profile. Please try again.';
            }
            $upd->close();
        }
    }
}

/* ------------------------------------------------------------------
   Password change
   ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $old     = $_POST['old_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify($old, $user['Password'])) {
        $error = 'Your current password is incorrect.';
    } elseif ($new !== $confirm) {
        $error = 'The new passwords do not match.';
    } elseif (strlen($new) < 8) {
        $error = 'New password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Z]/', $new)) {
        $error = 'New password must include at least one uppercase letter.';
    } elseif (!preg_match('/[a-z]/', $new)) {
        $error = 'New password must include at least one lowercase letter.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $upd  = $conn->prepare("UPDATE user SET Password = ? WHERE ID_User = ?");
        $upd->bind_param('si', $hash, $id_user);

        if ($upd->execute()) {
            $success = 'Password changed successfully.';
        } else {
            $error = 'Could not change your password. Please try again.';
        }
        $upd->close();
    }
}

/* ------------------------------------------------------------------
   Photo upload
   ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_picture'])) {
    $file = $_FILES['picture'] ?? null;

    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $error = 'Please choose an image to upload.';
    } elseif ($file['size'] > 2 * 1024 * 1024) {
        $error = 'Image is too large. Maximum size is 2 MB.';
    } else {
        $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['png', 'jpg', 'jpeg', 'gif', 'webp'];

        if (!in_array($ext, $allowed, true) || @getimagesize($file['tmp_name']) === false) {
            $error = 'Only PNG, JPG, GIF or WEBP images are allowed.';
        } else {
            $newName = 'user_' . $id_user . '.' . $ext;
            $dest    = __DIR__ . '/picture/' . $newName;

            if (move_uploaded_file($file['tmp_name'], $dest)) {
                $upd = $conn->prepare("UPDATE user SET Picture = ? WHERE ID_User = ?");
                $upd->bind_param('si', $newName, $id_user);
                $upd->execute();
                $upd->close();

                $success = 'Profile photo updated.';
                $user = current_user($conn, $id_user);
            } else {
                $error = 'Upload failed. Please check folder permissions.';
            }
        }
    }
}

$stats = $conn->prepare(
    "SELECT COUNT(*) AS items, COALESCE(SUM(Jumlah_Barang), 0) AS units,
            MAX(Tanggal_Pembaruan) AS last_update
       FROM stock WHERE ID_User = ?"
);
$stats->bind_param('i', $id_user);
$stats->execute();
$stat = $stats->get_result()->fetch_assoc() ?: ['items' => 0, 'units' => 0, 'last_update' => null];
$stats->close();

$photo = !empty($user['Picture']) ? 'picture/' . $user['Picture'] : 'picture/default.png';
$initials = strtoupper(mb_substr($user['Username'] ?? 'U', 0, 1));

$PAGE = [
    'title'    => 'Profile',
    'active'   => 'profile.php',
    'heading'  => 'Your profile',
    'sub'      => 'Manage your account details, photo and password.',
    'username' => $user['Username'] ?? 'User',
    'photo'    => $photo,
];
$PAGE['scripts'] = ['profile.js'];

render_head($PAGE);
?>

<?php if ($success): ?>
    <div class="alert alert-ok" role="status"><?= icon('check') ?><span><?= e($success) ?></span></div>
<?php elseif ($error): ?>
    <div class="alert alert-err" role="alert"><?= icon('alert') ?><span><?= e($error) ?></span></div>
<?php endif; ?>

<div class="profile-layout">
    <aside class="card profile-summary rise">
        <div class="profile-photo">
            <?php if (!empty($user['Picture'])): ?>
                <img src="<?= e($photo) ?>" alt="<?= e($user['Username'] ?? 'User') ?>">
            <?php else: ?>
                <span class="photo-fallback"><?= e($initials) ?></span>
            <?php endif; ?>
        </div>

        <h2 class="profile-name"><?= e($user['Username'] ?? 'User') ?></h2>
        <p class="profile-mail"><?= icon('mail') ?><?= e($user['Email'] ?? '—') ?></p>

        <dl class="profile-stats">
            <div>
                <dt>Items</dt>
                <dd class="mono-num"><?= number_format((int) $stat['items']) ?></dd>
            </div>
            <div>
                <dt>Units</dt>
                <dd class="mono-num"><?= number_format((int) $stat['units']) ?></dd>
            </div>
            <div>
                <dt>Updated</dt>
                <dd><?= $stat['last_update'] ? e(date('d M', strtotime($stat['last_update']))) : '—' ?></dd>
            </div>
        </dl>

        <form method="POST" enctype="multipart/form-data" class="photo-form">
            <input type="hidden" name="update_picture">
            <label class="btn btn-ghost btn-block photo-btn" for="picture-input">
                <?= icon('image') ?>Change photo
            </label>
            <input id="picture-input" type="file" name="picture" accept="image/png,image/jpeg,image/gif,image/webp"
                   required hidden data-autosubmit>
            <p class="help">PNG, JPG, GIF or WEBP · max 2 MB</p>
        </form>
    </aside>

    <div class="profile-forms">
        <section class="card form-card rise" style="animation-delay:.05s">
            <div class="card-head">
                <h2><?= icon('user') ?>Account details</h2>
                <p>Used across your dashboard and login.</p>
            </div>

            <form method="POST">
                <input type="hidden" name="update_profile">

                <div class="form-row">
                    <div class="field">
                        <label for="username">Username</label>
                        <input class="input" id="username" type="text" name="username"
                               value="<?= e($user['Username'] ?? '') ?>" maxlength="80" required>
                    </div>

                    <div class="field">
                        <label for="email">Email</label>
                        <input class="input" id="email" type="email" name="email"
                               value="<?= e($user['Email'] ?? '') ?>" maxlength="120" required>
                    </div>
                </div>

                <div class="card-foot">
                    <button type="submit" class="btn">Save changes</button>
                </div>
            </form>
        </section>

        <section class="card form-card rise" style="animation-delay:.1s">
            <div class="card-head">
                <h2><?= icon('lock') ?>Change password</h2>
                <p>At least 8 characters with uppercase and lowercase letters.</p>
            </div>

            <form method="POST">
                <input type="hidden" name="update_password">

                <div class="field">
                    <label for="old_password">Current password</label>
                    <input class="input" id="old_password" type="password" name="old_password"
                           autocomplete="current-password" required>
                </div>

                <div class="form-row mt-16">
                    <div class="field">
                        <label for="new_password">New password</label>
                        <input class="input" id="new_password" type="password" name="new_password"
                               autocomplete="new-password" required>
                    </div>

                    <div class="field">
                        <label for="confirm_password">Confirm new password</label>
                        <input class="input" id="confirm_password" type="password" name="confirm_password"
                               autocomplete="new-password" required>
                    </div>
                </div>

                <div class="card-foot">
                    <button type="submit" class="btn"><?= icon('shield') ?>Update password</button>
                </div>
            </form>
        </section>
    </div>
</div>

<?php render_foot(); ?>
