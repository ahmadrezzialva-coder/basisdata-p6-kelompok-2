<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Daftar Bahan Baku';
$activePage = 'bahan';

$search = trim($_GET['q'] ?? '');
$bahanList = [];
$queryError = null;

if ($pdo) {
    try {
        if ($search !== '') {
            $stmt = $pdo->prepare(
                "SELECT id_bahan, nama_bahan, stok_tersedia, satuan, stok_min
                 FROM bahan_baku
                 WHERE nama_bahan ILIKE :q
                 ORDER BY nama_bahan ASC"
            );
            $stmt->execute([':q' => '%' . $search . '%']);
        } else {
            $stmt = $pdo->prepare(
                "SELECT id_bahan, nama_bahan, stok_tersedia, satuan, stok_min
                 FROM bahan_baku
                 ORDER BY nama_bahan ASC"
            );
            $stmt->execute();
        }
        $bahanList = $stmt->fetchAll();
    } catch (PDOException $e) {
        $queryError = 'Gagal memuat daftar bahan baku: ' . $e->getMessage();
    }
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Daftar Bahan Baku</h1>
        <p class="mb-0" style="color: #4B5563;">Pantau ketersediaan bahan dapur dan batas stok minimum harian.</p>
    </div>
    <a href="create.php" class="btn btn-accent px-3">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        <span>Tambah Bahan Baku</span>
    </a>
</div>

<?php if ($queryError): ?>
    <div class="alert alert-danger rounded-3" role="alert"><?= e($queryError) ?></div>
<?php endif; ?>

<div class="card rounded-3 shadow-sm border-0">
    <div class="card-body p-3 p-md-4">
        <form method="GET" action="index.php" class="row g-2 align-items-end mb-4">
            <div class="col-sm-8 col-md-5">
                <label for="cari_bahan" class="form-label small fw-semibold mb-1">Cari Nama Bahan</label>
                <input type="search" class="form-control" id="cari_bahan" name="q"
                       value="<?= e($search) ?>" placeholder="Ketik nama bahan...">
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-outline-secondary btn-touch px-3">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span>Cari</span>
                </button>
                <?php if ($search !== ''): ?>
                    <a href="index.php" class="btn btn-outline-dark btn-touch px-3">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <?php if (empty($bahanList)): ?>
            <div class="text-center py-5">
                <i class="bi bi-box-seam fs-1 mb-2 d-block" style="color: #4B5563;" aria-hidden="true"></i>
                <?php if ($search !== ''): ?>
                    <h2 class="h5 fw-semibold mb-1">Bahan baku tidak ditemukan</h2>
                    <p class="mb-3" style="color: #4B5563;">Tidak ada bahan baku yang cocok dengan kata kunci "<?= e($search) ?>".</p>
                    <a href="index.php" class="btn btn-outline-secondary btn-touch px-3">Tampilkan Semua Bahan</a>
                <?php else: ?>
                    <h2 class="h5 fw-semibold mb-1">Belum ada data bahan baku</h2>
                    <p class="mb-3" style="color: #4B5563;">Tambahkan bahan baku pertama untuk mulai memantau stok dapur.</p>
                    <a href="create.php" class="btn btn-accent px-3">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        <span>Tambah Bahan Pertama</span>
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Nama Bahan</th>
                            <th scope="col" class="text-end">Stok Tersedia</th>
                            <th scope="col" class="text-end">Stok Minimum</th>
                            <th scope="col">Satuan</th>
                            <th scope="col">Status Stok</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bahanList as $row): ?>
                            <?php
                            $stokTersedia = (float) $row['stok_tersedia'];
                            $stokMin = (float) $row['stok_min'];
                            $isMenipis = $stokTersedia <= $stokMin;
                            $fmtTersedia = rtrim(rtrim(number_format($stokTersedia, 2, ',', '.'), '0'), ',');
                            $fmtMin = rtrim(rtrim(number_format($stokMin, 2, ',', '.'), '0'), ',');
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= e($row['nama_bahan']) ?></td>
                                <td class="text-end angka fw-semibold"><?= e($fmtTersedia) ?></td>
                                <td class="text-end angka"><?= e($fmtMin) ?></td>
                                <td><?= e($row['satuan']) ?></td>
                                <td>
                                    <?php if ($isMenipis): ?>
                                        <span class="badge rounded-pill px-3 py-2 status-belum">
                                            <i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i>
                                            Stok Menipis
                                        </span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill px-3 py-2 status-tersedia">
                                            <i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                                            Aman
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <a href="edit.php?id=<?= (int) $row['id_bahan'] ?>" class="btn btn-outline-secondary btn-sm btn-touch px-3" aria-label="Ubah bahan <?= e($row['nama_bahan']) ?>">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                            <span>Ubah</span>
                                        </a>
                                        <a href="delete.php?id=<?= (int) $row['id_bahan'] ?>"
                                           class="btn btn-outline-danger btn-sm btn-touch px-3"
                                           onclick="return confirm('Yakin ingin menghapus data ini?');"
                                           aria-label="Hapus bahan <?= e($row['nama_bahan']) ?>">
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
