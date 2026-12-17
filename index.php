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
   Dashboard metrics (all scoped to the signed-in user)
   ------------------------------------------------------------------ */
function scalar(mysqli $conn, string $sql, int $id_user)
{
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('i', $id_user);
    $stmt->execute();
    $value = $stmt->get_result()->fetch_row()[0] ?? 0;
    $stmt->close();
    return $value;
}

$totalItems = (int) scalar($conn, "SELECT COUNT(*) FROM stock WHERE ID_User = ?", $id_user);
$lowStock   = (int) scalar($conn, "SELECT COUNT(*) FROM stock WHERE ID_User = ? AND Jumlah_Barang < 10 AND Jumlah_Barang > 0", $id_user);
$outStock   = (int) scalar($conn, "SELECT COUNT(*) FROM stock WHERE ID_User = ? AND Jumlah_Barang = 0", $id_user);
$totalUnits = (int) scalar($conn, "SELECT COALESCE(SUM(Jumlah_Barang), 0) FROM stock WHERE ID_User = ?", $id_user);

$latest = $conn->prepare(
    "SELECT Nama_Barang, Jumlah_Barang, Satuan, Tanggal_Pembaruan
       FROM stock WHERE ID_User = ? ORDER BY Tanggal_Pembaruan DESC LIMIT 1"
);
$latest->bind_param('i', $id_user);
$latest->execute();
$latestItem = $latest->get_result()->fetch_assoc();
$latest->close();

$recent = $conn->prepare(
    "SELECT Nama_Barang, Kategori, Jumlah_Barang, Satuan, Tanggal_Pembaruan
       FROM stock WHERE ID_User = ? ORDER BY Tanggal_Pembaruan DESC LIMIT 6"
);
$recent->bind_param('i', $id_user);
$recent->execute();
$recentItems = $recent->get_result()->fetch_all(MYSQLI_ASSOC);
$recent->close();

$attention = $conn->prepare(
    "SELECT Nama_Barang, Kategori, Jumlah_Barang, Satuan
       FROM stock WHERE ID_User = ? AND Jumlah_Barang < 10
      ORDER BY Jumlah_Barang ASC LIMIT 5"
);
$attention->bind_param('i', $id_user);
$attention->execute();
$attentionItems = $attention->get_result()->fetch_all(MYSQLI_ASSOC);
$attention->close();

$username = $_SESSION['username'] ?? 'there';
$hour     = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

function stock_badge(int $qty): string
{
    if ($qty <= 0) return '<span class="badge out">Out of stock</span>';
    if ($qty < 10) return '<span class="badge low">Low stock</span>';
    return '<span class="badge ok">In stock</span>';
}

$PAGE = [
    'title'    => 'Dashboard',
    'active'   => 'index.php',
    'heading'  => $greeting . ', ' . $username,
    'sub'      => 'Here is what is happening with your stock today.',
    'username' => $username,
    'actions'  => '<a class="btn btn-ghost" href="update.php">' . icon('refresh') . 'Update stock</a>'
                . '<a class="btn" href="additem.php">' . icon('plus') . 'Add item</a>',
];
$PAGE['scripts'] = ['index.js'];

/* Profile photo for the shell */
$photoQuery = $conn->prepare("SELECT Picture FROM user WHERE ID_User = ?");
$photoQuery->bind_param('i', $id_user);
$photoQuery->execute();
$pic = $photoQuery->get_result()->fetch_assoc()['Picture'] ?? '';
$photoQuery->close();
$PAGE['photo'] = $pic ? 'picture/' . $pic : 'picture/default.png';

render_head($PAGE);
?>

<?php if ($outStock > 0): ?>
    <div class="alert alert-err" role="status">
        <?= icon('alert') ?>
        <span><?= $outStock ?> item<?= $outStock === 1 ? ' is' : 's are' ?> out of stock. Restock soon to avoid running dry.</span>
    </div>
<?php endif; ?>

