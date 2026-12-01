<?php
require_once __DIR__ . '/config/db.php';

$pageTitle = 'Dashboard';
$activePage = 'dashboard';

$pendapatanHariIni = 0;
$notaLunasHariIni = 0;
$totalPendapatan = 0;
$totalNotaLunas = 0;
$pesananAktif = 0;
$bahanMenipisCount = 0;
$menuTerlaris = [];
$saranBelanja = [];
$recentTransaksi = [];
$queryError = null;

if ($pdo) {
    try {
        $rowHariIni = $pdo->query(
            "SELECT COALESCE(SUM(total_bayar), 0) AS total, COUNT(*) AS jumlah
             FROM transaksi_penjualan
             WHERE status_pembayaran = 'Lunas'
               AND status_pesanan <> 'Batal'
               AND DATE(tgl_penjualan) = CURRENT_DATE"
        )->fetch();
        $pendapatanHariIni = (int) ($rowHariIni['total'] ?? 0);
        $notaLunasHariIni = (int) ($rowHariIni['jumlah'] ?? 0);

        $rowTotal = $pdo->query(
            "SELECT COALESCE(SUM(total_bayar), 0) AS total, COUNT(*) AS jumlah
             FROM transaksi_penjualan
             WHERE status_pembayaran = 'Lunas'
               AND status_pesanan <> 'Batal'"
        )->fetch();
        $totalPendapatan = (int) ($rowTotal['total'] ?? 0);
        $totalNotaLunas = (int) ($rowTotal['jumlah'] ?? 0);

        $pesananAktif = (int) $pdo->query(
            "SELECT COUNT(*)
             FROM transaksi_penjualan
             WHERE status_pesanan = 'Diproses'
                OR status_pembayaran = 'Belum Lunas'"
        )->fetchColumn();

        $bahanMenipisCount = (int) $pdo->query(
            "SELECT COUNT(*) FROM bahan_baku WHERE stok_tersedia <= stok_min"
        )->fetchColumn();

        $stmtTerlaris = $pdo->prepare(
            "SELECT m.nama_menu,
                    SUM(d.jumlah_porsi) AS total_porsi,
                    SUM(d.subtotal) AS total_omzet
             FROM detail_penjualan d
             JOIN menu m ON d.id_menu = m.id_menu
             JOIN transaksi_penjualan t ON d.id_penjualan = t.id_penjualan
             WHERE t.status_pesanan <> 'Batal'
             GROUP BY m.id_menu, m.nama_menu
             ORDER BY total_porsi DESC, total_omzet DESC
             LIMIT 5"
        );
        $stmtTerlaris->execute();
        $menuTerlaris = $stmtTerlaris->fetchAll();

        $stmtBelanja = $pdo->prepare(
            "SELECT id_bahan, nama_bahan, stok_tersedia, satuan, stok_min
             FROM bahan_baku
             WHERE stok_tersedia <= stok_min
             ORDER BY (stok_tersedia - stok_min) ASC, nama_bahan ASC
             LIMIT 5"
        );
        $stmtBelanja->execute();
        $saranBelanja = $stmtBelanja->fetchAll();

        $stmtRecent = $pdo->prepare(
            "SELECT t.id_penjualan, t.tgl_penjualan, t.total_bayar, t.metode_pembayaran,
                    t.status_pembayaran, t.status_pesanan,
                    p.nama_pelanggan, p.jenis_pelanggan
             FROM transaksi_penjualan t
             JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
             ORDER BY t.tgl_penjualan DESC, t.id_penjualan DESC
             LIMIT 5"
        );
        $stmtRecent->execute();
        $recentTransaksi = $stmtRecent->fetchAll();
    } catch (PDOException $e) {
        $queryError = 'Gagal memuat ringkasan dashboard: ' . $e->getMessage();
    }
}

require_once __DIR__ . '/layout/header.php';

