<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Ubah Menu';
$activePage = 'menu';

$idMenu = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idMenu) {
    set_flash('warning', 'ID menu tidak valid.');
    header('Location: index.php');
    exit;
}

$menu = null;
$errors = [];

if ($pdo) {
    try {
        $stmt = $pdo->prepare(
            "SELECT m.id_menu, m.nama_menu, m.harga_jual, m.deskripsi, m.stok_porsi, m.status_tersedia,
                    pm.tingkat_pedas, pn.tipe_suhu
             FROM menu m
             LEFT JOIN produk_makanan pm ON m.id_menu = pm.id_menu
             LEFT JOIN produk_minuman pn ON m.id_menu = pn.id_menu
             WHERE m.id_menu = :id"
        );
        $stmt->execute([':id' => $idMenu]);
        $menu = $stmt->fetch();
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal mengambil data menu: ' . $e->getMessage());
        header('Location: index.php');
        exit;
    }
}

if (!$menu) {
    set_flash('warning', 'Data menu tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$isMakanan = $menu['tingkat_pedas'] !== null;
$isMinuman = $menu['tipe_suhu'] !== null;

$form = [
    'harga_jual' => (string) $menu['harga_jual'],
    'stok_porsi' => (string) $menu['stok_porsi'],
    'deskripsi' => (string) ($menu['deskripsi'] ?? ''),
    'status_tersedia' => $menu['status_tersedia'],
    'tingkat_pedas' => (string) ($menu['tingkat_pedas'] ?? '0'),
    'tipe_suhu' => (string) ($menu['tipe_suhu'] ?? 'Es'),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $form['harga_jual'] = trim($_POST['harga_jual'] ?? '');
    $form['stok_porsi'] = trim($_POST['stok_porsi'] ?? '');
    $form['deskripsi'] = trim($_POST['deskripsi'] ?? '');
    $form['status_tersedia'] = $_POST['status_tersedia'] ?? '';
    $form['tingkat_pedas'] = $_POST['tingkat_pedas'] ?? '0';
    $form['tipe_suhu'] = $_POST['tipe_suhu'] ?? 'Es';

    if (!ctype_digit($form['harga_jual']) || (int) $form['harga_jual'] <= 0) {
        $errors[] = 'Harga jual harus berupa angka lebih dari 0.';
    }
    if (!ctype_digit($form['stok_porsi']) || (int) $form['stok_porsi'] < 0) {
        $errors[] = 'Stok porsi harus berupa angka 0 atau lebih.';
    }
    if (mb_strlen($form['deskripsi']) > 150) {
        $errors[] = 'Deskripsi maksimal 150 karakter.';
    }
    if (!in_array($form['status_tersedia'], ['Tersedia', 'Tidak Tersedia'], true)) {
        $errors[] = 'Status tersedia tidak valid.';
    }
    if ($isMakanan) {
        $pedas = filter_var($form['tingkat_pedas'], FILTER_VALIDATE_INT);
        if ($pedas === false || $pedas < 0 || $pedas > 5) {
            $errors[] = 'Tingkat pedas harus antara 0 sampai 5.';
        }
    } elseif ($isMinuman && !in_array($form['tipe_suhu'], ['Es', 'Panas'], true)) {
        $errors[] = 'Tipe suhu minuman harus Es atau Panas.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "UPDATE menu
                 SET harga_jual = :harga_jual,
                     stok_porsi = :stok_porsi,
                     deskripsi = :deskripsi,
                     status_tersedia = :status_tersedia
                 WHERE id_menu = :id_menu"
            );
            $stmt->execute([
                ':harga_jual' => (int) $form['harga_jual'],
                ':stok_porsi' => (int) $form['stok_porsi'],
                ':deskripsi' => $form['deskripsi'] !== '' ? $form['deskripsi'] : null,
                ':status_tersedia' => $form['status_tersedia'],
                ':id_menu' => $idMenu,
            ]);

            if ($isMakanan) {
                $stmtSub = $pdo->prepare("UPDATE produk_makanan SET tingkat_pedas = :pedas WHERE id_menu = :id_menu");
                $stmtSub->execute([':pedas' => (int) $form['tingkat_pedas'], ':id_menu' => $idMenu]);
            } elseif ($isMinuman) {
                $stmtSub = $pdo->prepare("UPDATE produk_minuman SET tipe_suhu = :suhu WHERE id_menu = :id_menu");
                $stmtSub->execute([':suhu' => $form['tipe_suhu'], ':id_menu' => $idMenu]);
            }

            $pdo->commit();
            set_flash('success', 'Data menu "' . $menu['nama_menu'] . '" berhasil diperbarui.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Gagal memperbarui menu: ' . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/../layout/header.php';
?>

<div class="mb-4">
    <a href="index.php" class="btn btn-outline-secondary btn-sm btn-touch px-3 mb-3">
        <i class="bi bi-arrow-left" aria-hidden="true"></i>
        <span>Kembali ke Daftar Menu</span>
    </a>
    <h1 class="h3 fw-bold mb-1">Ubah Menu: <?= e($menu['nama_menu']) ?></h1>
    <p class="mb-0" style="color: #4B5563;">
        <?= $menu['tingkat_pedas'] !== null ? 'Kategori: Makanan (Pedas ' . (int) $menu['tingkat_pedas'] . '/5)' : 'Kategori: Minuman (' . e($menu['tipe_suhu'] ?? '-') . ')' ?>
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
        <form method="POST" action="edit.php?id=<?= (int) $idMenu ?>" novalidate>
            <div class="row g-3">
                <div class="col-md-4">
                    <label for="harga_jual" class="form-label fw-semibold">Harga Jual (Rp)</label>
                    <input type="number" class="form-control" id="harga_jual" name="harga_jual" min="1"
                           value="<?= e($form['harga_jual']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="stok_porsi" class="form-label fw-semibold">Stok Porsi</label>
                    <input type="number" class="form-control" id="stok_porsi" name="stok_porsi" min="0"
                           value="<?= e($form['stok_porsi']) ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="status_tersedia" class="form-label fw-semibold">Status Ketersediaan</label>
                    <select class="form-select" id="status_tersedia" name="status_tersedia" required>
                        <option value="Tersedia" <?= $form['status_tersedia'] === 'Tersedia' ? 'selected' : '' ?>>Tersedia</option>
                        <option value="Tidak Tersedia" <?= $form['status_tersedia'] === 'Tidak Tersedia' ? 'selected' : '' ?>>Tidak Tersedia</option>
                    </select>
                </div>
                <?php if ($isMakanan): ?>
                    <div class="col-md-4">
                        <label for="tingkat_pedas" class="form-label fw-semibold">Tingkat Pedas Bawaan</label>
                        <select class="form-select" id="tingkat_pedas" name="tingkat_pedas">
                            <option value="0" <?= (string) $form['tingkat_pedas'] === '0' ? 'selected' : '' ?>>0 - Tidak Pedas</option>
                            <option value="1" <?= (string) $form['tingkat_pedas'] === '1' ? 'selected' : '' ?>>1 - Pedas Ringan</option>
                            <option value="2" <?= (string) $form['tingkat_pedas'] === '2' ? 'selected' : '' ?>>2 - Sedang</option>
                            <option value="3" <?= (string) $form['tingkat_pedas'] === '3' ? 'selected' : '' ?>>3 - Pedas</option>
                            <option value="4" <?= (string) $form['tingkat_pedas'] === '4' ? 'selected' : '' ?>>4 - Sangat Pedas</option>
                            <option value="5" <?= (string) $form['tingkat_pedas'] === '5' ? 'selected' : '' ?>>5 - Ekstra Pedas</option>
                        </select>
                    </div>
                <?php elseif ($isMinuman): ?>
                    <div class="col-md-4">
                        <label for="tipe_suhu" class="form-label fw-semibold">Tipe Suhu Bawaan</label>
                        <select class="form-select" id="tipe_suhu" name="tipe_suhu">
                            <option value="Es" <?= $form['tipe_suhu'] === 'Es' ? 'selected' : '' ?>>Es</option>
                            <option value="Panas" <?= $form['tipe_suhu'] === 'Panas' ? 'selected' : '' ?>>Panas</option>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-md-8">
                    <label for="deskripsi" class="form-label fw-semibold">Deskripsi Singkat</label>
                    <input type="text" class="form-control" id="deskripsi" name="deskripsi" maxlength="150"
                           value="<?= e($form['deskripsi']) ?>">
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