<section class="kpi-grid" aria-label="Inventory summary">
    <article class="kpi rise">
        <span class="kpi-ico tone-clay"><?= icon('package') ?></span>
        <div class="kpi-body">
            <p class="kpi-label">Total items</p>
            <p class="kpi-value mono-num" data-count="<?= $totalItems ?>"><?= number_format($totalItems) ?></p>
            <p class="kpi-foot"><?= number_format($totalUnits) ?> units on hand</p>
        </div>
    </article>

    <article class="kpi rise" style="animation-delay:.05s">
        <span class="kpi-ico tone-amber"><?= icon('alert') ?></span>
        <div class="kpi-body">
            <p class="kpi-label">Low stock</p>
            <p class="kpi-value mono-num" data-count="<?= $lowStock ?>"><?= number_format($lowStock) ?></p>
            <p class="kpi-foot">Below 10 units</p>
        </div>
    </article>

    <article class="kpi rise" style="animation-delay:.1s">
        <span class="kpi-ico tone-red"><?= icon('box') ?></span>
        <div class="kpi-body">
            <p class="kpi-label">Out of stock</p>
            <p class="kpi-value mono-num"><?= number_format($outStock) ?></p>
            <p class="kpi-foot">Needs restocking</p>
        </div>
    </article>

    <article class="kpi rise" style="animation-delay:.15s">
        <span class="kpi-ico tone-green"><?= icon('clock') ?></span>
        <div class="kpi-body">
            <p class="kpi-label">Last update</p>
            <p class="kpi-value kpi-value-sm">
                <?= $latestItem ? e(date('d M Y', strtotime($latestItem['Tanggal_Pembaruan']))) : '—' ?>
            </p>
            <p class="kpi-foot"><?= $latestItem ? e(date('H:i', strtotime($latestItem['Tanggal_Pembaruan']))) : 'No activity yet' ?></p>
        </div>
    </article>
</section>

<div class="dash-grid">
    <section class="section mt-0" aria-labelledby="recent-title">
        <div class="section-head">
            <h2 id="recent-title">Recently updated</h2>
            <a class="link-arrow" href="inventory.php">View all <?= icon('arrow-up') ?></a>
        </div>

        <?php if ($recentItems): ?>
            <div class="table-card">
                <div class="table-scroll">
                    <table class="data table-recent">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Category</th>
                                <th>Quantity</th>
                                <th>Updated</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentItems as $row): ?>
                                <tr>
                                    <td class="cell-strong"><?= e($row['Nama_Barang']) ?></td>
                                    <td><span class="tag"><?= e($row['Kategori']) ?></span></td>
                                    <td class="mono-num"><?= (int) $row['Jumlah_Barang'] ?> <?= e($row['Satuan']) ?></td>
                                    <td class="muted nowrap"><?= e(date('d M, H:i', strtotime($row['Tanggal_Pembaruan']))) ?></td>
                                    <td><?= stock_badge((int) $row['Jumlah_Barang']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <?= empty_state(
                'No items yet',
                'Add your first item and SIGMA will start tracking quantities for you.',
                'box',
                '<a class="btn" href="additem.php">' . icon('plus') . 'Add your first item</a>'
            ) ?>
        <?php endif; ?>
    </section>

    <aside class="section mt-0" aria-labelledby="attention-title">
        <div class="section-head">
            <h2 id="attention-title">Needs attention</h2>
            <span class="hint">Under 10 units</span>
        </div>

        <div class="card attention-card">
            <?php if ($attentionItems): ?>
                <ul class="attention-list">
                    <?php foreach ($attentionItems as $item): ?>
                        <li>
                            <span class="dot <?= (int) $item['Jumlah_Barang'] === 0 ? 'dot-red' : 'dot-amber' ?>"></span>
                            <div class="attention-main">
                                <strong><?= e($item['Nama_Barang']) ?></strong>
                                <span><?= e($item['Kategori']) ?></span>
                            </div>
                            <span class="attention-qty mono-num"><?= (int) $item['Jumlah_Barang'] ?> <?= e($item['Satuan']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a class="attention-foot" href="update.php">Restock now <?= icon('arrow-up') ?></a>
            <?php else: ?>
                <div class="all-good">
                    <span class="tone-green"><?= icon('check') ?></span>
                    <p><strong>All stock healthy</strong><br>Nothing is running low right now.</p>
                </div>
            <?php endif; ?>
        </div>
    </aside>
</div>

<?php render_foot(); ?>
