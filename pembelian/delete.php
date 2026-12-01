<?php
require_once __DIR__ . '/../config/db.php';

$idPembelian = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idPembelian || !$pdo) {
    set_flash('warning', 'Permintaan hapus pembelian tidak valid.');
    header('Location: index.php');
    exit;
}

try {
    $pdo->beginTransaction();

    $stmtGet = $pdo->prepare("SELECT id_bahan, jumlah_dibeli FROM transaksi_pembelian WHERE id_pembelian = :id");
    $stmtGet->execute([':id' => $idPembelian]);
    $row = $stmtGet->fetch();

    if (!$row) {
        $pdo->rollBack();
        set_flash('warning', 'Data pembelian tidak ditemukan.');
        header('Location: index.php');
        exit;
    }

    $stmtDel = $pdo->prepare("DELETE FROM transaksi_pembelian WHERE id_pembelian = :id");
    $stmtDel->execute([':id' => $idPembelian]);

    $stmtStok = $pdo->prepare(
        "UPDATE bahan_baku
         SET stok_tersedia = GREATEST(0, stok_tersedia - :jumlah)
         WHERE id_bahan = :id_bahan"
    );
    $stmtStok->execute([
        ':jumlah' => (float) $row['jumlah_dibeli'],
        ':id_bahan' => (int) $row['id_bahan'],
    ]);

    $pdo->commit();
    set_flash('success', 'Riwayat pembelian berhasil dihapus dan stok bahan telah disesuaikan.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('danger', 'Gagal menghapus riwayat pembelian: ' . $e->getMessage());
}

header('Location: index.php');
exit;
