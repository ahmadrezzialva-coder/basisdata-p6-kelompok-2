<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Catat Pembelian Bahan';
$activePage = 'pembelian';

$pemasokList = [];
$bahanList = [];
$errors = [];

if ($pdo) {
    try {
        $pemasokList = $pdo->query("SELECT id_pemasok, nama_pemasok FROM pemasok ORDER BY nama_pemasok ASC")->fetchAll();
        $bahanList = $pdo->query("SELECT id_bahan, nama_bahan, satuan, stok_tersedia FROM bahan_baku ORDER BY nama_bahan ASC")->fetchAll();
    } catch (PDOException $e) {
        $errors[] = 'Gagal memuat data pemasok atau bahan baku: ' . $e->getMessage();
    }
}

$form = [
    'tgl_pembelian' => $_POST['tgl_pembelian'] ?? date('Y-m-d'),
    'id_pemasok' => $_POST['id_pemasok'] ?? '',
    'id_bahan' => $_POST['id_bahan'] ?? '',
    'jumlah_dibeli' => str_replace(',', '.', trim($_POST['jumlah_dibeli'] ?? '')),
    'total_biaya' => trim($_POST['total_biaya'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $idPemasok = filter_var($form['id_pemasok'], FILTER_VALIDATE_INT);
    $idBahan = filter_var($form['id_bahan'], FILTER_VALIDATE_INT);

    if ($form['tgl_pembelian'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['tgl_pembelian'])) {
        $errors[] = 'Tanggal pembelian wajib diisi dengan format yang valid.';
    }
    if (!$idPemasok) {
        $errors[] = 'Silakan pilih pemasok terlebih dahulu.';
    }
    if (!$idBahan) {
        $errors[] = 'Silakan pilih bahan baku terlebih dahulu.';
    }
    if (!is_numeric($form['jumlah_dibeli']) || (float) $form['jumlah_dibeli'] <= 0) {
        $errors[] = 'Jumlah dibeli harus berupa angka lebih dari 0.';
    }
    if (!ctype_digit($form['total_biaya']) || (int) $form['total_biaya'] < 0) {
        $errors[] = 'Total biaya harus berupa angka bulat 0 atau lebih.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmtInsert = $pdo->prepare(
                "INSERT INTO transaksi_pembelian (tgl_pembelian, id_pemasok, id_bahan, jumlah_dibeli, total_biaya)
                 VALUES (:tgl_pembelian, :id_pemasok, :id_bahan, :jumlah_dibeli, :total_biaya)"
            );
            $stmtInsert->execute([
                ':tgl_pembelian' => $form['tgl_pembelian'],
                ':id_pemasok' => $idPemasok,
                ':id_bahan' => $idBahan,
                ':jumlah_dibeli' => (float) $form['jumlah_dibeli'],
                ':total_biaya' => (int) $form['total_biaya'],
            ]);

            $stmtStok = $pdo->prepare(
                "UPDATE bahan_baku
                 SET stok_tersedia = stok_tersedia + :jumlah
                 WHERE id_bahan = :id_bahan"
            );
            $stmtStok->execute([
                ':jumlah' => (float) $form['jumlah_dibeli'],
                ':id_bahan' => $idBahan,
            ]);

            $pdo->commit();
            set_flash('success', 'Pembelian bahan baku berhasil dicatat dan stok otomatis bertambah.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Gagal menyimpan transaksi pembelian: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm btn-touch px-3 mb-3">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        <span>Kembali ke Daftar Pembelian</span>
    </a>
    <h1 class="h3 fw-bold mb-1">Catat Pembelian Bahan</h1>
    <p class="mb-0" style="color: #4B5563;">Stok pada bahan baku yang dipilih akan otomatis bertambah setelah disimpan.</p>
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

<?php if (empty($pemasokList) || empty($bahanList)): ?>
    <div class="card rounded-3 shadow-sm border-0">
        <div class="card-body p-4 text-center">
            <h2 class="h5 fw-semibold mb-2">Data master belum lengkap</h2>
            <p class="mb-3" style="color: #4B5563;">
                Pastikan data pemasok dan bahan baku sudah tersedia sebelum mencatat transaksi pembelian.
            </p>
            <div class="d-flex justify-content-center gap-2 flex-wrap">
                <a href="<?= e(app_url('pemasok/create.php')) ?>" class="btn btn-accent px-3">Tambah Pemasok</a>
                <a href="<?= e(app_url('bahan/create.php')) ?>" class="btn btn-outline-secondary btn-touch px-3">Tambah Bahan Baku</a>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card rounded-3 shadow-sm border-0">
        <div class="card-body p-3 p-md-4">
            <form method="POST" action="create.php" novalidate>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="tgl_pembelian" class="form-label fw-semibold">Tanggal Pembelian</label>
                        <input type="date" class="form-control" id="tgl_pembelian" name="tgl_pembelian"
                               value="<?= e($form['tgl_pembelian']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="id_pemasok" class="form-label fw-semibold">Pemasok</label>
                        <select class="form-select" id="id_pemasok" name="id_pemasok" required>
                            <option value="">-- Pilih Pemasok --</option>
                            <?php foreach ($pemasokList as $p): ?>
                                <option value="<?= (int) $p['id_pemasok'] ?>" <?= (string) $form['id_pemasok'] === (string) $p['id_pemasok'] ? 'selected' : '' ?>>
                                    <?= e($p['nama_pemasok']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="id_bahan" class="form-label fw-semibold">Bahan Baku</label>
                        <select class="form-select" id="id_bahan" name="id_bahan" required>
                            <option value="">-- Pilih Bahan Baku --</option>
                            <?php foreach ($bahanList as $b): ?>
                                <option value="<?= (int) $b['id_bahan'] ?>" <?= (string) $form['id_bahan'] === (string) $b['id_bahan'] ? 'selected' : '' ?>>
                                    <?= e($b['nama_bahan']) ?> (<?= e($b['satuan']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="jumlah_dibeli" class="form-label fw-semibold">Jumlah Dibeli</label>
                        <input type="number" step="0.01" min="0.01" class="form-control angka" id="jumlah_dibeli" name="jumlah_dibeli"
                               value="<?= e($form['jumlah_dibeli']) ?>" placeholder="Contoh: 5000" required>
                    </div>
                    <div class="col-md-6">
                        <label for="total_biaya" class="form-label fw-semibold">Total Biaya (Rp)</label>
                        <input type="number" min="0" class="form-control angka" id="total_biaya" name="total_biaya"
                               value="<?= e($form['total_biaya']) ?>" placeholder="Contoh: 75000" required>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-accent px-4">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Simpan Pembelian</span>
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary btn-touch px-4">Batal</a>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
