<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Pembelian Bahan';
$activePage = 'pembelian';

$totalPengeluaran = 0;
$pembelianList = [];
$queryError = null;

if ($pdo) {
    try {
        $totalPengeluaran = (int) $pdo->query(
            "SELECT COALESCE(SUM(total_biaya), 0) FROM transaksi_pembelian"
        )->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT tp.id_pembelian, tp.tgl_pembelian, tp.jumlah_dibeli, tp.total_biaya,
                    p.nama_pemasok, b.nama_bahan, b.satuan
             FROM transaksi_pembelian tp
             JOIN pemasok p ON tp.id_pemasok = p.id_pemasok
             JOIN bahan_baku b ON tp.id_bahan = b.id_bahan
             ORDER BY tp.tgl_pembelian DESC, tp.id_pembelian DESC"
        );
        $stmt->execute();
        $pembelianList = $stmt->fetchAll();
    } catch (PDOException $e) {
        $queryError = 'Gagal memuat riwayat pembelian: ' . $e->getMessage();
    }
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Pembelian Bahan Baku</h1>
        <p class="mb-0" style="color: #4B5563;">Catat pengeluaran belanja bahan dapur dan pantau penambahan stok otomatis.</p>
    </div>
    <a href="create.php" class="btn btn-accent px-3">
        <i class="bi bi-plus-lg" aria-hidden="true"></i>
        <span>Catat Pembelian</span>
    </a>
</div>

<?php if ($queryError): ?>
    <div class="alert alert-danger rounded-3 mb-4" role="alert"><?= e($queryError) ?></div>
<?php endif; ?>

<div class="card rounded-3 shadow-sm border-0 mb-4" style="background-color: #7C2D12; color: #FFFFFF;">
    <div class="card-body p-3 p-md-4 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
        <div>
            <div class="small" style="color: rgba(255, 255, 255, 0.88);">Total Pengeluaran Pembelian</div>
            <div class="h2 fw-bold mb-0 angka"><?= e(rupiah($totalPengeluaran)) ?></div>
        </div>
        <div class="small" style="color: rgba(255, 255, 255, 0.85);">
            Akumulasi seluruh catatan belanja bahan baku
        </div>
    </div>
</div>

<div class="card rounded-3 shadow-sm border-0">
    <div class="card-body p-3 p-md-4">
        <?php if (empty($pembelianList)): ?>
            <div class="text-center py-5">
                <i class="bi bi-bag-plus fs-1 mb-2 d-block" style="color: #4B5563;" aria-hidden="true"></i>
                <h2 class="h5 fw-semibold mb-1">Belum ada riwayat pembelian</h2>
                <p class="mb-3" style="color: #4B5563;">Catat pembelian bahan baku pertama untuk menambah stok dapur dan merekap pengeluaran.</p>
                <a href="create.php" class="btn btn-accent px-3">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>Catat Pembelian Pertama</span>
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Tanggal</th>
                            <th scope="col">Pemasok</th>
                            <th scope="col">Bahan Baku</th>
                            <th scope="col" class="text-end">Jumlah Dibeli</th>
                            <th scope="col" class="text-end">Total Biaya</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pembelianList as $row): ?>
                            <?php
                            $fmtJumlah = rtrim(rtrim(number_format((float) $row['jumlah_dibeli'], 2, ',', '.'), '0'), ',');
                            ?>
                            <tr>
                                <td class="angka"><?= e(date('d/m/Y', strtotime($row['tgl_pembelian']))) ?></td>
                                <td class="fw-semibold"><?= e($row['nama_pemasok']) ?></td>
                                <td><?= e($row['nama_bahan']) ?></td>
                                <td class="text-end angka"><?= e($fmtJumlah . ' ' . $row['satuan']) ?></td>
                                <td class="text-end fw-semibold angka"><?= e(rupiah((int) $row['total_biaya'])) ?></td>
                                <td class="text-end">
                                    <a href="delete.php?id=<?= (int) $row['id_pembelian'] ?>"
                                       class="btn btn-outline-danger btn-sm btn-touch px-3"
                                       onclick="return confirm('Yakin ingin menghapus data ini? Stok bahan terkait akan ikut dikurangi.');"
                                       aria-label="Hapus pembelian <?= e($row['nama_bahan']) ?>">
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                        <span>Hapus</span>
                                    </a>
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
