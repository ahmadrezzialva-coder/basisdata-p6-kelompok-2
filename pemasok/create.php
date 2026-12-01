<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Tambah Pemasok';
$activePage = 'pemasok';

$errors = [];
$form = [
    'nama_pemasok' => '',
    'kontak_person' => '',
    'no_telepon' => '',
    'alamat' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $form['nama_pemasok'] = trim($_POST['nama_pemasok'] ?? '');
    $form['kontak_person'] = trim($_POST['kontak_person'] ?? '');
    $form['no_telepon'] = trim($_POST['no_telepon'] ?? '');
    $form['alamat'] = trim($_POST['alamat'] ?? '');

    if ($form['nama_pemasok'] === '' || mb_strlen($form['nama_pemasok']) > 50) {
        $errors[] = 'Nama pemasok wajib diisi (maksimal 50 karakter).';
    }
    if (mb_strlen($form['kontak_person']) > 50) {
        $errors[] = 'Nama kontak person maksimal 50 karakter.';
    }
    if (mb_strlen($form['no_telepon']) > 15) {
        $errors[] = 'Nomor telepon maksimal 15 karakter.';
    }
    if (mb_strlen($form['alamat']) > 100) {
        $errors[] = 'Alamat maksimal 100 karakter.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO pemasok (nama_pemasok, kontak_person, no_telepon, alamat)
                 VALUES (:nama_pemasok, :kontak_person, :no_telepon, :alamat)"
            );
            $stmt->execute([
                ':nama_pemasok' => $form['nama_pemasok'],
                ':kontak_person' => $form['kontak_person'] !== '' ? $form['kontak_person'] : null,
                ':no_telepon' => $form['no_telepon'] !== '' ? $form['no_telepon'] : null,
                ':alamat' => $form['alamat'] !== '' ? $form['alamat'] : null,
            ]);

            set_flash('success', 'Pemasok "' . $form['nama_pemasok'] . '" berhasil ditambahkan.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Gagal menyimpan data pemasok: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm btn-touch px-3 mb-3">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        <span>Kembali ke Daftar Pemasok</span>
    </a>
    <h1 class="h3 fw-bold mb-1">Tambah Pemasok Baru</h1>
    <p class="mb-0" style="color: #4B5563;">Masukkan informasi pemasok atau toko langganan warung.</p>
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
        <form method="POST" action="create.php" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="nama_pemasok" class="form-label fw-semibold">Nama Pemasok</label>
                    <input type="text" class="form-control" id="nama_pemasok" name="nama_pemasok" maxlength="50"
                           value="<?= e($form['nama_pemasok']) ?>" placeholder="Contoh: Toko Beras Makmur" required>
                </div>
                <div class="col-md-6">
                    <label for="kontak_person" class="form-label fw-semibold">Kontak Person (Opsional)</label>
                    <input type="text" class="form-control" id="kontak_person" name="kontak_person" maxlength="50"
                           value="<?= e($form['kontak_person']) ?>" placeholder="Nama pemilik atau sales">
                </div>
                <div class="col-md-4">
                    <label for="no_telepon" class="form-label fw-semibold">No. Telepon (Opsional)</label>
                    <input type="text" class="form-control" id="no_telepon" name="no_telepon" maxlength="15"
                           value="<?= e($form['no_telepon']) ?>" placeholder="08xxxxxxxxxx">
                </div>
                <div class="col-md-8">
                    <label for="alamat" class="form-label fw-semibold">Alamat (Opsional)</label>
                    <input type="text" class="form-control" id="alamat" name="alamat" maxlength="100"
                           value="<?= e($form['alamat']) ?>" placeholder="Alamat singkat toko atau pasar">
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-accent px-4">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                    <span>Simpan Pemasok</span>
                </button>
                <a href="index.php" class="btn btn-outline-secondary btn-touch px-4">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
