<?php
/**
 * Shared page shell for every authenticated view.
 *
 * Usage:
 *   $PAGE = ['title' => 'Dashboard', 'active' => 'index.php', 'heading' => '...', 'sub' => '...'];
 *   render_head($PAGE);      // <head> + topbar + sidebar open
 *   ... page content ...
 *   render_foot();           // closing tags + mobile drawer script
 */
require_once __DIR__ . '/icons.php';

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

function render_head(array $page): void
{
    $cssFile = $page['css'] ?? (str_replace('.php', '.css', $page['active'] ?? 'index.php'));
    $nav = [
        'index.php'     => ['Dashboard', 'grid'],
        'inventory.php' => ['Inventory', 'inventory'],
        'additem.php'   => ['Add Item', 'plus'],
        'update.php'    => ['Update Stock', 'refresh'],
        'profile.php'   => ['Profile', 'user'],
    ];

    $active   = $page['active'] ?? 'index.php';
    $photo    = $page['photo'] ?? '';
    $hasPhoto = $photo !== '' && $photo !== 'picture/default.png';
    $username = $page['username'] ?? ($_SESSION['username'] ?? 'User');
    $initial  = strtoupper(mb_substr(trim($username), 0, 1) ?: 'U');

    $avatar = $hasPhoto
        ? '<img src="' . e($photo) . '" alt="' . e($username) . '">'
        : '<span class="avatar-initial" aria-hidden="true">' . e($initial) . '</span>';
    $heading  = $page['heading'] ?? ($nav[$active][0] ?? 'Dashboard');
    $sub      = $page['sub'] ?? '';
    $initials = strtoupper(mb_substr(trim($username), 0, 1));
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page['title'] ?? 'SIGMA') ?> · SIGMA</title>
    <meta name="description" content="SIGMA — simple, fast inventory and stock management for small stores.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/app.css">
    <link rel="stylesheet" href="<?= e($cssFile) ?>">
</head>
<body class="app-body">
    <a class="skip-link" href="#main">Skip to content</a>

    <header class="topbar">
        <button class="icon-btn menu-btn" type="button" data-drawer-toggle aria-label="Open navigation" aria-expanded="false">
            <?= icon('menu') ?>
        </button>

        <a class="brand" href="index.php" aria-label="SIGMA home">
            <img src="assets/logo.png" alt="SIGMA" class="brand-logo">
        </a>

        <div class="topbar-right">
            <span class="topbar-date"><?= e(date('l, d F Y')) ?></span>
            <a class="avatar" href="profile.php" title="<?= e($username) ?>">
                <?= $avatar ?>
            </a>
        </div>
    </header>

    <div class="app-shell">
        <nav class="sidebar" id="sidebar" aria-label="Main navigation">
            <p class="sidebar-label">Workspace</p>
            <ul class="nav-list">
                <?php foreach ($nav as $href => [$label, $ico]): ?>
                    <li>
                        <a class="nav-item<?= $href === $active ? ' active' : '' ?>" href="<?= e($href) ?>"
                           <?= $href === $active ? 'aria-current="page"' : '' ?>>
                            <?= icon($ico) ?>
                            <span><?= e($label) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="sidebar-foot">
                <div class="user-chip">
                    <span class="chip-avatar"><?= $avatar ?></span>
                    <div>
                        <strong><?= e($username) ?></strong>
                        <span>Signed in</span>
                    </div>
                </div>
                <a class="nav-item danger" href="logout.php">
                    <?= icon('logout') ?>
                    <span>Logout</span>
                </a>
            </div>
        </nav>

        <div class="drawer-backdrop" data-drawer-toggle hidden></div>

        <main class="content" id="main">
            <div class="page-head">
                <div>
                    <h1><?= e($heading) ?></h1>
                    <?php if ($sub): ?><p class="page-sub"><?= e($sub) ?></p><?php endif; ?>
                </div>
                <?php if (!empty($page['actions'])): ?>
                    <div class="page-actions"><?= $page['actions'] ?></div>
                <?php endif; ?>
            </div>
    <?php
}

function render_foot(): void
{
    ?>
        </main>
    </div>
    <script src="assets/app.js" defer></script>
    <?php if (!empty($GLOBALS['PAGE']['scripts'])): ?>
        <?php foreach ((array) $GLOBALS['PAGE']['scripts'] as $src): ?>
            <script src="<?= e($src) ?>" defer></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
    <?php
}

/** Small reusable helper for the "empty state" block. */
function empty_state(string $title, string $text, string $ico = 'box', string $cta = ''): string
{
    return '<div class="empty-state">'
        . '<span class="empty-ico">' . icon($ico) . '</span>'
        . '<h3>' . e($title) . '</h3>'
        . '<p>' . e($text) . '</p>'
        . ($cta ? '<div class="empty-cta">' . $cta . '</div>' : '')
        . '</div>';
}
