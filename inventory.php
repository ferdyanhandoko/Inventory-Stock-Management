<?php
session_start();
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/inc/layout.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit();
}

$id_user = (int) $_SESSION['id_user'];

/* ------------------------------------------------------------------
   Data
   ------------------------------------------------------------------ */
function inv_query(mysqli $conn, string $sql, int $id_user): array
{
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id_user);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

$items = inv_query(
    $conn,
    "SELECT ID_Stock, Nama_Barang, Kategori, Jumlah_Barang, Satuan, Tanggal_Pembaruan
       FROM stock WHERE ID_User = ? ORDER BY Nama_Barang ASC",
    $id_user
);

$categories = inv_query(
    $conn,
    "SELECT DISTINCT Kategori FROM stock WHERE ID_User = ? ORDER BY Kategori ASC",
    $id_user
);

$totalUnits = array_sum(array_map(fn($r) => (int) $r['Jumlah_Barang'], $items));
$lowCount   = count(array_filter($items, fn($r) => (int) $r['Jumlah_Barang'] < 10));

/* Profile photo for the shell */
$photoQuery = $conn->prepare("SELECT Picture FROM user WHERE ID_User = ?");
$photoQuery->bind_param('i', $id_user);
$photoQuery->execute();
$pic = $photoQuery->get_result()->fetch_assoc()['Picture'] ?? '';
$photoQuery->close();

$PAGE = [
    'title'    => 'Inventory',
    'active'   => 'inventory.php',
    'heading'  => 'Inventory',
    'sub'      => count($items) . ' item' . (count($items) === 1 ? '' : 's') . ' · ' . number_format($totalUnits) . ' units on hand',
    'username' => $_SESSION['username'] ?? 'User',
    'photo'    => $pic ? 'picture/' . $pic : 'picture/default.png',
    'actions'  => '<a class="btn btn-ghost" href="update.php">' . icon('refresh') . 'Update stock</a>'
                . '<a class="btn" href="additem.php">' . icon('plus') . 'Add item</a>',
];
$PAGE['scripts'] = ['inventory.js'];

render_head($PAGE);
?>

<div class="toolbar">
    <div class="search-field">
        <?= icon('search') ?>
        <input class="input" type="search" name="search" id="stock-search"
               placeholder="Search items by name or category…" autocomplete="off"
               aria-label="Search items">
    </div>

    <select class="select" name="filter" id="stock-filter" aria-label="Filter by category">
        <option value="">All categories</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat['Kategori']) ?>"><?= e($cat['Kategori']) ?></option>
        <?php endforeach; ?>
    </select>

    <select class="select" name="sort" id="stock-sort" aria-label="Sort items">
        <option value="name">Sort: Name</option>
        <option value="qty-asc">Sort: Quantity ↑</option>
        <option value="qty-desc">Sort: Quantity ↓</option>
        <option value="recent">Sort: Recently updated</option>
    </select>
</div>

<?php if ($items): ?>
    <p class="result-meta" id="result-meta" aria-live="polite">
        Showing <strong><?= count($items) ?></strong> items
    </p>

    <div class="stock-grid" id="stock-grid">
        <?php foreach ($items as $item):
            $qty = (int) $item['Jumlah_Barang'];
            if ($qty <= 0) {
                $state = 'out';
                $label = 'Out of stock';
            } elseif ($qty < 10) {
                $state = 'low';
                $label = 'Low stock';
            } else {
                $state = 'ok';
                $label = 'In stock';
            }
            $pct = max(4, min(100, (int) round(($qty / 60) * 100)));
            ?>
            <article class="stock-card" data-name="<?= e(strtolower($item['Nama_Barang'])) ?>"
                     data-category="<?= e(strtolower($item['Kategori'])) ?>"
                     data-qty="<?= $qty ?>"
                     data-updated="<?= e(strtotime($item['Tanggal_Pembaruan'])) ?>">
                <div class="stock-card-top">
                    <div class="stock-identity">
                        <span class="stock-avatar"><?= e(mb_strtoupper(mb_substr($item['Nama_Barang'], 0, 1))) ?></span>
                        <div>
                            <h3 class="stock-name"><?= e($item['Nama_Barang']) ?></h3>
                            <span class="tag"><?= e($item['Kategori']) ?></span>
                        </div>
                    </div>
                    <span class="badge <?= $state ?>"><?= $label ?></span>
                </div>

                <div class="stock-metrics">
                    <div>
                        <span class="metric-label">Quantity</span>
                        <span class="metric-value mono-num"><?= $qty ?> <small><?= e($item['Satuan']) ?></small></span>
                    </div>
                    <div class="align-right">
                        <span class="metric-label">Updated</span>
                        <span class="metric-value metric-date"><?= e(date('d M Y', strtotime($item['Tanggal_Pembaruan']))) ?></span>
                    </div>
                </div>

                <div class="meter <?= $state === 'ok' ? '' : $state ?>" aria-hidden="true">
                    <span style="width: <?= $pct ?>%"></span>
                </div>

                <a class="stock-action" href="update.php?focus=<?= (int) $item['ID_Stock'] ?>">
                    <?= icon('refresh') ?> Adjust stock
                </a>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="empty-state" id="no-results" hidden>
        <span class="empty-ico"><?= icon('search') ?></span>
        <h3>No matches</h3>
        <p>Try a different keyword or clear the category filter.</p>
    </div>
<?php else: ?>
    <?= empty_state(
        'Your inventory is empty',
        'Add your first item to start tracking quantities, units and updates in one place.',
        'inventory',
        '<a class="btn" href="additem.php">' . icon('plus') . 'Add your first item</a>'
    ) ?>
<?php endif; ?>

<?php render_foot(); ?>
