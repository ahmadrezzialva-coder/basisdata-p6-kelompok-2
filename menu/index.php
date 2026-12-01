<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Daftar Menu';
$activePage = 'menu';

$menus = [];
$queryError = null;

if ($pdo) {
    try {
        $sql = "SELECT m.id_menu, m.nama_menu, m.harga_jual, m.deskripsi, m.stok_porsi, m.status_tersedia,
                       pm.tingkat_pedas, pn.tipe_suhu
                FROM menu m
                LEFT JOIN produk_makanan pm ON m.id_menu = pm.id_menu
                LEFT JOIN produk_minuman pn ON m.id_menu = pn.id_menu
                ORDER BY m.id_menu DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $menus = $stmt->fetchAll();
    } catch (PDOException $e) {
        $queryError = 'Gagal memuat daftar menu: ' . $e->getMessage();
    }
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Daftar Menu</h1>
        <p class="mb-0" style="color: #4B5563;">Kelola menu makanan, minuman, harga jual, dan stok porsi harian.</p>
    </div>
    <a href="create.php" class="btn btn-accent px-3">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        <span>Tambah Menu</span>
    </a>
</div>

<?php if ($queryError): ?>
    <div class="alert alert-danger rounded-3" role="alert"><?= e($queryError) ?></div>
<?php endif; ?>

<div class="card rounded-3 shadow-sm border-0">
    <div class="card-body p-3 p-md-4">
        <?php if (empty($menus)): ?>
            <div class="text-center py-5">
                <i class="bi bi-journal-x fs-1 mb-2 d-block" style="color: #4B5563;" aria-hidden="true"></i>
                <h2 class="h5 fw-semibold mb-1">Belum ada data menu</h2>
                <p class="mb-3" style="color: #4B5563;">Tambahkan menu makanan atau minuman pertama untuk mulai mencatat penjualan.</p>
                <a href="create.php" class="btn btn-accent px-3">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Tambah Menu Pertama</span>
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Nama Menu</th>
                            <th scope="col">Kategori</th>
                            <th scope="col" class="text-end">Harga Jual</th>
                            <th scope="col" class="text-center">Stok Porsi</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($menus as $row): ?>
                            <?php
                            $isTersedia = $row['status_tersedia'] === 'Tersedia';
                            if ($row['tingkat_pedas'] !== null) {
                                $kategoriText = 'Makanan (Pedas ' . (int) $row['tingkat_pedas'] . '/5)';
                            } elseif ($row['tipe_suhu'] !== null) {
                                $kategoriText = 'Minuman (' . e($row['tipe_suhu']) . ')';
                            } else {
                                $kategoriText = '-';
                            }
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($row['nama_menu']) ?></div>
                                    <?php if (!empty($row['deskripsi'])): ?>
                                        <div class="small" style="color: #4B5563;"><?= e($row['deskripsi']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= $kategoriText ?></td>
                                <td class="text-end angka fw-semibold"><?= e(rupiah((int) $row['harga_jual'])) ?></td>
                                <td class="text-center angka"><?= (int) $row['stok_porsi'] ?></td>
                                <td>
                                    <span class="badge rounded-pill px-3 py-2 <?= $isTersedia ? 'status-tersedia' : 'status-habis' ?>">
                                        <i class="bi <?= $isTersedia ? 'bi-check-circle' : 'bi-x-circle' ?> me-1" aria-hidden="true"></i>
                                        <?= e($row['status_tersedia']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <a href="edit.php?id=<?= (int) $row['id_menu'] ?>" class="btn btn-outline-secondary btn-sm btn-touch px-3" aria-label="Ubah menu <?= e($row['nama_menu']) ?>">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                            <span>Ubah</span>
                                        </a>
                                        <a href="delete.php?id=<?= (int) $row['id_menu'] ?>"
                                           class="btn btn-outline-danger btn-sm btn-touch px-3"
                                           onclick="return confirm('Yakin ingin menghapus data ini?');"
                                           aria-label="Hapus menu <?= e($row['nama_menu']) ?>">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                            <span>Hapus</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
