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
$old     = ['nama_barang' => '', 'kategori' => '', 'jumlah_barang' => '', 'satuan' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['nama_barang']   = trim($_POST['nama_barang'] ?? '');
    $old['kategori']      = trim($_POST['kategori'] ?? '');
    $old['jumlah_barang'] = trim($_POST['jumlah_barang'] ?? '');
    $old['satuan']        = trim($_POST['satuan'] ?? '');

    $jumlah = filter_var($old['jumlah_barang'], FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0],
    ]);

    if ($old['nama_barang'] === '' || $old['kategori'] === '' || $old['satuan'] === '' || $jumlah === false) {
        $error = 'Please fill in every field with a valid quantity.';
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO stock (Nama_Barang, Kategori, Jumlah_Barang, Satuan, ID_User, Tanggal_Pembaruan)
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        $stmt->bind_param("ssisi", $old['nama_barang'], $old['kategori'], $jumlah, $old['satuan'], $id_user);

        if ($stmt->execute()) {
            $success = '“' . $old['nama_barang'] . '” was added to your inventory.';
            $old = ['nama_barang' => '', 'kategori' => '', 'jumlah_barang' => '', 'satuan' => ''];
        } else {
            $error = 'Could not add the item. Please try again.';
        }
        $stmt->close();
    }
}

/* Suggestions for category / unit so typing is faster */
function distinct_values(mysqli $conn, string $column, int $id_user): array
{
    $stmt = $conn->prepare("SELECT DISTINCT $column FROM stock WHERE ID_User = ? ORDER BY $column ASC LIMIT 40");
    $stmt->bind_param('i', $id_user);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return array_column($rows, $column);
}

$categories = distinct_values($conn, 'Kategori', $id_user);
$units      = distinct_values($conn, 'Satuan', $id_user);

$photoQuery = $conn->prepare("SELECT Picture FROM user WHERE ID_User = ?");
$photoQuery->bind_param('i', $id_user);
$photoQuery->execute();
$pic = $photoQuery->get_result()->fetch_assoc()['Picture'] ?? '';
$photoQuery->close();

$PAGE = [
    'title'    => 'Add Item',
    'active'   => 'additem.php',
    'heading'  => 'Add new item',
    'sub'      => 'Create a stock entry. You can adjust the quantity later from Update Stock.',
    'username' => $_SESSION['username'] ?? 'User',
    'photo'    => $pic ? 'picture/' . $pic : 'picture/default.png',
    'actions'  => '<a class="btn btn-ghost" href="inventory.php">' . icon('inventory') . 'View inventory</a>',
];

render_head($PAGE);
?>

<div class="form-layout">
    <section class="card form-card rise">
        <?php if ($success): ?>
            <div class="alert alert-ok" role="status"><?= icon('check') ?><span><?= e($success) ?></span></div>
        <?php elseif ($error): ?>
            <div class="alert alert-err" role="alert"><?= icon('alert') ?><span><?= e($error) ?></span></div>
        <?php endif; ?>

        <form method="POST" action="additem.php" class="item-form" novalidate>
            <div class="field">
                <label for="nama_barang">Item name</label>
                <input class="input" type="text" id="nama_barang" name="nama_barang"
                       value="<?= e($old['nama_barang']) ?>" placeholder="e.g. Arabica Coffee Beans"
                       maxlength="120" required>
            </div>

            <div class="form-row">
                <div class="field">
                    <label for="kategori">Category</label>
                    <input class="input" type="text" id="kategori" name="kategori" list="category-list"
                           value="<?= e($old['kategori']) ?>" placeholder="e.g. Beverages"
                           maxlength="80" required>
                    <datalist id="category-list">
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= e($c) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>

                <div class="field">
                    <label for="satuan">Unit</label>
                    <input class="input" type="text" id="satuan" name="satuan" list="unit-list"
                           value="<?= e($old['satuan']) ?>" placeholder="e.g. pcs, box, kg"
                           maxlength="40" required>
                    <datalist id="unit-list">
                        <?php foreach ($units as $u): ?>
                            <option value="<?= e($u) ?>"></option>
                        <?php endforeach; ?>
                    </datalist>
                </div>
            </div>

            <div class="field">
                <label for="jumlah_barang">Quantity</label>
                <input class="input" type="number" id="jumlah_barang" name="jumlah_barang"
                       value="<?= e($old['jumlah_barang']) ?>" placeholder="0" min="0" step="1" required>
                <span class="help">Opening balance for this item. Items under 10 units are flagged as low stock.</span>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn"><?= icon('plus') ?>Add item</button>
                <a class="btn btn-ghost" href="inventory.php">Cancel</a>
            </div>
        </form>
    </section>

    <aside class="card tips-card rise" style="animation-delay:.08s">
        <h2><?= icon('sparkle') ?> Good to know</h2>
        <ul>
            <li>
                <strong>Be consistent</strong>
                <span>Reuse the same category and unit names so filtering and reports stay clean.</span>
            </li>
            <li>
                <strong>Low stock is automatic</strong>
                <span>Any item below 10 units shows up in the dashboard “Needs attention” list.</span>
            </li>
            <li>
                <strong>Update, don’t re-create</strong>
                <span>Use Update Stock to add or subtract units — every change is timestamped.</span>
            </li>
        </ul>
    </aside>
</div>

<?php render_foot(); ?>
