<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Daftar Penjualan';
$activePage = 'penjualan';

$transaksi = [];
$queryError = null;

if ($pdo) {
    try {
        $sql = "SELECT t.id_penjualan, t.tgl_penjualan, t.total_bayar, t.metode_pembayaran,
                       t.status_pembayaran, t.status_pesanan,
                       p.nama_pelanggan, p.jenis_pelanggan
                FROM transaksi_penjualan t
                JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
                ORDER BY t.tgl_penjualan DESC, t.id_penjualan DESC";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $transaksi = $stmt->fetchAll();
    } catch (PDOException $e) {
        $queryError = 'Gagal memuat daftar transaksi: ' . $e->getMessage();
    }
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Daftar Penjualan</h1>
        <p class="mb-0" style="color: #4B5563;">Pantau nota transaksi, status pembayaran, dan progres pesanan pelanggan.</p>
    </div>
    <a href="create.php" class="btn btn-accent px-3">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        <span>Catat Penjualan</span>
    </a>
</div>

<?php if ($queryError): ?>
    <div class="alert alert-danger rounded-3" role="alert"><?= e($queryError) ?></div>
<?php endif; ?>

<div class="card rounded-3 shadow-sm border-0">
    <div class="card-body p-3 p-md-4">
        <?php if (empty($transaksi)): ?>
            <div class="text-center py-5">
                <i class="bi bi-receipt fs-1 mb-2 d-block" style="color: #4B5563;" aria-hidden="true"></i>
                <h2 class="h5 fw-semibold mb-1">Belum ada transaksi penjualan</h2>
                <p class="mb-3" style="color: #4B5563;">Catat nota penjualan pertama untuk mulai merekap pemasukan warung.</p>
                <a href="create.php" class="btn btn-accent px-3">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Buat Nota Penjualan</span>
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">No. Nota</th>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Pelanggan</th>
                            <th scope="col">Pembayaran</th>
                            <th scope="col" class="text-end">Total Bayar</th>
                            <th scope="col">Status Bayar</th>
                            <th scope="col">Status Pesanan</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transaksi as $row): ?>
                            <?php
                            $isLunas = $row['status_pembayaran'] === 'Lunas';
                            $pesananClass = match ($row['status_pesanan']) {
                                'Selesai' => 'status-selesai',
                                'Batal'   => 'status-batal',
                                default   => 'status-diproses',
                            };
                            ?>
                            <tr>
                                <td class="fw-semibold angka">#<?= (int) $row['id_penjualan'] ?></td>
                                <td class="small"><?= e(date('d/m/Y H:i', strtotime($row['tgl_penjualan']))) ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($row['nama_pelanggan']) ?></div>
                                    <div class="small" style="color: #4B5563;"><?= e($row['jenis_pelanggan']) ?></div>
                                </td>
                                <td><?= e($row['metode_pembayaran']) ?></td>
                                <td class="text-end fw-semibold angka"><?= e(rupiah((int) $row['total_bayar'])) ?></td>
                                <td>
                                    <span class="badge rounded-pill px-3 py-2 <?= $isLunas ? 'status-lunas' : 'status-belum' ?>">
                                        <i class="bi <?= $isLunas ? 'bi-check-circle' : 'bi-clock' ?> me-1" aria-hidden="true"></i>
                                        <?= e($row['status_pembayaran']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge rounded-pill px-3 py-2 <?= $pesananClass ?>">
                                        <?= e($row['status_pesanan']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-2">
                                        <a href="detail.php?id=<?= (int) $row['id_penjualan'] ?>" class="btn btn-outline-primary btn-sm btn-touch px-3" aria-label="Detail nota #<?= (int) $row['id_penjualan'] ?>">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                            <span>Detail</span>
                                        </a>
                                        <a href="edit.php?id=<?= (int) $row['id_penjualan'] ?>" class="btn btn-outline-secondary btn-sm btn-touch px-3" aria-label="Ubah status nota #<?= (int) $row['id_penjualan'] ?>">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                            <span>Ubah</span>
                                        </a>
                                        <a href="delete.php?id=<?= (int) $row['id_penjualan'] ?>"
                                           class="btn btn-outline-danger btn-sm btn-touch px-3"
                                           onclick="return confirm('Yakin ingin menghapus data ini?');"
                                           aria-label="Hapus nota #<?= (int) $row['id_penjualan'] ?>">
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
