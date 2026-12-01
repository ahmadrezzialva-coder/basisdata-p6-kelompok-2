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

    // 2. Pulihkan stok porsi hanya jika status pesanan bukan 'Batal'
    if ($nota['status_pesanan'] !== 'Batal') {
        $stmtDetail = $pdo->prepare(
            "SELECT id_menu, jumlah_porsi
             FROM detail_penjualan
             WHERE id_penjualan = :id"
        );
        $stmtDetail->execute([':id' => $idPenjualan]);
        $daftarItem = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

        $stmtPulihkanStok = $pdo->prepare(
            "UPDATE menu
             SET stok_porsi = stok_porsi + :jumlah_porsi
             WHERE id_menu = :id_menu"
        );

        foreach ($daftarItem as $item) {
            $stmtPulihkanStok->execute([
                ':jumlah_porsi' => (int) $item['jumlah_porsi'],
                ':id_menu'      => (int) $item['id_menu'],
            ]);
        }
    }

    // 3. Hapus nota penjualan (detail_penjualan ikut terhapus via ON DELETE CASCADE)
    $stmtHapus = $pdo->prepare("DELETE FROM transaksi_penjualan WHERE id_penjualan = :id");
    $stmtHapus->execute([':id' => $idPenjualan]);

    $pdo->commit();
    set_flash('success', 'Nota transaksi #' . $idPenjualan . ' berhasil dihapus dan stok porsi menu telah dipulihkan.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Gagal menghapus transaksi: ' . $e->getMessage());
}

header('Location: index.php');
exit;