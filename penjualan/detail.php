<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Detail Penjualan';
$activePage = 'penjualan';

$idPenjualan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idPenjualan) {
    set_flash('warning', 'ID transaksi tidak valid.');
    header('Location: index.php');
    exit;
}

$transaksi = null;
$items = [];

if ($pdo) {
    try {
        $stmt = $pdo->prepare(
            "SELECT t.*, p.nama_pelanggan, p.no_telepon, p.jenis_pelanggan,
                    pw.alamat, pl.no_pesanan
             FROM transaksi_penjualan t
             JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
             LEFT JOIN pembeli_wa pw ON p.id_pelanggan = pw.id_pelanggan
             LEFT JOIN pembeli_langsung pl ON p.id_pelanggan = pl.id_pelanggan
             WHERE t.id_penjualan = :id"
        );
        $stmt->execute([':id' => $idPenjualan]);
        $transaksi = $stmt->fetch();

        if ($transaksi) {
            $stmtItems = $pdo->prepare(
                "SELECT d.jumlah_porsi, d.subtotal, d.request_pedas, d.request_suhu, m.nama_menu, m.harga_jual
                 FROM detail_penjualan d
                 JOIN menu m ON d.id_menu = m.id_menu
                 WHERE d.id_penjualan = :id
                 ORDER BY m.nama_menu"
            );
            $stmtItems->execute([':id' => $idPenjualan]);
            $items = $stmtItems->fetchAll();
        }
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal memuat detail transaksi: ' . $e->getMessage());
        header('Location: index.php');
        exit;
    }
}

if (!$transaksi) {
    set_flash('warning', 'Nota transaksi tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$isLunas = $transaksi['status_pembayaran'] === 'Lunas';
$pesananClass = match ($transaksi['status_pesanan']) {
    'Selesai' => 'status-selesai',
    'Batal'   => 'status-batal',
    default   => 'status-diproses',
};

require_once __DIR__ . '/../layout/header.php';
?>

<div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
    <div>
        <a href="index.php" class="btn btn-outline-secondary btn-sm btn-touch px-3 mb-2">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>Kembali ke Daftar Penjualan</span>
        </a>
        <h1 class="h3 fw-bold mb-0">Detail Nota #<?= (int) $transaksi['id_penjualan'] ?></h1>
    </div>
    <a href="edit.php?id=<?= (int) $transaksi['id_penjualan'] ?>" class="btn btn-accent px-3">
        <i class="bi bi-pencil" aria-hidden="true"></i>
        <span>Ubah Status</span>
    </a>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card rounded-3 shadow-sm border-0 h-100">
            <div class="card-body p-3 p-md-4">
                <h2 class="h5 fw-bold mb-3">Informasi Transaksi</h2>
                <dl class="row mb-0 gy-2">
                    <dt class="col-5 small" style="color: #4B5563;">Tanggal</dt>
                    <dd class="col-7 mb-0"><?= e(date('d/m/Y H:i', strtotime($transaksi['tgl_penjualan']))) ?></dd>

                    <dt class="col-5 small" style="color: #4B5563;">Pelanggan</dt>
                    <dd class="col-7 mb-0 fw-semibold"><?= e($transaksi['nama_pelanggan']) ?></dd>

                    <dt class="col-5 small" style="color: #4B5563;">Jenis Order</dt>
                    <dd class="col-7 mb-0"><?= e($transaksi['jenis_pelanggan']) ?></dd>

                    <dt class="col-5 small" style="color: #4B5563;">No. Telepon</dt>
                    <dd class="col-7 mb-0"><?= e($transaksi['no_telepon'] ?: '-') ?></dd>

                    <?php if ($transaksi['jenis_pelanggan'] === 'WhatsApp'): ?>
                        <dt class="col-5 small" style="color: #4B5563;">Alamat</dt>
                        <dd class="col-7 mb-0"><?= e($transaksi['alamat'] ?: '-') ?></dd>
                    <?php elseif ($transaksi['jenis_pelanggan'] === 'Langsung'): ?>
                        <dt class="col-5 small" style="color: #4B5563;">No. Pesanan</dt>
                        <dd class="col-7 mb-0"><?= e($transaksi['no_pesanan'] ?: '-') ?></dd>
                    <?php endif; ?>

                    <dt class="col-5 small" style="color: #4B5563;">Metode Bayar</dt>
                    <dd class="col-7 mb-0"><?= e($transaksi['metode_pembayaran']) ?></dd>

                    <dt class="col-5 small" style="color: #4B5563;">Pembayaran</dt>
                    <dd class="col-7 mb-0">
                        <span class="badge rounded-pill px-3 py-2 <?= $isLunas ? 'status-lunas' : 'status-belum' ?>">
                            <?= e($transaksi['status_pembayaran']) ?>
                        </span>
                    </dd>

                    <dt class="col-5 small" style="color: #4B5563;">Pesanan</dt>
                    <dd class="col-7 mb-0">
                        <span class="badge rounded-pill px-3 py-2 <?= $pesananClass ?>">
                            <?= e($transaksi['status_pesanan']) ?>
                        </span>
                    </dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card rounded-3 shadow-sm border-0">
            <div class="card-body p-3 p-md-4">
                <h2 class="h5 fw-bold mb-3">Rincian Item Pesanan</h2>
                <?php if (empty($items)): ?>
                    <p class="mb-0" style="color: #4B5563;">Tidak ada rincian item untuk nota ini.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Nama Menu</th>
                                    <th scope="col" class="text-end">Harga Satuan</th>
                                    <th scope="col" class="text-center">Jumlah</th>
                                    <th scope="col" class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= e($item['nama_menu']) ?></div>
                                            <?php if ($item['request_pedas'] !== null): ?>
                                                <div class="mt-1">
                                                    <span class="badge rounded-pill status-belum px-2 py-1">
                                                        Pedas Level <?= (int) $item['request_pedas'] ?>/5
                                                    </span>
                                                </div>
                                            <?php elseif (!empty($item['request_suhu'])): ?>
                                                <div class="mt-1">
                                                    <span class="badge rounded-pill status-diproses px-2 py-1">
                                                        Suhu: <?= e($item['request_suhu']) ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end angka"><?= e(rupiah((int) $item['harga_jual'])) ?></td>
                                        <td class="text-center angka"><?= (int) $item['jumlah_porsi'] ?></td>
                                        <td class="text-end angka fw-semibold"><?= e(rupiah((int) $item['subtotal'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="table-light">
                                    <th colspan="3" class="text-end">Total Bayar</th>
                                    <th class="text-end angka fs-5"><?= e(rupiah((int) $transaksi['total_bayar'])) ?></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
