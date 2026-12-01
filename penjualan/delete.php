<?php
require_once __DIR__ . '/../config/db.php';

$idPenjualan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idPenjualan || !$pdo) {
    set_flash('warning', 'Permintaan hapus transaksi tidak valid.');
    header('Location: index.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // 1. Kunci baris nota & cek status pesanan sebelum dihapus
    $stmtHeader = $pdo->prepare(
        "SELECT status_pesanan
         FROM transaksi_penjualan
         WHERE id_penjualan = :id
         FOR UPDATE"
    );
    $stmtHeader->execute([':id' => $idPenjualan]);
    $nota = $stmtHeader->fetch(PDO::FETCH_ASSOC);

    if (!$nota) {
        $pdo->rollBack();
        set_flash('warning', 'Data transaksi tidak ditemukan.');
        header('Location: index.php');
        exit;
    }

    // 2. Pulihkan stok porsi menu & bahan baku resep hanya jika status pesanan bukan 'Batal'
    if ($nota['status_pesanan'] !== 'Batal') {
        $stmtDetail = $pdo->prepare(
            "SELECT id_menu, jumlah_porsi
             FROM detail_penjualan
             WHERE id_penjualan = :id"
        );
        $stmtDetail->execute([':id' => $idPenjualan]);
        $daftarItem = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

        $stmtPulihkanStokMenu = $pdo->prepare(
            "UPDATE menu
             SET stok_porsi = stok_porsi + :jumlah_porsi
             WHERE id_menu = :id_menu"
        );
        $stmtResepMenu = $pdo->prepare(
            "SELECT id_bahan, jumlah_dibutuhkan
             FROM resep
             WHERE id_menu = :id_menu"
        );

        $kebutuhanBahan = [];

        foreach ($daftarItem as $item) {
            $idMenu = (int) $item['id_menu'];
            $jumlahPorsi = (int) $item['jumlah_porsi'];

            $stmtPulihkanStokMenu->execute([
                ':jumlah_porsi' => $jumlahPorsi,
                ':id_menu'      => $idMenu,
            ]);

            $stmtResepMenu->execute([':id_menu' => $idMenu]);
            foreach ($stmtResepMenu->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $idBahan = (int) $r['id_bahan'];
                $butuh = round((float) $r['jumlah_dibutuhkan'] * $jumlahPorsi, 2);
                $kebutuhanBahan[$idBahan] = round(($kebutuhanBahan[$idBahan] ?? 0) + $butuh, 2);
            }
        }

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
    }

    // 3. Hapus nota penjualan (detail_penjualan ikut terhapus via ON DELETE CASCADE)
    $stmtHapus = $pdo->prepare("DELETE FROM transaksi_penjualan WHERE id_penjualan = :id");
    $stmtHapus->execute([':id' => $idPenjualan]);

    $pdo->commit();
    $pesanHapus = $nota['status_pesanan'] !== 'Batal'
        ? 'Nota transaksi #' . $idPenjualan . ' berhasil dihapus serta stok porsi menu dan bahan baku resep telah dipulihkan.'
        : 'Nota transaksi #' . $idPenjualan . ' berhasil dihapus.';
    set_flash('success', $pesanHapus);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Gagal menghapus transaksi: ' . $e->getMessage());
}

header('Location: index.php');
exit;