$jamSekarang = (int) (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('G');
[$sapaan, $subjudul] = match (true) {
    $jamSekarang >= 3 && $jamSekarang <= 10  => [
        'Selamat Pagi',
        'Waktunya bersiap menyambut pelanggan sarapan! Semoga nasi uduk dan lauk hari ini laris manis.',
    ],
    $jamSekarang >= 11 && $jamSekarang <= 14 => [
        'Selamat Siang',
        'Semangat melayani jam makan siang! Pantau pesanan yang masuk dan pastikan stok dapur tetap aman.',
    ],
    $jamSekarang >= 15 && $jamSekarang <= 17 => [
        'Selamat Sore',
        'Sore yang hangat untuk sejenak mengecek rekap penjualan dan sisa stok bahan di dapur.',
    ],
    default                                  => [
        'Selamat Malam',
        'Terima kasih atas kerja keras hari ini! Mari tinjau rekap pendapatan dan daftar belanja untuk besok.',
    ],
};
?>

<?php if ($queryError): ?>
    <div class="alert alert-danger rounded-3 mb-4" role="alert"><?= e($queryError) ?></div>
<?php endif; ?>

<section class="card hero-banner shadow-sm border-0 mb-4" aria-label="Sambutan">
    <div class="card-body p-4">
        <h1 class="h3 fw-bold mb-1"><?= e($sapaan) ?>, Owner Warung Nasi Nani!</h1>
        <p class="mb-0" style="color: rgba(255, 255, 255, 0.9);"><?= e($subjudul) ?></p>
    </div>
</section>

<section class="mb-4" aria-label="Ringkasan metrik">
    <div class="row g-3">
        <div class="col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-3 p-md-4 d-flex align-items-center gap-3">
                    <span class="kpi-icon"><i class="bi bi-wallet2" aria-hidden="true"></i></span>
                    <div>
                        <div class="small fw-semibold mb-1" style="color: #4B5563;">Pendapatan Hari Ini</div>
                        <div class="h4 fw-bold mb-1 angka"><?= e(rupiah($pendapatanHariIni)) ?></div>
                        <div class="small fw-semibold" style="color: #14532D;">&uarr; <?= $notaLunasHariIni ?> nota lunas hari ini</div>
                    </div>
                </div>
                <i class="bi bi-wallet2 kpi-deco" aria-hidden="true"></i>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-3 p-md-4 d-flex align-items-center gap-3">
                    <span class="kpi-icon"><i class="bi bi-bar-chart-fill" aria-hidden="true"></i></span>
                    <div>
                        <div class="small fw-semibold mb-1" style="color: #4B5563;">Total Pendapatan (Lunas)</div>
                        <div class="h4 fw-bold mb-1 angka"><?= e(rupiah($totalPendapatan)) ?></div>
                        <div class="small fw-semibold" style="color: #14532D;">&uarr; Dari <?= $totalNotaLunas ?> transaksi lunas</div>
                    </div>
                </div>
                <i class="bi bi-bar-chart-fill kpi-deco" aria-hidden="true"></i>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-3 p-md-4 d-flex align-items-center gap-3">
                    <span class="kpi-icon"><i class="bi bi-receipt" aria-hidden="true"></i></span>
                    <div>
                        <div class="small fw-semibold mb-1" style="color: #4B5563;">Pesanan Aktif</div>
                        <div class="h4 fw-bold mb-1 angka"><?= $pesananAktif ?> Nota</div>
                        <div class="small fw-semibold" style="color: #9A3412;">&#9679; Sedang diproses</div>
                    </div>
                </div>
                <i class="bi bi-receipt kpi-deco" aria-hidden="true"></i>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card kpi-card shadow-sm h-100">
                <div class="card-body p-3 p-md-4 d-flex align-items-center gap-3">
                    <span class="kpi-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span>
                    <div>
                        <div class="small fw-semibold mb-1" style="color: #4B5563;">Bahan Stok Menipis</div>
                        <div class="h4 fw-bold mb-1 angka"><?= $bahanMenipisCount ?> Bahan</div>
                        <div class="small fw-semibold" style="color: #991B1B;">&#9679; Perlu segera dibeli</div>
                    </div>
                </div>
                <i class="bi bi-box-seam kpi-deco" aria-hidden="true"></i>
            </div>
        </div>
    </div>
</section>

<section class="mb-4" aria-label="Pintasan cepat">
    <h2 class="h6 fw-bold mb-3" style="color: #4B5563;">Pintasan Cepat</h2>
    <div class="row g-3">
        <div class="col-sm-6 col-xl-3">
            <a href="pembelian/create.php" class="card quick-tile rounded-3 shadow-sm p-3 h-100" style="background-color: #FFF7ED;">
                <span class="quick-icon" style="background-color: #FFEDD5; color: #7C2D12;">
                    <i class="bi bi-bag-plus" aria-hidden="true"></i>
                </span>
                <div>
                    <div class="fw-bold">Catat Pembelian</div>
                    <div class="small" style="color: #4B5563;">Belanja bahan &amp; restock</div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="menu/create.php" class="card quick-tile rounded-3 shadow-sm p-3 h-100" style="background-color: #ECFDF5;">
                <span class="quick-icon" style="background-color: #D1FAE5; color: #14532D;">
                    <i class="bi bi-journal-plus" aria-hidden="true"></i>
                </span>
                <div>
                    <div class="fw-bold">Tambah Menu</div>
                    <div class="small" style="color: #4B5563;">Makanan &amp; minuman baru</div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="bahan/create.php" class="card quick-tile rounded-3 shadow-sm p-3 h-100" style="background-color: #EFF6FF;">
                <span class="quick-icon" style="background-color: #DBEAFE; color: #1E40AF;">
                    <i class="bi bi-box-seam" aria-hidden="true"></i>
                </span>
                <div>
                    <div class="fw-bold">Tambah Bahan Baku</div>
                    <div class="small" style="color: #4B5563;">Daftarkan item bahan baru</div>
                </div>
            </a>
        </div>
        <div class="col-sm-6 col-xl-3">
            <a href="pemasok/create.php" class="card quick-tile rounded-3 shadow-sm p-3 h-100" style="background-color: #FEF3C7;">
                <span class="quick-icon" style="background-color: #FDE68A; color: #92400E;">
                    <i class="bi bi-truck" aria-hidden="true"></i>
                </span>
                <div>
                    <div class="fw-bold">Tambah Pemasok</div>
                    <div class="small" style="color: #4B5563;">Daftarkan agen/toko baru</div>
                </div>
            </a>
        </div>
    </div>
</section>

<div class="row g-4 mb-4">
    <section class="col-lg-6" aria-label="Menu terlaris">
        <div class="card rounded-3 shadow-sm border-0 h-100">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0">Menu Terlaris</h2>
                    <a href="menu/index.php" class="small fw-semibold text-decoration-none" style="color: #7C2D12;">Lihat katalog</a>
                </div>

                <?php if (empty($menuTerlaris)): ?>
                    <div class="text-center py-4">
                        <p class="mb-0" style="color: #4B5563;">Belum ada data penjualan menu yang tercatat.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Nama Menu</th>
                                    <th scope="col" class="text-center">Terjual</th>
                                    <th scope="col" class="text-end">Total Omzet</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($menuTerlaris as $item): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($item['nama_menu']) ?></td>
                                        <td class="text-center angka"><?= (int) $item['total_porsi'] ?> porsi</td>
                                        <td class="text-end fw-semibold angka"><?= e(rupiah((int) $item['total_omzet'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="col-lg-6" aria-label="Saran belanja bahan menipis">
        <div class="card rounded-3 shadow-sm border-0 h-100">
            <div class="card-body p-3 p-md-4 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h5 fw-bold mb-0">Saran Belanja</h2>
                    <a href="bahan/index.php" class="btn btn-outline-secondary btn-sm btn-touch px-3">
                        <span>Kelola Bahan</span>
                    </a>
                </div>

                <?php if (empty($saranBelanja)): ?>
                    <div class="text-center py-4 my-auto">
                        <i class="bi bi-check-circle fs-2 d-block mb-2" style="color: #14532D;" aria-hidden="true"></i>
                        <p class="mb-0" style="color: #4B5563;">Semua stok bahan baku masih di atas batas minimum.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">Nama Bahan</th>
                                    <th scope="col" class="text-end">Sisa Stok</th>
                                    <th scope="col" class="text-end">Batas Min.</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($saranBelanja as $b): ?>
                                    <?php
                                    $fmtSisa = rtrim(rtrim(number_format((float) $b['stok_tersedia'], 2, ',', '.'), '0'), ',');
                                    $fmtMin = rtrim(rtrim(number_format((float) $b['stok_min'], 2, ',', '.'), '0'), ',');
                                    ?>
                                    <tr>
                                        <td class="fw-semibold"><?= e($b['nama_bahan']) ?></td>
                                        <td class="text-end angka">
                                            <span class="badge rounded-pill px-2 py-1 status-belum">
                                                <?= e($fmtSisa . ' ' . $b['satuan']) ?>
                                            </span>
                                        </td>
                                        <td class="text-end angka" style="color: #4B5563;"><?= e($fmtMin . ' ' . $b['satuan']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<section class="card rounded-3 shadow-sm border-0" aria-label="Transaksi terbaru">
    <div class="card-body p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold mb-0">Transaksi Terbaru</h2>
            <a href="penjualan/index.php" class="small fw-semibold text-decoration-none" style="color: #7C2D12;">Lihat semua</a>
        </div>

        <?php if (empty($recentTransaksi)): ?>
            <div class="text-center py-4">
                <p class="mb-2" style="color: #4B5563;">Belum ada transaksi penjualan yang tercatat.</p>
                <a href="penjualan/create.php" class="btn btn-outline-secondary btn-sm btn-touch px-3">Catat Penjualan Pertama</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Nota</th>
                            <th scope="col">Pelanggan</th>
                            <th scope="col">Jenis</th>
                            <th scope="col">Metode</th>
                            <th scope="col" class="text-end pe-4">Total Bayar</th>
                            <th scope="col">Pembayaran</th>
                            <th scope="col">Pesanan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentTransaksi as $row): ?>
                            <?php
                            $isLunas = $row['status_pembayaran'] === 'Lunas';
                            $isLangsung = $row['jenis_pelanggan'] === 'Langsung';
                            $pesananClass = match ($row['status_pesanan']) {
                                'Selesai' => 'status-selesai',
                                'Batal'   => 'status-batal',
                                default   => 'status-diproses',
                            };
                            ?>
                            <tr>
                                <td>
                                    <a href="penjualan/detail.php?id=<?= (int) $row['id_penjualan'] ?>" class="fw-semibold text-decoration-none angka" style="color: #7C2D12;">
                                        #<?= (int) $row['id_penjualan'] ?>
                                    </a>
                                </td>
                                <td class="fw-semibold"><?= e($row['nama_pelanggan']) ?></td>
                                <td>
                                    <span class="badge rounded-pill px-2 py-1 <?= $isLangsung ? 'status-diproses' : 'status-tersedia' ?>">
                                        <?= e($row['jenis_pelanggan']) ?>
                                    </span>
                                </td>
                                <td><?= e($row['metode_pembayaran']) ?></td>
                                <td class="text-end pe-4 fw-semibold angka"><?= e(rupiah((int) $row['total_bayar'])) ?></td>
                                <td>
                                    <span class="badge rounded-pill px-2 py-1 <?= $isLunas ? 'status-lunas' : 'status-belum' ?>">
                                        <?= e($row['status_pembayaran']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge rounded-pill px-2 py-1 <?= $pesananClass ?>">
                                        <?= e($row['status_pesanan']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
