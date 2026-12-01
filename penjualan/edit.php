<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Ubah Status Penjualan';
$activePage = 'penjualan';

$idPenjualan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idPenjualan) {
    set_flash('warning', 'ID transaksi tidak valid.');
    header('Location: index.php');
    exit;
}

$transaksi = null;
$errors = [];

if ($pdo) {
    try {
        $stmt = $pdo->prepare(
            "SELECT t.id_penjualan, t.total_bayar, t.status_pembayaran, t.status_pesanan, p.nama_pelanggan
             FROM transaksi_penjualan t
             JOIN pelanggan p ON t.id_pelanggan = p.id_pelanggan
             WHERE t.id_penjualan = :id"
        );
        $stmt->execute([':id' => $idPenjualan]);
        $transaksi = $stmt->fetch();
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal mengambil data transaksi: ' . $e->getMessage());
        header('Location: index.php');
        exit;
    }
}

if (!$transaksi) {
    set_flash('warning', 'Data transaksi tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$form = [
    'status_pembayaran' => $transaksi['status_pembayaran'],
    'status_pesanan' => $transaksi['status_pesanan'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $form['status_pembayaran'] = $_POST['status_pembayaran'] ?? '';
    $form['status_pesanan'] = $_POST['status_pesanan'] ?? '';

    if (!in_array($form['status_pembayaran'], ['Belum Lunas', 'Lunas'], true)) {
        $errors[] = 'Status pembayaran tidak valid.';
    }
    if (!in_array($form['status_pesanan'], ['Diproses', 'Selesai', 'Batal'], true)) {
        $errors[] = 'Status pesanan tidak valid.';
    }
    if ($form['status_pesanan'] === 'Selesai' && $form['status_pembayaran'] === 'Belum Lunas') {
        $errors[] = 'Pembaruan dibatalkan: pesanan tidak boleh berstatus Selesai apabila pembayaran masih Belum Lunas.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // 1. Kunci baris nota untuk memastikan status lama akurat
            $stmtCekStatus = $pdo->prepare(
                "SELECT status_pesanan
                 FROM transaksi_penjualan
                 WHERE id_penjualan = :id_penjualan
                 FOR UPDATE"
            );
            $stmtCekStatus->execute([':id_penjualan' => $idPenjualan]);
            $statusLama = $stmtCekStatus->fetchColumn();

            if ($statusLama === false) {
                throw new RuntimeException('Data transaksi tidak ditemukan.');
            }

            $statusBaru = $form['status_pesanan'];
            $pesanStok = '';

            // 2. Penyesuaian stok porsi & bahan baku resep jika terjadi transisi ke/dari status 'Batal'
            if ($statusLama !== $statusBaru && ($statusLama === 'Batal' || $statusBaru === 'Batal')) {
                $stmtItems = $pdo->prepare(
                    "SELECT id_menu, jumlah_porsi
                     FROM detail_penjualan
                     WHERE id_penjualan = :id_penjualan"
                );
                $stmtItems->execute([':id_penjualan' => $idPenjualan]);
                $itemsNota = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

                // Hitung total kebutuhan bahan baku dari tabel resep untuk seluruh item nota
                $stmtResepMenu = $pdo->prepare(
                    "SELECT id_bahan, jumlah_dibutuhkan
                     FROM resep
                     WHERE id_menu = :id_menu"
                );
                $kebutuhanBahan = [];
                foreach ($itemsNota as $item) {
                    $stmtResepMenu->execute([':id_menu' => (int) $item['id_menu']]);
                    foreach ($stmtResepMenu->fetchAll(PDO::FETCH_ASSOC) as $r) {
                        $idBahan = (int) $r['id_bahan'];
                        $butuh = round((float) $r['jumlah_dibutuhkan'] * (int) $item['jumlah_porsi'], 2);
                        $kebutuhanBahan[$idBahan] = round(($kebutuhanBahan[$idBahan] ?? 0) + $butuh, 2);
                    }
                }

                if ($statusLama !== 'Batal' && $statusBaru === 'Batal') {
                    // Pesanan dibatalkan -> kembalikan stok porsi ke menu
                    $stmtPulihkanStokMenu = $pdo->prepare(
                        "UPDATE menu
                         SET stok_porsi = stok_porsi + :jumlah_porsi
                         WHERE id_menu = :id_menu"
                    );
                    foreach ($itemsNota as $item) {
                        $stmtPulihkanStokMenu->execute([
                            ':jumlah_porsi' => (int) $item['jumlah_porsi'],
                            ':id_menu'      => (int) $item['id_menu'],
                        ]);
                    }

                    // Kembalikan juga stok bahan baku sesuai resep
                    if (!empty($kebutuhanBahan)) {
                        $stmtPulihkanStokBahan = $pdo->prepare(
                            "UPDATE bahan_baku
                             SET stok_tersedia = stok_tersedia + :jumlah_butuh
                             WHERE id_bahan = :id_bahan"
                        );
                        foreach ($kebutuhanBahan as $idBahan => $totalButuh) {
                            $stmtPulihkanStokBahan->execute([
                                ':jumlah_butuh' => $totalButuh,
                                ':id_bahan'     => $idBahan,
                            ]);
                        }
                    }

                    $pesanStok = ' Stok porsi menu dan bahan baku resep telah dipulihkan.';
                } elseif ($statusLama === 'Batal' && $statusBaru !== 'Batal') {
                    // Pesanan batal diaktifkan kembali -> cek kecukupan stok menu & bahan baku lalu kurangi
                    $stmtCekMenu = $pdo->prepare(
                        "SELECT nama_menu, stok_porsi
                         FROM menu
                         WHERE id_menu = :id_menu
                         FOR UPDATE"
                    );
                    $stmtKurangiStokMenu = $pdo->prepare(
                        "UPDATE menu
                         SET stok_porsi = stok_porsi - :jumlah_porsi
                         WHERE id_menu = :id_menu"
                    );

                    foreach ($itemsNota as $item) {
                        $idMenu = (int) $item['id_menu'];
                        $jumlahPorsi = (int) $item['jumlah_porsi'];

                        $stmtCekMenu->execute([':id_menu' => $idMenu]);
                        $menuRow = $stmtCekMenu->fetch(PDO::FETCH_ASSOC);

                        if (!$menuRow) {
                            throw new RuntimeException('Menu pada rincian nota sudah tidak ditemukan.');
                        }
                        if ((int) $menuRow['stok_porsi'] < $jumlahPorsi) {
                            throw new RuntimeException(
                                'Pesanan tidak dapat diaktifkan kembali: stok porsi "' . $menuRow['nama_menu'] . '" tidak mencukupi (tersisa ' . $menuRow['stok_porsi'] . ' porsi).'
                            );
                        }

                        $stmtKurangiStokMenu->execute([
                            ':jumlah_porsi' => $jumlahPorsi,
                            ':id_menu'      => $idMenu,
                        ]);
                    }

                    if (!empty($kebutuhanBahan)) {
                        ksort($kebutuhanBahan);
                        $stmtCekBahan = $pdo->prepare(
                            "SELECT nama_bahan, stok_tersedia, satuan
                             FROM bahan_baku
                             WHERE id_bahan = :id_bahan
                             FOR UPDATE"
                        );
                        $stmtKurangiStokBahan = $pdo->prepare(
                            "UPDATE bahan_baku
                             SET stok_tersedia = stok_tersedia - :jumlah_butuh
                             WHERE id_bahan = :id_bahan"
                        );

                        foreach ($kebutuhanBahan as $idBahan => $totalButuh) {
                            $stmtCekBahan->execute([':id_bahan' => $idBahan]);
                            $bahanRow = $stmtCekBahan->fetch(PDO::FETCH_ASSOC);
                            if (!$bahanRow) {
                                throw new RuntimeException('Data bahan baku pada resep sudah tidak ditemukan.');
                            }

                            $stokBahan = (float) $bahanRow['stok_tersedia'];
                            if ($stokBahan < $totalButuh) {
                                $fmtButuh = rtrim(rtrim(number_format($totalButuh, 2, ',', '.'), '0'), ',');
                                $fmtSisa = rtrim(rtrim(number_format($stokBahan, 2, ',', '.'), '0'), ',');
                                throw new RuntimeException(
                                    'Pesanan tidak dapat diaktifkan kembali: stok bahan baku "' . $bahanRow['nama_bahan']
                                    . '" tidak mencukupi (butuh ' . $fmtButuh . ' ' . $bahanRow['satuan']
                                    . ', tersisa ' . $fmtSisa . ' ' . $bahanRow['satuan'] . ').'
                                );
                            }

                            $stmtKurangiStokBahan->execute([
                                ':jumlah_butuh' => $totalButuh,
                                ':id_bahan'     => $idBahan,
                            ]);
                        }
                    }

                    $pesanStok = ' Stok porsi menu dan bahan baku resep telah dikurangi kembali.';
                }
            }

            // 3. Simpan perubahan status pembayaran dan status pesanan
            $stmt = $pdo->prepare(
                "UPDATE transaksi_penjualan
                 SET status_pembayaran = :status_pembayaran,
                     status_pesanan = :status_pesanan
                 WHERE id_penjualan = :id_penjualan"
            );
            $stmt->execute([
                ':status_pembayaran' => $form['status_pembayaran'],
                ':status_pesanan'    => $statusBaru,
                ':id_penjualan'      => $idPenjualan,
            ]);

            $pdo->commit();
            set_flash('success', 'Status transaksi #' . $idPenjualan . ' berhasil diperbarui.' . $pesanStok);
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Gagal memperbarui status transaksi: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm btn-touch px-3 mb-3">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        <span>Kembali ke Daftar Penjualan</span>
    </a>
    <h1 class="h3 fw-bold mb-1">Ubah Status Nota #<?= (int) $transaksi['id_penjualan'] ?></h1>
    <p class="mb-0" style="color: #4B5563;">
        Pelanggan: <strong><?= e($transaksi['nama_pelanggan']) ?></strong> | Total: <strong class="angka"><?= e(rupiah((int) $transaksi['total_bayar'])) ?></strong>
    </p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger rounded-3" role="alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card rounded-3 shadow-sm border-0">
    <div class="card-body p-3 p-md-4">
        <form method="POST" action="edit.php?id=<?= (int) $idPenjualan ?>" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="status_pembayaran" class="form-label fw-semibold">Status Pembayaran</label>
                    <select class="form-select" id="status_pembayaran" name="status_pembayaran" required>
                        <option value="Belum Lunas" <?= $form['status_pembayaran'] === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                        <option value="Lunas" <?= $form['status_pembayaran'] === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="status_pesanan" class="form-label fw-semibold">Status Pesanan</label>
                    <select class="form-select" id="status_pesanan" name="status_pesanan" required>
                        <option value="Diproses" <?= $form['status_pesanan'] === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                        <option value="Selesai" <?= $form['status_pesanan'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                        <option value="Batal" <?= $form['status_pesanan'] === 'Batal' ? 'selected' : '' ?>>Batal</option>
                    </select>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-accent px-4">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                    <span>Simpan Perubahan</span>
                </button>
                <a href="index.php" class="btn btn-outline-secondary btn-touch px-4">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>