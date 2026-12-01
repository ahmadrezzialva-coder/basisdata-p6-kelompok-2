<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Daftar Pemasok';
$activePage = 'pemasok';

$pemasokList = [];
$queryError = null;

if ($pdo) {
    try {
        $stmt = $pdo->prepare(
            "SELECT id_pemasok, nama_pemasok, kontak_person, no_telepon, alamat
             FROM pemasok
             ORDER BY nama_pemasok ASC"
        );
        $stmt->execute();
        $pemasokList = $stmt->fetchAll();
    } catch (PDOException $e) {
        $queryError = 'Gagal memuat daftar pemasok: ' . $e->getMessage();
    }
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Daftar Pemasok</h1>
        <p class="mb-0" style="color: #4B5563;">Kelola data toko atau supplier bahan baku warung.</p>
    </div>
    <a href="create.php" class="btn btn-accent px-3">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        <span>Tambah Pemasok</span>
    </a>
</div>

<?php if ($queryError): ?>
    <div class="alert alert-danger rounded-3" role="alert"><?= e($queryError) ?></div>
<?php endif; ?>

<div class="card rounded-3 shadow-sm border-0">
    <div class="card-body p-3 p-md-4">
        <?php if (empty($pemasokList)): ?>
            <div class="text-center py-5">
                <i class="bi bi-truck fs-1 mb-2 d-block" style="color: #4B5563;" aria-hidden="true"></i>
                <h2 class="h5 fw-semibold mb-1">Belum ada data pemasok</h2>
                <p class="mb-3" style="color: #4B5563;">Tambahkan pemasok pertama untuk mulai mencatat pembelian bahan baku.</p>
                <a href="create.php" class="btn btn-accent px-3">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Tambah Pemasok Pertama</span>
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Nama Pemasok</th>
                            <th scope="col">Kontak Person</th>
                            <th scope="col">No. Telepon</th>
                            <th scope="col">Alamat</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pemasokList as $row): ?>
                            <tr>
                                <td class="fw-semibold"><?= e($row['nama_pemasok']) ?></td>
                                <td><?= e($row['kontak_person'] ?: '-') ?></td>
                                <td class="angka"><?= e($row['no_telepon'] ?: '-') ?></td>
                                <td><?= e($row['alamat'] ?: '-') ?></td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <a href="edit.php?id=<?= (int) $row['id_pemasok'] ?>" class="btn btn-outline-secondary btn-sm btn-touch px-3" aria-label="Ubah pemasok <?= e($row['nama_pemasok']) ?>">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                            <span>Ubah</span>
                                        </a>
                                        <a href="delete.php?id=<?= (int) $row['id_pemasok'] ?>"
                                           class="btn btn-outline-danger btn-sm btn-touch px-3"
                                           onclick="return confirm('Yakin ingin menghapus data ini?');"
                                           aria-label="Hapus pemasok <?= e($row['nama_pemasok']) ?>">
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
