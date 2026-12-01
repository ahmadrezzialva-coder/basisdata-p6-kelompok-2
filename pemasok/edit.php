<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Ubah Pemasok';
$activePage = 'pemasok';

$idPemasok = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idPemasok) {
    set_flash('warning', 'ID pemasok tidak valid.');
    header('Location: index.php');
    exit;
}

$pemasok = null;
$errors = [];

if ($pdo) {
    try {
        $stmt = $pdo->prepare("SELECT id_pemasok, nama_pemasok, kontak_person, no_telepon, alamat FROM pemasok WHERE id_pemasok = :id");
        $stmt->execute([':id' => $idPemasok]);
        $pemasok = $stmt->fetch();
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal mengambil data pemasok: ' . $e->getMessage());
        header('Location: index.php');
        exit;
    }
}

if (!$pemasok) {
    set_flash('warning', 'Data pemasok tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$form = [
    'nama_pemasok' => $pemasok['nama_pemasok'],
    'kontak_person' => (string) ($pemasok['kontak_person'] ?? ''),
    'no_telepon' => (string) ($pemasok['no_telepon'] ?? ''),
    'alamat' => (string) ($pemasok['alamat'] ?? ''),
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
                "UPDATE pemasok
                 SET nama_pemasok = :nama_pemasok,
                     kontak_person = :kontak_person,
                     no_telepon = :no_telepon,
                     alamat = :alamat
                 WHERE id_pemasok = :id_pemasok"
            );
            $stmt->execute([
                ':nama_pemasok' => $form['nama_pemasok'],
                ':kontak_person' => $form['kontak_person'] !== '' ? $form['kontak_person'] : null,
                ':no_telepon' => $form['no_telepon'] !== '' ? $form['no_telepon'] : null,
                ':alamat' => $form['alamat'] !== '' ? $form['alamat'] : null,
                ':id_pemasok' => $idPemasok,
            ]);

            set_flash('success', 'Data pemasok "' . $form['nama_pemasok'] . '" berhasil diperbarui.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Gagal memperbarui data pemasok: ' . $e->getMessage();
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
    <h1 class="h3 fw-bold mb-1">Ubah Pemasok: <?= e($pemasok['nama_pemasok']) ?></h1>
    <p class="mb-0" style="color: #4B5563;">Perbarui rincian kontak dan alamat pemasok.</p>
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
        <form method="POST" action="edit.php?id=<?= (int) $idPemasok ?>" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="nama_pemasok" class="form-label fw-semibold">Nama Pemasok</label>
                    <input type="text" class="form-control" id="nama_pemasok" name="nama_pemasok" maxlength="50"
                           value="<?= e($form['nama_pemasok']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label for="kontak_person" class="form-label fw-semibold">Kontak Person (Opsional)</label>
                    <input type="text" class="form-control" id="kontak_person" name="kontak_person" maxlength="50"
                           value="<?= e($form['kontak_person']) ?>">
                </div>
                <div class="col-md-4">
                    <label for="no_telepon" class="form-label fw-semibold">No. Telepon (Opsional)</label>
                    <input type="text" class="form-control" id="no_telepon" name="no_telepon" maxlength="15"
                           value="<?= e($form['no_telepon']) ?>">
                </div>
                <div class="col-md-8">
                    <label for="alamat" class="form-label fw-semibold">Alamat (Opsional)</label>
                    <input type="text" class="form-control" id="alamat" name="alamat" maxlength="100"
                           value="<?= e($form['alamat']) ?>">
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
