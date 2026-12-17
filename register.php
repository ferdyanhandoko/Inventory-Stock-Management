<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/inc/icons.php';

if (isset($_SESSION['id_user'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$old   = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['username'] = trim($_POST['username'] ?? '');
    $old['email']    = trim($_POST['email'] ?? '');
    $password        = $_POST['password'] ?? '';
    $password2       = $_POST['password2'] ?? '';

    if ($old['username'] === '' || $old['email'] === '' || $password === '' || $password2 === '') {
        $error = 'All fields must be filled in.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $password2) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = 'Password must contain at least one lowercase letter.';
    } else {
        $check = $conn->prepare("SELECT ID_User FROM user WHERE Email = ?");
        $check->bind_param("s", $old['email']);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $error = 'That email is already registered. Try signing in instead.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $conn->prepare("INSERT INTO user (Username, Email, Password) VALUES (?, ?, ?)");
            $ins->bind_param("sss", $old['username'], $old['email'], $hash);

            if ($ins->execute()) {
                $_SESSION['flash'] = 'Account created. Please sign in to continue.';
                $ins->close();
                $check->close();
                $conn->close();
                header("Location: login.php");
                exit();
            }
            $error = 'Could not create your account. Please try again.';
            if (isset($ins)) {
                $ins->close();
            }
        }
        $check->close();
    }
}

$conn->close();

function e_reg($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create account · SIGMA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="login.css">
</head>
<body class="auth-body">
    <main class="auth-shell">
        <section class="auth-brand" aria-label="About SIGMA">
            <a class="auth-logo" href="login.php">
                <img src="assets/logo.png" alt="SIGMA">
            </a>

            <div class="auth-pitch">
                <span class="auth-eyebrow"><?= icon('sparkle') ?> Inventory &amp; stock management</span>
                <h1>One tidy place for every item you stock.</h1>
                <p>Create a free account and start recording stock in minutes — no spreadsheets, no guesswork.</p>
            </div>

            <ul class="auth-points">
                <li><?= icon('check') ?><span>Add items with category, quantity and unit</span></li>
                <li><?= icon('check') ?><span>Restock or subtract in a single click</span></li>
                <li><?= icon('check') ?><span>See what changed recently at a glance</span></li>
            </ul>

            <p class="auth-copy">© <?= date('Y') ?> SIGMA</p>
        </section>

        <section class="auth-panel">
            <div class="auth-card">
                <header class="auth-head">
                    <h2>Create your account</h2>
                    <p>It takes less than a minute.</p>
                </header>

                <?php if ($error): ?>
                    <div class="auth-alert" role="alert">
                        <?= icon('alert') ?><span><?= e_reg($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" action="register.php" class="auth-form" novalidate>
                    <div class="auth-field">
                        <label for="username">Username</label>
                        <input class="auth-input" name="username" type="text" id="username"
                               value="<?= e_reg($old['username']) ?>" placeholder="e.g. Alicia"
                               maxlength="80" autocomplete="username" required autofocus>
                    </div>

                    <div class="auth-field">
                        <label for="email">Email address</label>
                        <input class="auth-input" name="email" type="email" id="email"
                               value="<?= e_reg($old['email']) ?>" placeholder="you@store.com"
                               autocomplete="email" required>
                    </div>

                    <div class="auth-field">
                        <label for="password">Password</label>
                        <input class="auth-input" name="password" type="password" id="password"
                               placeholder="Create a password" autocomplete="new-password" required>
                        <ul class="auth-rules">
                            <li>8+ characters</li>
                            <li>One uppercase</li>
                            <li>One lowercase</li>
                        </ul>
                    </div>

                    <div class="auth-field">
                        <label for="password2">Confirm password</label>
                        <input class="auth-input" name="password2" type="password" id="password2"
                               placeholder="Repeat your password" autocomplete="new-password" required>
                    </div>

                    <button class="auth-btn" type="submit">
                        Create account <?= icon('logout') ?>
                    </button>
                </form>

                <p class="auth-switch">Already have an account? <a href="login.php">Sign in</a></p>
            </div>
        </section>
    </main>
</body>
</html>
