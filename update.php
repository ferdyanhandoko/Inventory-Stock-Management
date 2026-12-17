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

/* ------------------------------------------------------------------
   Adjust stock
   ------------------------------------------------------------------ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_stock'], $_POST['perubahan'], $_POST['aksi'])) {
    $id_stock  = (int) $_POST['id_stock'];
    $perubahan = (int) $_POST['perubahan'];
    $aksi      = $_POST['aksi'] === 'tambah' ? 'tambah' : 'kurang';

    if ($perubahan <= 0) {
        $error = 'Quantity must be greater than zero.';
    } else {
        $stmt = $conn->prepare("SELECT Nama_Barang, Jumlah_Barang FROM stock WHERE ID_Stock = ? AND ID_User = ?");
        $stmt->bind_param("ii", $id_stock, $id_user);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            $error = 'Item not found, or it does not belong to your account.';
        } else {
            $newQty = $aksi === 'tambah'
                ? (int) $row['Jumlah_Barang'] + $perubahan
                : max(0, (int) $row['Jumlah_Barang'] - $perubahan);

            $upd = $conn->prepare(
                "UPDATE stock SET Jumlah_Barang = ?, Tanggal_Pembaruan = NOW() WHERE ID_Stock = ? AND ID_User = ?"
            );
            $upd->bind_param("iii", $newQty, $id_stock, $id_user);

            if ($upd->execute()) {
                $sign = $aksi === 'tambah' ? '+' : '−';
                $success = '“' . $row['Nama_Barang'] . '” updated (' . $sign . $perubahan . ' → ' . $newQty . ' units).';
            } else {
                $error = 'Failed to update stock. Please try again.';
            }
            $upd->close();
        }
    }
}

/* ------------------------------------------------------------------
   Data
   ------------------------------------------------------------------ */
function upd_query(mysqli $conn, string $sql, int $id_user): array
{
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id_user);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

$items = upd_query(
    $conn,
    "SELECT ID_Stock, Nama_Barang, Kategori, Jumlah_Barang, Satuan, Tanggal_Pembaruan
       FROM stock WHERE ID_User = ? ORDER BY Nama_Barang ASC",
    $id_user
);

$categories = upd_query(
    $conn,
    "SELECT DISTINCT Kategori FROM stock WHERE ID_User = ? ORDER BY Kategori ASC",
    $id_user
);

$focus = isset($_GET['focus']) ? (int) $_GET['focus'] : 0;

$photoQuery = $conn->prepare("SELECT Picture FROM user WHERE ID_User = ?");
$photoQuery->bind_param('i', $id_user);
$photoQuery->execute();
$pic = $photoQuery->get_result()->fetch_assoc()['Picture'] ?? '';
$photoQuery->close();

$PAGE = [
    'title'    => 'Update Stock',
    'active'   => 'update.php',
    'heading'  => 'Update stock',
    'sub'      => 'Add incoming units or subtract sold stock. Every change updates the timestamp.',
    'username' => $_SESSION['username'] ?? 'User',
    'photo'    => $pic ? 'picture/' . $pic : 'picture/default.png',
    'actions'  => '<a class="btn btn-ghost" href="inventory.php">' . icon('inventory') . 'View inventory</a>',
];
$PAGE['scripts'] = ['update.js'];

render_head($PAGE);
?>

<?php if ($success): ?>
    <div class="alert alert-ok" role="status"><?= icon('check') ?><span><?= e($success) ?></span></div>
<?php elseif ($error): ?>
    <div class="alert alert-err" role="alert"><?= icon('alert') ?><span><?= e($error) ?></span></div>
<?php endif; ?>

<?php if ($items): ?>
    <div class="toolbar">
        <div class="search-field">
            <?= icon('search') ?>
            <input class="input" type="search" id="stock-search" placeholder="Search items…"
                   autocomplete="off" aria-label="Search items">
        </div>

        <select class="select" id="stock-filter" aria-label="Filter by category">
            <option value="">All categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= e($cat['Kategori']) ?>"><?= e($cat['Kategori']) ?></option>
            <?php endforeach; ?>
        </select>

        <span class="result-meta result-meta-inline" id="result-meta"></span>
    </div>

    <div class="table-card">
        <div class="table-scroll">
            <table class="data stock-table">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Category</th>
                        <th>Quantity</th>
                        <th>Updated</th>
                        <th class="th-adjust">Adjust stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $r):
                        $qty = (int) $r['Jumlah_Barang'];
                        ?>
                        <tr data-name="<?= e(strtolower($r['Nama_Barang'])) ?>"
                            data-category="<?= e(strtolower($r['Kategori'])) ?>"
                            class="<?= $focus === (int) $r['ID_Stock'] ? 'row-focus' : '' ?>"
                            id="row-<?= (int) $r['ID_Stock'] ?>">
                            <td data-label="Item" class="td-item">
                                <span class="cell-strong"><?= e($r['Nama_Barang']) ?></span>
                            </td>
                            <td data-label="Category" class="td-category"><span class="tag"><?= e($r['Kategori']) ?></span></td>
                            <td data-label="Quantity">
                                <span class="qty-pill <?= $qty === 0 ? 'qty-out' : ($qty < 10 ? 'qty-low' : '') ?>">
                                    <span class="mono-num"><?= $qty ?></span>
                                    <small><?= e($r['Satuan']) ?></small>
                                </span>
                            </td>
                            <td data-label="Updated" class="muted nowrap"><?= e(date('d M Y, H:i', strtotime($r['Tanggal_Pembaruan']))) ?></td>
                            <td class="td-adjust">
                                <form method="POST" class="adjust-form" onsubmit="return confirmUpdate(this);">
                                    <input type="hidden" name="id_stock" value="<?= (int) $r['ID_Stock'] ?>">

                                    <div class="stepper">
                                        <button type="button" class="stepper-btn" data-step="-1"
                                                aria-label="Decrease amount">−</button>
                                        <input class="input stepper-input" type="number" name="perubahan"
                                               value="1" min="1" step="1" aria-label="Amount">
                                        <button type="button" class="stepper-btn" data-step="1"
                                                aria-label="Increase amount">+</button>
                                    </div>

                                    <select class="select adjust-select" name="aksi" aria-label="Action">
                                        <option value="tambah">Add</option>
                                        <option value="kurang">Subtract</option>
                                    </select>

                                    <button type="submit" class="btn btn-sm"><?= icon('check') ?>Apply</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="empty-state" id="no-results" hidden>
        <span class="empty-ico"><?= icon('search') ?></span>
        <h3>No matches</h3>
        <p>Try a different keyword or clear the category filter.</p>
    </div>
<?php else: ?>
    <?= empty_state(
        'Nothing to update yet',
        'Once you add items to the inventory they will appear here so you can adjust quantities.',
        'refresh',
        '<a class="btn" href="additem.php">' . icon('plus') . 'Add an item</a>'
    ) ?>
<?php endif; ?>

<?php render_foot(); ?>
