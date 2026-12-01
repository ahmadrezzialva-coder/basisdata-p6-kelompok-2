<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Ubah Bahan Baku';
$activePage = 'bahan';

$idBahan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idBahan) {
    set_flash('warning', 'ID bahan baku tidak valid.');
    header('Location: index.php');
    exit;
}

$bahan = null;
$errors = [];

if ($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT id_bahan, nama_bahan, stok_tersedia, satuan, stok_min FROM bahan_baku WHERE id_bahan = :id");
        $stmt->execute([':id' => $idBahan]);
        $bahan = $stmt->fetch();
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal mengambil data bahan baku: ' . $e->getMessage());
        header('Location: index.php');
        exit;
    }
}

if (!$bahan) {
    set_flash('warning', 'Data bahan baku tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$form = [
    'nama_bahan' => $bahan['nama_bahan'],
    'stok_tersedia' => (string) $bahan['stok_tersedia'],
    'satuan' => $bahan['satuan'],
    'stok_min' => (string) $bahan['stok_min'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $form['nama_bahan'] = trim($_POST['nama_bahan'] ?? '');
    $form['stok_tersedia'] = str_replace(',', '.', trim($_POST['stok_tersedia'] ?? ''));
    $form['satuan'] = $_POST['satuan'] ?? '';
    $form['stok_min'] = str_replace(',', '.', trim($_POST['stok_min'] ?? ''));

    if ($form['nama_bahan'] === '' || mb_strlen($form['nama_bahan']) > 50) {
        $errors[] = 'Nama bahan wajib diisi (maksimal 50 karakter).';
    }
    if (!is_numeric($form['stok_tersedia']) || (float) $form['stok_tersedia'] < 0) {
        $errors[] = 'Stok tersedia harus berupa angka 0 atau lebih.';
    }
    if (!in_array($form['satuan'], ['gram', 'ml', 'pcs'], true)) {
        $errors[] = 'Satuan harus dipilih antara gram, ml, atau pcs.';
    }
    if (!is_numeric($form['stok_min']) || (float) $form['stok_min'] < 0) {
        $errors[] = 'Stok minimum harus berupa angka 0 atau lebih.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE bahan_baku
                 SET nama_bahan = :nama_bahan,
                     stok_tersedia = :stok_tersedia,
                     satuan = :satuan,
                     stok_min = :stok_min
                 WHERE id_bahan = :id_bahan"
            );
            $stmt->execute([
                ':nama_bahan' => $form['nama_bahan'],
                ':stok_tersedia' => (float) $form['stok_tersedia'],
                ':satuan' => $form['satuan'],
                ':stok_min' => (float) $form['stok_min'],
                ':id_bahan' => $idBahan,
            ]);

            set_flash('success', 'Data bahan baku "' . $form['nama_bahan'] . '" berhasil diperbarui.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23505') {
                $errors[] = 'Nama bahan baku tersebut sudah digunakan. Pilih nama lain.';
            } else {
                $errors[] = 'Gagal memperbarui bahan baku: ' . $e->getMessage();
            }
        }
    }
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm btn-touch px-3 mb-3">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        <span>Kembali ke Daftar Bahan Baku</span>
    </a>
    <h1 class="h3 fw-bold mb-1">Ubah Bahan Baku: <?= e($bahan['nama_bahan']) ?></h1>
    <p class="mb-0" style="color: #4B5563;">Perbarui stok tersedia, satuan ukur, atau batas stok minimum.</p>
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
        <form method="POST" action="edit.php?id=<?= (int) $idBahan ?>" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="nama_bahan" class="form-label fw-semibold">Nama Bahan</label>
                    <input type="text" class="form-control" id="nama_bahan" name="nama_bahan" maxlength="50"
                           value="<?= e($form['nama_bahan']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="satuan" class="form-label fw-semibold">Satuan</label>
                    <select class="form-select" id="satuan" name="satuan" required>
                        <option value="gram" <?= $form['satuan'] === 'gram' ? 'selected' : '' ?>>gram</option>
                        <option value="ml" <?= $form['satuan'] === 'ml' ? 'selected' : '' ?>>ml</option>
                        <option value="pcs" <?= $form['satuan'] === 'pcs' ? 'selected' : '' ?>>pcs</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="stok_tersedia" class="form-label fw-semibold">Stok Tersedia</label>
                    <input type="number" step="0.01" min="0" class="form-control angka" id="stok_tersedia" name="stok_tersedia"
                           value="<?= e($form['stok_tersedia']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="stok_min" class="form-label fw-semibold">Stok Minimum</label>
                    <input type="number" step="0.01" min="0" class="form-control angka" id="stok_min" name="stok_min"
                           value="<?= e($form['stok_min']) ?>" required>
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
