<?php
require_once __DIR__ . '/../config/db.php';

$pageTitle = 'Catat Penjualan';
$activePage = 'penjualan';

$pelangganList = [];
$menuList = [];
$errors = [];

if ($pdo) {
    try {
        $pelangganList = $pdo->query("SELECT id_pelanggan, nama_pelanggan, jenis_pelanggan FROM pelanggan ORDER BY nama_pelanggan")->fetchAll();
        $menuList = $pdo->query(
            "SELECT m.id_menu, m.nama_menu, m.harga_jual, m.stok_porsi,
                    pm.tingkat_pedas, pn.tipe_suhu
             FROM menu m
             LEFT JOIN produk_makanan pm ON m.id_menu = pm.id_menu
             LEFT JOIN produk_minuman pn ON m.id_menu = pn.id_menu
             WHERE m.status_tersedia = 'Tersedia'
             ORDER BY m.nama_menu"
        )->fetchAll();
    } catch (PDOException $e) {
        $errors[] = 'Gagal memuat data pelanggan atau menu: ' . $e->getMessage();
    }
}

$defaultTipePelanggan = empty($pelangganList) ? 'baru' : 'terdaftar';
$form = [
    'tipe_pelanggan' => $_POST['tipe_pelanggan'] ?? $defaultTipePelanggan,
    'id_pelanggan' => $_POST['id_pelanggan'] ?? '',
    'nama_pelanggan' => trim($_POST['nama_pelanggan'] ?? ''),
    'no_telepon' => trim($_POST['no_telepon'] ?? ''),
    'jenis_pelanggan' => $_POST['jenis_pelanggan'] ?? 'Langsung',
    'no_pesanan' => trim($_POST['no_pesanan'] ?? ''),
    'alamat' => trim($_POST['alamat'] ?? ''),
    'metode_pembayaran' => $_POST['metode_pembayaran'] ?? 'Tunai',
    'status_pembayaran' => $_POST['status_pembayaran'] ?? 'Lunas',
    'status_pesanan' => $_POST['status_pesanan'] ?? 'Diproses',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    if (!in_array($form['tipe_pelanggan'], ['terdaftar', 'baru'], true)) {
        $errors[] = 'Pilihan tipe pelanggan tidak valid.';
    }

    $idPelanggan = null;
    if ($form['tipe_pelanggan'] === 'terdaftar') {
        $idPelanggan = filter_var($form['id_pelanggan'], FILTER_VALIDATE_INT);
        if (!$idPelanggan) {
            $errors[] = 'Silakan pilih pelanggan terdaftar terlebih dahulu.';
        }
    } else {
        if ($form['nama_pelanggan'] === '' || mb_strlen($form['nama_pelanggan']) > 50) {
            $errors[] = 'Nama pelanggan baru wajib diisi (maksimal 50 karakter).';
        }
        if (mb_strlen($form['no_telepon']) > 15) {
            $errors[] = 'Nomor telepon maksimal 15 karakter.';
        }
        if (!in_array($form['jenis_pelanggan'], ['Langsung', 'WhatsApp'], true)) {
            $errors[] = 'Jenis pelanggan harus Langsung atau WhatsApp.';
        }
        if ($form['jenis_pelanggan'] === 'Langsung' && $form['no_pesanan'] === '') {
            $errors[] = 'Nomor pesanan wajib diisi untuk pembeli langsung (contoh: A-03).';
        }
        if ($form['jenis_pelanggan'] === 'WhatsApp' && $form['alamat'] === '') {
            $errors[] = 'Alamat wajib diisi untuk pembeli WhatsApp.';
        }
    }

    if (!in_array($form['metode_pembayaran'], ['Tunai', 'QRIS'], true)) {
        $errors[] = 'Metode pembayaran tidak valid.';
    }
    if (!in_array($form['status_pembayaran'], ['Belum Lunas', 'Lunas'], true)) {
        $errors[] = 'Status pembayaran tidak valid.';
    }
    if (!in_array($form['status_pesanan'], ['Diproses', 'Selesai', 'Batal'], true)) {
        $errors[] = 'Status pesanan tidak valid.';
    }
    if ($form['status_pesanan'] === 'Selesai' && $form['status_pembayaran'] === 'Belum Lunas') {
        $errors[] = 'Status pesanan tidak dapat diset Selesai jika status pembayaran masih Belum Lunas.';
    }

    $rawMenus = $_POST['id_menu'] ?? [];
    $rawJumlah = $_POST['jumlah_porsi'] ?? [];
    $rawReqPedas = $_POST['request_pedas'] ?? [];
    $rawReqSuhu = $_POST['request_suhu'] ?? [];
    $aggregatedItems = [];

    if (is_array($rawMenus) && is_array($rawJumlah)) {
        foreach ($rawMenus as $idx => $menuIdRaw) {
            $menuId = filter_var($menuIdRaw, FILTER_VALIDATE_INT);
            $jumlah = filter_var($rawJumlah[$idx] ?? 0, FILTER_VALIDATE_INT);
            if ($menuId && $jumlah && $jumlah > 0) {
                if (!isset($aggregatedItems[$menuId])) {
                    $aggregatedItems[$menuId] = [
                        'jumlah' => 0,
                        'request_pedas' => $rawReqPedas[$idx] ?? null,
                        'request_suhu' => $rawReqSuhu[$idx] ?? null,
                    ];
                }
                $aggregatedItems[$menuId]['jumlah'] += $jumlah;
            }
        }
    }

    if (empty($aggregatedItems)) {
        $errors[] = 'Minimal pilih satu menu dengan jumlah porsi lebih dari 0.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            if ($form['tipe_pelanggan'] === 'baru') {
                $stmtPel = $pdo->prepare(
                    "INSERT INTO pelanggan (nama_pelanggan, no_telepon, jenis_pelanggan)
                     VALUES (:nama_pelanggan, :no_telepon, :jenis_pelanggan)"
                );
                $stmtPel->execute([
                    ':nama_pelanggan' => $form['nama_pelanggan'],
                    ':no_telepon' => $form['no_telepon'] !== '' ? $form['no_telepon'] : null,
                    ':jenis_pelanggan' => $form['jenis_pelanggan'],
                ]);
                $idPelanggan = (int) $pdo->lastInsertId();

                if ($form['jenis_pelanggan'] === 'Langsung') {
                    $stmtSubPel = $pdo->prepare(
                        "INSERT INTO pembeli_langsung (id_pelanggan, no_pesanan)
                         VALUES (:id_pelanggan, :no_pesanan)"
                    );
                    $stmtSubPel->execute([
                        ':id_pelanggan' => $idPelanggan,
                        ':no_pesanan' => $form['no_pesanan'],
                    ]);
                } else {
                    $stmtSubPel = $pdo->prepare(
                        "INSERT INTO pembeli_wa (id_pelanggan, alamat)
                         VALUES (:id_pelanggan, :alamat)"
                    );
                    $stmtSubPel->execute([
                        ':id_pelanggan' => $idPelanggan,
                        ':alamat' => $form['alamat'],
                    ]);
                }
            }

            // Kunci baris menu (FOR UPDATE OF m) & hitung kebutuhan bahan baku dari tabel resep
            $stmtHarga = $pdo->prepare(
                "SELECT m.id_menu, m.nama_menu, m.harga_jual, m.stok_porsi,
                        pm.tingkat_pedas, pn.tipe_suhu
                 FROM menu m
                 LEFT JOIN produk_makanan pm ON m.id_menu = pm.id_menu
                 LEFT JOIN produk_minuman pn ON m.id_menu = pn.id_menu
                 WHERE m.id_menu = :id
                 FOR UPDATE OF m"
            );
            $stmtResepMenu = $pdo->prepare(
                "SELECT id_bahan, jumlah_dibutuhkan
                 FROM resep
                 WHERE id_menu = :id_menu"
            );

            $detailRows = [];
            $kebutuhanBahan = [];
            $totalBayar = 0;

            foreach ($aggregatedItems as $menuId => $itemInput) {
                $stmtHarga->execute([':id' => $menuId]);
                $menuRow = $stmtHarga->fetch();
                if (!$menuRow) {
                    throw new RuntimeException('Menu dengan ID ' . $menuId . ' tidak ditemukan.');
                }

                $jumlahPorsi = $itemInput['jumlah'];
                $stokTersedia = (int) $menuRow['stok_porsi'];

                // Validasi kecukupan stok porsi jika pesanan aktif (bukan Batal)
                if ($form['status_pesanan'] !== 'Batal' && $stokTersedia < $jumlahPorsi) {
                    throw new RuntimeException(
                        'Stok porsi "' . $menuRow['nama_menu'] . '" tidak mencukupi (tersisa ' . $stokTersedia . ' porsi).'
                    );
                }

                // Akumulasi kebutuhan bahan baku berdasarkan resep menu x jumlah porsi
                $stmtResepMenu->execute([':id_menu' => $menuId]);
                foreach ($stmtResepMenu->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $idBahan = (int) $r['id_bahan'];
                    $butuh = round((float) $r['jumlah_dibutuhkan'] * $jumlahPorsi, 2);
                    $kebutuhanBahan[$idBahan] = round(($kebutuhanBahan[$idBahan] ?? 0) + $butuh, 2);
                }

                $subtotal = (int) $menuRow['harga_jual'] * $jumlahPorsi;
                $totalBayar += $subtotal;

                $reqPedas = null;
                $reqSuhu = null;
                if ($menuRow['tingkat_pedas'] !== null) {
                    $pedasRaw = $itemInput['request_pedas'];
                    $pedasVal = ($pedasRaw !== '' && $pedasRaw !== null)
                        ? filter_var($pedasRaw, FILTER_VALIDATE_INT)
                        : false;
                    $reqPedas = ($pedasVal !== false && $pedasVal >= 0 && $pedasVal <= 5)
                        ? $pedasVal
                        : (int) $menuRow['tingkat_pedas'];
                } elseif ($menuRow['tipe_suhu'] !== null) {
                    $suhuVal = (string) ($itemInput['request_suhu'] ?? '');
                    $reqSuhu = in_array($suhuVal, ['Es', 'Panas'], true)
                        ? $suhuVal
                        : $menuRow['tipe_suhu'];
                }

                $detailRows[] = [
                    'id_menu' => $menuId,
                    'jumlah_porsi' => $jumlahPorsi,
                    'subtotal' => $subtotal,
                    'request_pedas' => $reqPedas,
                    'request_suhu' => $reqSuhu,
                ];
            }

            // Validasi kecukupan stok bahan baku jika pesanan aktif (bukan Batal)
            if ($form['status_pesanan'] !== 'Batal' && !empty($kebutuhanBahan)) {
                ksort($kebutuhanBahan);
                $stmtCekBahan = $pdo->prepare(
                    "SELECT id_bahan, nama_bahan, stok_tersedia, satuan
                     FROM bahan_baku
                     WHERE id_bahan = :id_bahan
                     FOR UPDATE"
                );

                foreach ($kebutuhanBahan as $idBahan => $totalButuh) {
                    $stmtCekBahan->execute([':id_bahan' => $idBahan]);
                    $bahanRow = $stmtCekBahan->fetch(PDO::FETCH_ASSOC);
                    if (!$bahanRow) {
                        throw new RuntimeException('Data bahan baku pada resep tidak ditemukan.');
                    }

                    $stokBahan = (float) $bahanRow['stok_tersedia'];
                    if ($stokBahan < $totalButuh) {
                        $fmtButuh = rtrim(rtrim(number_format($totalButuh, 2, ',', '.'), '0'), ',');
                        $fmtSisa = rtrim(rtrim(number_format($stokBahan, 2, ',', '.'), '0'), ',');
                        throw new RuntimeException(
                            'Stok bahan baku "' . $bahanRow['nama_bahan'] . '" tidak mencukupi untuk resep pesanan (butuh '
                            . $fmtButuh . ' ' . $bahanRow['satuan'] . ', tersisa ' . $fmtSisa . ' ' . $bahanRow['satuan'] . ').'
                        );
                    }
                }
            }

            $stmtTrans = $pdo->prepare(
                "INSERT INTO transaksi_penjualan
                 (id_pelanggan, total_bayar, metode_pembayaran, status_pembayaran, status_pesanan)
                 VALUES (:id_pelanggan, :total_bayar, :metode_pembayaran, :status_pembayaran, :status_pesanan)"
            );
            $stmtTrans->execute([
                ':id_pelanggan' => $idPelanggan,
                ':total_bayar' => $totalBayar,
                ':metode_pembayaran' => $form['metode_pembayaran'],
                ':status_pembayaran' => $form['status_pembayaran'],
                ':status_pesanan' => $form['status_pesanan'],
            ]);

            $idPenjualan = (int) $pdo->lastInsertId();

            $stmtDetail = $pdo->prepare(
                "INSERT INTO detail_penjualan
                 (id_penjualan, id_menu, jumlah_porsi, subtotal, request_pedas, request_suhu)
                 VALUES (:id_penjualan, :id_menu, :jumlah_porsi, :subtotal, :request_pedas, :request_suhu)"
            );
            $stmtKurangiStokMenu = $pdo->prepare(
                "UPDATE menu
                 SET stok_porsi = stok_porsi - :jumlah_porsi
                 WHERE id_menu = :id_menu"
            );

            foreach ($detailRows as $item) {
                $stmtDetail->execute([
                    ':id_penjualan' => $idPenjualan,
                    ':id_menu' => $item['id_menu'],
                    ':jumlah_porsi' => $item['jumlah_porsi'],
                    ':subtotal' => $item['subtotal'],
                    ':request_pedas' => $item['request_pedas'],
                    ':request_suhu' => $item['request_suhu'],
                ]);

                // Kurangi stok porsi menu secara otomatis (trigger DB ubah status jika jadi 0)
                if ($form['status_pesanan'] !== 'Batal') {
                    $stmtKurangiStokMenu->execute([
                        ':jumlah_porsi' => $item['jumlah_porsi'],
                        ':id_menu' => $item['id_menu'],
                    ]);
                }
            }

            // Potong stok bahan baku secara otomatis sesuai komposisi resep
            if ($form['status_pesanan'] !== 'Batal' && !empty($kebutuhanBahan)) {
                $stmtKurangiStokBahan = $pdo->prepare(
                    "UPDATE bahan_baku
                     SET stok_tersedia = stok_tersedia - :jumlah_butuh
                     WHERE id_bahan = :id_bahan"
                );
                foreach ($kebutuhanBahan as $idBahan => $totalButuh) {
                    $stmtKurangiStokBahan->execute([
                        ':jumlah_butuh' => $totalButuh,
                        ':id_bahan' => $idBahan,
                    ]);
                }
            }

            $pdo->commit();
            $pesanSukses = $form['status_pesanan'] !== 'Batal'
                ? 'Nota penjualan #' . $idPenjualan . ' berhasil disimpan; stok porsi menu dan bahan baku resep otomatis diperbarui.'
                : 'Nota penjualan #' . $idPenjualan . ' (status Batal) berhasil disimpan.';
            set_flash('success', $pesanSukses);
            header('Location: detail.php?id=' . $idPenjualan);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Gagal menyimpan transaksi: ' . $e->getMessage();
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
    <h1 class="h3 fw-bold mb-1">Catat Nota Penjualan</h1>
    <p class="mb-0" style="color: #4B5563;">Pilih pelanggan terdaftar atau daftarkan pelanggan baru, lalu pilih menu dan varian pesanan.</p>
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

<?php if (empty($menuList)): ?>
    <div class="card rounded-3 shadow-sm border-0">
        <div class="card-body p-4 text-center">
            <h2 class="h5 fw-semibold mb-2">Menu tersedia belum ada</h2>
            <p class="mb-3" style="color: #4B5563;">
                Tambahkan minimal satu menu dengan status Tersedia sebelum mencatat transaksi penjualan.
            </p>
            <a href="<?= e(app_url('menu/index.php')) ?>" class="btn btn-accent px-3">Kelola Daftar Menu</a>
        </div>
    </div>
<?php else: ?>
    <div class="card rounded-3 shadow-sm border-0">
        <div class="card-body p-3 p-md-4">
            <form method="POST" action="create.php" id="formPenjualan" novalidate>
                <div class="mb-4">
                    <span class="form-label fw-semibold d-block mb-2">Pilihan Pelanggan</span>
                    <div class="d-flex flex-wrap gap-3 mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="tipe_pelanggan" id="tipe_terdaftar"
                                   value="terdaftar" <?= $form['tipe_pelanggan'] === 'terdaftar' ? 'checked' : '' ?>>
                            <label class="form-check-label fw-medium" for="tipe_terdaftar">Pelanggan Terdaftar</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="tipe_pelanggan" id="tipe_baru"
                                   value="baru" <?= $form['tipe_pelanggan'] === 'baru' ? 'checked' : '' ?>>
                            <label class="form-check-label fw-medium" for="tipe_baru">Pelanggan Baru</label>
                        </div>
                    </div>

                    <div id="section_terdaftar" class="p-3 rounded-3 bg-light border">
                        <label for="id_pelanggan" class="form-label fw-semibold">Pilih Pelanggan</label>
                        <select class="form-select" id="id_pelanggan" name="id_pelanggan">
                            <option value="">-- Pilih Pelanggan --</option>
                            <?php foreach ($pelangganList as $p): ?>
                                <option value="<?= (int) $p['id_pelanggan'] ?>" <?= (string) $form['id_pelanggan'] === (string) $p['id_pelanggan'] ? 'selected' : '' ?>>
                                    <?= e($p['nama_pelanggan']) ?> (<?= e($p['jenis_pelanggan']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="section_baru" class="p-3 rounded-3 bg-light border d-none">
                        <div class="row g-3">
                            <div class="col-md-5">
                                <label for="nama_pelanggan" class="form-label fw-semibold">Nama Pelanggan</label>
                                <input type="text" class="form-control" id="nama_pelanggan" name="nama_pelanggan" maxlength="50"
                                       value="<?= e($form['nama_pelanggan']) ?>" placeholder="Nama lengkap pelanggan">
                            </div>
                            <div class="col-md-4">
                                <label for="no_telepon" class="form-label fw-semibold">No. Telepon (Opsional)</label>
                                <input type="text" class="form-control" id="no_telepon" name="no_telepon" maxlength="15"
                                       value="<?= e($form['no_telepon']) ?>" placeholder="08xxxxxxxxxx">
                            </div>
                            <div class="col-md-3">
                                <label for="jenis_pelanggan" class="form-label fw-semibold">Jenis Pelanggan</label>
                                <select class="form-select" id="jenis_pelanggan" name="jenis_pelanggan">
                                    <option value="Langsung" <?= $form['jenis_pelanggan'] === 'Langsung' ? 'selected' : '' ?>>Langsung</option>
                                    <option value="WhatsApp" <?= $form['jenis_pelanggan'] === 'WhatsApp' ? 'selected' : '' ?>>WhatsApp</option>
                                </select>
                            </div>
                            <div class="col-md-6" id="group_no_pesanan">
                                <label for="no_pesanan" class="form-label fw-semibold">No. Pesanan</label>
                                <input type="text" class="form-control" id="no_pesanan" name="no_pesanan" maxlength="20"
                                       value="<?= e($form['no_pesanan']) ?>" placeholder="Contoh: A-03">
                            </div>
                            <div class="col-12 d-none" id="group_alamat">
                                <label for="alamat" class="form-label fw-semibold">Alamat Pengiriman</label>
                                <input type="text" class="form-control" id="alamat" name="alamat" maxlength="200"
                                       value="<?= e($form['alamat']) ?>" placeholder="Alamat lengkap pemesan WhatsApp">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label for="metode_pembayaran" class="form-label fw-semibold">Metode Pembayaran</label>
                        <select class="form-select" id="metode_pembayaran" name="metode_pembayaran" required>
                            <option value="Tunai" <?= $form['metode_pembayaran'] === 'Tunai' ? 'selected' : '' ?>>Tunai</option>
                            <option value="QRIS" <?= $form['metode_pembayaran'] === 'QRIS' ? 'selected' : '' ?>>QRIS</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="status_pembayaran" class="form-label fw-semibold">Status Pembayaran</label>
                        <select class="form-select" id="status_pembayaran" name="status_pembayaran" required>
                            <option value="Lunas" <?= $form['status_pembayaran'] === 'Lunas' ? 'selected' : '' ?>>Lunas</option>
                            <option value="Belum Lunas" <?= $form['status_pembayaran'] === 'Belum Lunas' ? 'selected' : '' ?>>Belum Lunas</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="status_pesanan" class="form-label fw-semibold">Status Pesanan</label>
                        <select class="form-select" id="status_pesanan" name="status_pesanan" required>
                            <option value="Diproses" <?= $form['status_pesanan'] === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                            <option value="Selesai" <?= $form['status_pesanan'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                            <option value="Batal" <?= $form['status_pesanan'] === 'Batal' ? 'selected' : '' ?>>Batal</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h5 fw-bold mb-0">Item Pesanan</h2>
                    <button type="button" class="btn btn-outline-secondary btn-sm btn-touch px-3" id="btnTambahItem">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        <span>Tambah Baris Menu</span>
                    </button>
                </div>

                <div id="daftarItem" class="d-flex flex-column gap-2 mb-3">
                    <div class="row g-2 align-items-end item-row p-2 rounded-3 bg-light border">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold mb-1">Menu</label>
                            <select class="form-select select-menu" name="id_menu[]" required>
                                <option value="" data-harga="0" data-stok="0" data-kategori="" data-pedas="" data-suhu="">-- Pilih Menu --</option>
                                <?php foreach ($menuList as $m): ?>
                                    <?php
                                    $kat = $m['tingkat_pedas'] !== null ? 'makanan' : ($m['tipe_suhu'] !== null ? 'minuman' : '');
                                    ?>
                                    <option value="<?= (int) $m['id_menu'] ?>"
                                            data-harga="<?= (int) $m['harga_jual'] ?>"
                                            data-stok="<?= (int) $m['stok_porsi'] ?>"
                                            data-kategori="<?= e($kat) ?>"
                                            data-pedas="<?= e((string) ($m['tingkat_pedas'] ?? '')) ?>"
                                            data-suhu="<?= e((string) ($m['tipe_suhu'] ?? '')) ?>">
                                        <?= e($m['nama_menu']) ?> (<?= e(rupiah((int) $m['harga_jual'])) ?> — Stok: <?= (int) $m['stok_porsi'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold mb-1">Request Varian</label>
                            <div class="varian-placeholder form-control-plaintext small" style="color: #4B5563;">Pilih menu dahulu</div>
                            <input type="hidden" class="val-pedas" name="request_pedas[]" value="">
                            <input type="hidden" class="val-suhu" name="request_suhu[]" value="">
                            <select class="form-select select-pedas d-none">
                                <option value="0">0 - Tidak Pedas</option>
                                <option value="1">1 - Pedas Ringan</option>
                                <option value="2">2 - Sedang</option>
                                <option value="3">3 - Pedas</option>
                                <option value="4">4 - Sangat Pedas</option>
                                <option value="5">5 - Ekstra Pedas</option>
                            </select>
                            <select class="form-select select-suhu d-none">
                                <option value="Es">Es</option>
                                <option value="Panas">Panas</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label small fw-semibold mb-1">Jumlah Porsi</label>
                            <input type="number" class="form-control input-jumlah angka" name="jumlah_porsi[]" min="1" value="1" required>
                        </div>
                        <div class="col-6 col-md-2">
                            <span class="form-label small fw-semibold mb-1 d-block">Subtotal</span>
                            <div class="form-control-plaintext fw-semibold angka preview-subtotal">Rp 0</div>
                        </div>
                        <div class="col-md-1 text-end">
                            <button type="button" class="btn btn-outline-danger btn-touch w-100 btn-hapus-item" aria-label="Hapus baris menu">
                                <i class="bi bi-trash" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 p-3 rounded-3 bg-light border mb-4">
                    <span class="fw-semibold">Estimasi Total Bayar (dihitung ulang di server)</span>
                    <span class="h4 fw-bold mb-0 angka" id="previewTotal">Rp 0</span>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-accent px-4">
                        <i class="bi bi-check-lg" aria-hidden="true"></i>
                        <span>Simpan Transaksi</span>
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary btn-touch px-4">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const radioTerdaftar = document.getElementById('tipe_terdaftar');
        const radioBaru = document.getElementById('tipe_baru');
        const sectionTerdaftar = document.getElementById('section_terdaftar');
        const sectionBaru = document.getElementById('section_baru');
        const selectPelanggan = document.getElementById('id_pelanggan');
        const inputNama = document.getElementById('nama_pelanggan');
        const selectJenis = document.getElementById('jenis_pelanggan');
        const groupNoPesanan = document.getElementById('group_no_pesanan');
        const inputNoPesanan = document.getElementById('no_pesanan');
        const groupAlamat = document.getElementById('group_alamat');
        const inputAlamat = document.getElementById('alamat');

        const daftarItem = document.getElementById('daftarItem');
        const btnTambah = document.getElementById('btnTambahItem');
        const previewTotal = document.getElementById('previewTotal');

        function togglePelanggan() {
            const isBaru = radioBaru.checked;
            sectionTerdaftar.classList.toggle('d-none', isBaru);
            sectionBaru.classList.toggle('d-none', !isBaru);
            selectPelanggan.required = !isBaru;
            inputNama.required = isBaru;
            toggleJenisPelanggan();
        }

        function toggleJenisPelanggan() {
            const isBaru = radioBaru.checked;
            const isLangsung = selectJenis.value === 'Langsung';
            groupNoPesanan.classList.toggle('d-none', !isLangsung);
            groupAlamat.classList.toggle('d-none', isLangsung);
            inputNoPesanan.required = isBaru && isLangsung;
            inputAlamat.required = isBaru && !isLangsung;
        }

        function syncHiddenVarian(row) {
            const select = row.querySelector('.select-menu');
            const opt = select.options[select.selectedIndex];
            const kategori = opt ? opt.dataset.kategori || '' : '';
            const valPedas = row.querySelector('.val-pedas');
            const valSuhu = row.querySelector('.val-suhu');
            const selectPedas = row.querySelector('.select-pedas');
            const selectSuhu = row.querySelector('.select-suhu');

            if (kategori === 'makanan') {
                valPedas.value = selectPedas.value;
                valSuhu.value = '';
            } else if (kategori === 'minuman') {
                valPedas.value = '';
                valSuhu.value = selectSuhu.value;
            } else {
                valPedas.value = '';
                valSuhu.value = '';
            }
        }

        function updateVarianRow(row) {
            const select = row.querySelector('.select-menu');
            const opt = select.options[select.selectedIndex];
            const kategori = opt ? opt.dataset.kategori || '' : '';
            const defaultPedas = opt ? opt.dataset.pedas || '0' : '0';
            const defaultSuhu = opt ? opt.dataset.suhu || 'Es' : 'Es';
            const stok = parseInt(opt ? opt.dataset.stok || '0' : '0', 10);

            const placeholder = row.querySelector('.varian-placeholder');
            const selectPedas = row.querySelector('.select-pedas');
            const selectSuhu = row.querySelector('.select-suhu');
            const jumlahInput = row.querySelector('.input-jumlah');

            if (stok > 0) {
                jumlahInput.max = stok;
            } else {
                jumlahInput.removeAttribute('max');
            }

            if (kategori === 'makanan') {
                placeholder.classList.add('d-none');
                selectPedas.classList.remove('d-none');
                selectPedas.value = defaultPedas !== '' ? defaultPedas : '0';
                selectSuhu.classList.add('d-none');
            } else if (kategori === 'minuman') {
                placeholder.classList.add('d-none');
                selectSuhu.classList.remove('d-none');
                selectSuhu.value = defaultSuhu !== '' ? defaultSuhu : 'Es';
                selectPedas.classList.add('d-none');
            } else {
                placeholder.classList.remove('d-none');
                selectPedas.classList.add('d-none');
                selectSuhu.classList.add('d-none');
            }

            syncHiddenVarian(row);
        }

        function formatRupiah(angka) {
            return 'Rp ' + angka.toLocaleString('id-ID');
        }

        function hitungTotal() {
            let total = 0;
            daftarItem.querySelectorAll('.item-row').forEach(function (row) {
                const select = row.querySelector('.select-menu');
                const jumlahInput = row.querySelector('.input-jumlah');
                const subtotalEl = row.querySelector('.preview-subtotal');
                const selectedOpt = select.options[select.selectedIndex];
                const harga = parseInt(selectedOpt ? selectedOpt.dataset.harga || '0' : '0', 10);
                const jumlah = Math.max(0, parseInt(jumlahInput.value || '0', 10));
                const subtotal = harga * jumlah;
                subtotalEl.textContent = formatRupiah(subtotal);
                total += subtotal;
            });
            previewTotal.textContent = formatRupiah(total);
        }

        btnTambah.addEventListener('click', function () {
            const firstRow = daftarItem.querySelector('.item-row');
            const clone = firstRow.cloneNode(true);
            clone.querySelector('.select-menu').selectedIndex = 0;
            clone.querySelector('.input-jumlah').value = 1;
            clone.querySelector('.preview-subtotal').textContent = 'Rp 0';
            daftarItem.appendChild(clone);
            updateVarianRow(clone);
            hitungTotal();
        });

        daftarItem.addEventListener('click', function (e) {
            const btn = e.target.closest('.btn-hapus-item');
            if (!btn) return;
            if (daftarItem.querySelectorAll('.item-row').length > 1) {
                btn.closest('.item-row').remove();
                hitungTotal();
            }
        });

        daftarItem.addEventListener('change', function (e) {
            const row = e.target.closest('.item-row');
            if (!row) return;
            if (e.target.classList.contains('select-menu')) {
                updateVarianRow(row);
            } else if (e.target.classList.contains('select-pedas') || e.target.classList.contains('select-suhu')) {
                syncHiddenVarian(row);
            }
            hitungTotal();
        });
        daftarItem.addEventListener('input', hitungTotal);

        radioTerdaftar.addEventListener('change', togglePelanggan);
        radioBaru.addEventListener('change', togglePelanggan);
        selectJenis.addEventListener('change', toggleJenisPelanggan);

        togglePelanggan();
        daftarItem.querySelectorAll('.item-row').forEach(updateVarianRow);
        hitungTotal();
    });
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>