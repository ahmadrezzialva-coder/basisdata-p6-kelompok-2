<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Tambah Menu';
$activePage = 'menu';

$errors = [];
$bahanList = [];
$bahanMap = [];

if ($pdo) {
    try {
        $stmtBahan = $pdo->query("SELECT id_bahan, nama_bahan, satuan, stok_tersedia FROM bahan_baku ORDER BY nama_bahan ASC");
        $bahanList = $stmtBahan->fetchAll();
        foreach ($bahanList as $b) {
            $bahanMap[(int) $b['id_bahan']] = $b;
        }
    } catch (PDOException $e) {
        $errors[] = 'Gagal memuat daftar bahan baku: ' . $e->getMessage();
    }
}

$form = [
    'nama_menu' => '',
    'kategori' => 'Makanan',
    'tingkat_pedas' => '0',
    'tipe_suhu' => 'Es',
    'harga_jual' => '',
    'stok_porsi' => '10',
    'deskripsi' => '',
    'status_tersedia' => 'Tersedia',
];

$resepRows = [
    ['id_bahan' => '', 'jumlah_dibutuhkan' => ''],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $form['nama_menu'] = trim($_POST['nama_menu'] ?? '');
    $form['kategori'] = $_POST['kategori'] ?? 'Makanan';
    $form['tingkat_pedas'] = $_POST['tingkat_pedas'] ?? '0';
    $form['tipe_suhu'] = $_POST['tipe_suhu'] ?? 'Es';
    $form['harga_jual'] = trim($_POST['harga_jual'] ?? '');
    $form['stok_porsi'] = trim($_POST['stok_porsi'] ?? '');
    $form['deskripsi'] = trim($_POST['deskripsi'] ?? '');
    $form['status_tersedia'] = $_POST['status_tersedia'] ?? 'Tersedia';

    $postBahan = $_POST['resep_bahan'] ?? [];
    $postJumlah = $_POST['resep_jumlah'] ?? [];
    $resepRows = [];
    $validResep = [];
    $usedBahanIds = [];

    $maxRows = max(count($postBahan), count($postJumlah));
    for ($i = 0; $i < $maxRows; $i++) {
        $bId = trim((string) ($postBahan[$i] ?? ''));
        $jml = trim((string) ($postJumlah[$i] ?? ''));
        if ($bId === '' && $jml === '') {
            continue;
        }
        $resepRows[] = ['id_bahan' => $bId, 'jumlah_dibutuhkan' => $jml];

        $idBahanInt = filter_var($bId, FILTER_VALIDATE_INT);
        if (!$idBahanInt || !isset($bahanMap[$idBahanInt])) {
            $errors[] = 'Pilihan bahan baku pada baris resep ke-' . ($i + 1) . ' tidak valid.';
            continue;
        }
        if (isset($usedBahanIds[$idBahanInt])) {
            $errors[] = 'Bahan baku "' . $bahanMap[$idBahanInt]['nama_bahan'] . '" dipilih lebih dari satu kali dalam resep.';
            continue;
        }
        if (!is_numeric($jml) || (float) $jml <= 0) {
            $errors[] = 'Takaran untuk bahan "' . $bahanMap[$idBahanInt]['nama_bahan'] . '" harus lebih dari 0.';
            continue;
        }

        $usedBahanIds[$idBahanInt] = true;
        $validResep[] = [
            'id_bahan' => $idBahanInt,
            'jumlah_dibutuhkan' => round((float) $jml, 2),
        ];
    }

    if (empty($resepRows)) {
        $resepRows[] = ['id_bahan' => '', 'jumlah_dibutuhkan' => ''];
    }

    if ($form['nama_menu'] === '' || mb_strlen($form['nama_menu']) > 50) {
        $errors[] = 'Nama menu wajib diisi (maksimal 50 karakter).';
    }
    if (!in_array($form['kategori'], ['Makanan', 'Minuman'], true)) {
        $errors[] = 'Kategori menu tidak valid.';
    }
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

    if ($form['kategori'] === 'Makanan') {
        $pedas = filter_var($form['tingkat_pedas'], FILTER_VALIDATE_INT);
        if ($pedas === false || $pedas < 0 || $pedas > 5) {
            $errors[] = 'Tingkat pedas harus antara 0 sampai 5.';
        }
    } else {
        if (!in_array($form['tipe_suhu'], ['Es', 'Panas'], true)) {
            $errors[] = 'Tipe suhu minuman harus Es atau Panas.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmtMenu = $pdo->prepare(
                "INSERT INTO menu (nama_menu, harga_jual, deskripsi, stok_porsi, status_tersedia)
                 VALUES (:nama_menu, :harga_jual, :deskripsi, :stok_porsi, :status_tersedia)"
            );
            $stmtMenu->execute([
                ':nama_menu' => $form['nama_menu'],
                ':harga_jual' => (int) $form['harga_jual'],
                ':deskripsi' => $form['deskripsi'] !== '' ? $form['deskripsi'] : null,
                ':stok_porsi' => (int) $form['stok_porsi'],
                ':status_tersedia' => $form['status_tersedia'],
            ]);

            $idMenu = (int) $pdo->lastInsertId();

            if ($form['kategori'] === 'Makanan') {
                $stmtSub = $pdo->prepare("INSERT INTO produk_makanan (id_menu, tingkat_pedas) VALUES (:id_menu, :tingkat_pedas)");
                $stmtSub->execute([
                    ':id_menu' => $idMenu,
                    ':tingkat_pedas' => (int) $form['tingkat_pedas'],
                ]);
            } else {
                $stmtSub = $pdo->prepare("INSERT INTO produk_minuman (id_menu, tipe_suhu) VALUES (:id_menu, :tipe_suhu)");
                $stmtSub->execute([
                    ':id_menu' => $idMenu,
                    ':tipe_suhu' => $form['tipe_suhu'],
                ]);
            }

            if (!empty($validResep)) {
                $stmtResep = $pdo->prepare(
                    "INSERT INTO resep (id_menu, id_bahan, jumlah_dibutuhkan)
                     VALUES (:id_menu, :id_bahan, :jumlah_dibutuhkan)"
                );
                foreach ($validResep as $item) {
                    $stmtResep->execute([
                        ':id_menu' => $idMenu,
                        ':id_bahan' => $item['id_bahan'],
                        ':jumlah_dibutuhkan' => $item['jumlah_dibutuhkan'],
                    ]);
                }
            }

            $pdo->commit();
            set_flash('success', 'Menu "' . $form['nama_menu'] . '" beserta komposisi resep berhasil ditambahkan.');
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e->getCode() === '23505') {
                $errors[] = 'Nama menu tersebut sudah terdaftar. Gunakan nama lain.';
            } else {
                $errors[] = 'Gagal menyimpan menu: ' . $e->getMessage();
            }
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
    <h1 class="h3 fw-bold mb-1">Tambah Menu Baru</h1>
    <p class="mb-0" style="color: #4B5563;">Isi rincian menu makanan/minuman beserta takaran bahan baku per porsi.</p>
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
        <form method="POST" action="create.php" novalidate id="formMenu">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="nama_menu" class="form-label fw-semibold">Nama Menu</label>
                    <input type="text" class="form-control" id="nama_menu" name="nama_menu" maxlength="50"
                           value="<?= e($form['nama_menu']) ?>" placeholder="Contoh: Nasi Ayam Bakar" required>
                </div>
                <div class="col-md-6">
                    <label for="kategori" class="form-label fw-semibold">Kategori</label>
                    <select class="form-select" id="kategori" name="kategori" required>
                        <option value="Makanan" <?= $form['kategori'] === 'Makanan' ? 'selected' : '' ?>>Makanan</option>
                        <option value="Minuman" <?= $form['kategori'] === 'Minuman' ? 'selected' : '' ?>>Minuman</option>
                    </select>
                </div>

                <div class="col-md-6" id="group_pedas">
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

                <div class="col-md-6 d-none" id="group_suhu">
                    <label for="tipe_suhu" class="form-label fw-semibold">Tipe Suhu Minuman</label>
                    <select class="form-select" id="tipe_suhu" name="tipe_suhu">
                        <option value="Es" <?= $form['tipe_suhu'] === 'Es' ? 'selected' : '' ?>>Es</option>
                        <option value="Panas" <?= $form['tipe_suhu'] === 'Panas' ? 'selected' : '' ?>>Panas</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="harga_jual" class="form-label fw-semibold">Harga Jual (Rp)</label>
                    <input type="number" class="form-control" id="harga_jual" name="harga_jual" min="1"
                           value="<?= e($form['harga_jual']) ?>" placeholder="Contoh: 15000" required>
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

                <div class="col-12">
                    <label for="deskripsi" class="form-label fw-semibold">Deskripsi Singkat (Opsional)</label>
                    <input type="text" class="form-control" id="deskripsi" name="deskripsi" maxlength="150"
                           value="<?= e($form['deskripsi']) ?>" placeholder="Keterangan singkat isi atau porsi menu">
                </div>
            </div>

            <hr class="my-4">

            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-0">Komposisi Resep (Takaran Bahan per 1 Porsi)</h2>
                    <p class="small mb-0" style="color: #4B5563;">Stok bahan baku di bawah ini akan otomatis terpotong setiap kali menu terjual.</p>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm btn-touch" id="btnTambahBahan">
                    <i class="bi bi-plus-circle" aria-hidden="true"></i>
                    <span>Tambah Bahan</span>
                </button>
            </div>

            <div id="resepContainer" class="d-flex flex-column gap-2">
                <?php foreach ($resepRows as $row): ?>
                    <?php
                    $selId = (int) $row['id_bahan'];
                    $satuanHint = isset($bahanMap[$selId]) ? $bahanMap[$selId]['satuan'] : 'satuan';
                    ?>
                    <div class="row g-2 align-items-end resep-row">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Bahan Baku</label>
                            <select class="form-select select-bahan" name="resep_bahan[]">
                                <option value="" data-satuan="satuan">-- Pilih Bahan Baku (Opsional) --</option>
                                <?php foreach ($bahanList as $b): ?>
                                    <option value="<?= (int) $b['id_bahan'] ?>"
                                            data-satuan="<?= e($b['satuan']) ?>"
                                            <?= (string) $row['id_bahan'] === (string) $b['id_bahan'] ? 'selected' : '' ?>>
                                        <?= e($b['nama_bahan']) ?> (Stok: <?= rtrim(rtrim(number_format((float) $b['stok_tersedia'], 2, ',', '.'), '0'), ',') . ' ' . e($b['satuan']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Takaran per Porsi</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0.01" class="form-control" name="resep_jumlah[]"
                                       value="<?= e($row['jumlah_dibutuhkan']) ?>" placeholder="Contoh: 150">
                                <span class="input-group-text label-satuan"><?= e($satuanHint) ?></span>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <button type="button" class="btn btn-outline-danger w-100 btn-hapus-resep" aria-label="Hapus baris resep">
                                <i class="bi bi-trash" aria-hidden="true"></i>
                                <span class="d-md-none ms-1">Hapus</span>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-accent px-4">
                    <i class="bi bi-check-lg" aria-hidden="true"></i>
                    <span>Simpan Menu</span>
                </button>
                <a href="index.php" class="btn btn-outline-secondary btn-touch px-4">Batal</a>
            </div>
        </form>
    </div>
</div>

<template id="resepRowTemplate">
    <div class="row g-2 align-items-end resep-row">
        <div class="col-md-6">
            <label class="form-label small fw-semibold mb-1">Bahan Baku</label>
            <select class="form-select select-bahan" name="resep_bahan[]">
                <option value="" data-satuan="satuan">-- Pilih Bahan Baku (Opsional) --</option>
                <?php foreach ($bahanList as $b): ?>
                    <option value="<?= (int) $b['id_bahan'] ?>" data-satuan="<?= e($b['satuan']) ?>">
                        <?= e($b['nama_bahan']) ?> (Stok: <?= rtrim(rtrim(number_format((float) $b['stok_tersedia'], 2, ',', '.'), '0'), ',') . ' ' . e($b['satuan']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold mb-1">Takaran per Porsi</label>
            <div class="input-group">
                <input type="number" step="0.01" min="0.01" class="form-control" name="resep_jumlah[]" placeholder="Contoh: 150">
                <span class="input-group-text label-satuan">satuan</span>
            </div>
        </div>
        <div class="col-md-2">
            <button type="button" class="btn btn-outline-danger w-100 btn-hapus-resep" aria-label="Hapus baris resep">
                <i class="bi bi-trash" aria-hidden="true"></i>
                <span class="d-md-none ms-1">Hapus</span>
            </button>
        </div>
    </div>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const kategoriSelect = document.getElementById('kategori');
    const groupPedas = document.getElementById('group_pedas');
    const groupSuhu = document.getElementById('group_suhu');

    function toggleKategoriFields() {
        if (kategoriSelect.value === 'Makanan') {
            groupPedas.classList.remove('d-none');
            groupSuhu.classList.add('d-none');
        } else {
            groupPedas.classList.add('d-none');
            groupSuhu.classList.remove('d-none');
        }
    }

    kategoriSelect.addEventListener('change', toggleKategoriFields);
    toggleKategoriFields();

    const resepContainer = document.getElementById('resepContainer');
    const btnTambahBahan = document.getElementById('btnTambahBahan');
    const rowTemplate = document.getElementById('resepRowTemplate');

    function bindRowEvents(row) {
        const selectBahan = row.querySelector('.select-bahan');
        const labelSatuan = row.querySelector('.label-satuan');
        const btnHapus = row.querySelector('.btn-hapus-resep');

        selectBahan.addEventListener('change', function () {
            const opt = selectBahan.options[selectBahan.selectedIndex];
            labelSatuan.textContent = opt ? (opt.getAttribute('data-satuan') || 'satuan') : 'satuan';
        });

        btnHapus.addEventListener('click', function () {
            if (resepContainer.querySelectorAll('.resep-row').length > 1) {
                row.remove();
            } else {
                selectBahan.value = '';
                row.querySelector('input[name="resep_jumlah[]"]').value = '';
                labelSatuan.textContent = 'satuan';
            }
        });
    }

    resepContainer.querySelectorAll('.resep-row').forEach(bindRowEvents);

    btnTambahBahan.addEventListener('click', function () {
        const clone = rowTemplate.content.cloneNode(true);
        const newRow = clone.querySelector('.resep-row');
        bindRowEvents(newRow);
        resepContainer.appendChild(newRow);
    });
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>