<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/inc/icons.php';

if (isset($_SESSION['id_user'])) {
    header("Location: index.php");
    exit();
}

$error = '';
$email = '';

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM user WHERE EMAIL = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();

            if (password_verify($password, $user['Password'])) {
                session_regenerate_id(true);
                $_SESSION['id_user']  = $user['ID_User'];
                $_SESSION['username'] = $user['Username'];
                header("Location: index.php");
                exit();
            }
        }
        $error = 'Email or password is incorrect.';
        $stmt->close();
    }
}

$conn->close();

function e_auth($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · SIGMA</title>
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
                <h1>Know exactly what’s on your shelves.</h1>
                <p>Track quantities, spot low stock early and keep every store’s records in one calm, simple workspace.</p>
            </div>

            <ul class="auth-points">
                <li><?= icon('check') ?><span>Real-time quantity tracking per store</span></li>
                <li><?= icon('check') ?><span>Automatic low-stock flags under 10 units</span></li>
                <li><?= icon('check') ?><span>Clear recent-activity log on the dashboard</span></li>
            </ul>

            <p class="auth-copy">© <?= date('Y') ?> SIGMA</p>
        </section>

        <section class="auth-panel">
            <div class="auth-card">
                <header class="auth-head">
                    <h2>Welcome back</h2>
                    <p>Sign in to open your dashboard.</p>
                </header>

                <?php if ($flash): ?>
                    <div class="auth-alert ok" role="status">
                        <?= icon('check') ?><span><?= e_auth($flash) ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="auth-alert" role="alert">
                        <?= icon('alert') ?><span><?= e_auth($error) ?></span>
                    </div>
                <?php endif; ?>

                <form method="post" action="login.php" class="auth-form" novalidate>
                    <div class="auth-field">
                        <label for="email">Email address</label>
                        <input class="auth-input" name="email" type="email" id="email"
                               value="<?= e_auth($email) ?>" placeholder="you@store.com"
                               autocomplete="email" required autofocus>
                    </div>

                    <div class="auth-field">
                        <label for="password">Password</label>
                        <input class="auth-input" name="password" type="password" id="password"
                               placeholder="Enter your password" autocomplete="current-password" required>
                    </div>

                    <button class="auth-btn" type="submit">
                        Sign in <?= icon('logout') ?>
                    </button>
                </form>

                <p class="auth-switch">New to SIGMA? <a href="register.php">Create an account</a></p>
            </div>
        </section>
    </main>
</body>
</html>
