<?php
require_once __DIR__ . '/../config/db.php';

$idPemasok = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idPemasok || !$pdo) {
    set_flash('warning', 'Permintaan hapus pemasok tidak valid.');
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM pemasok WHERE id_pemasok = :id");
    $stmt->execute([':id' => $idPemasok]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Data pemasok berhasil dihapus.');
    } else {
        set_flash('warning', 'Data pemasok tidak ditemukan.');
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23503') {
        set_flash('warning', 'Pemasok tidak dapat dihapus karena sudah memiliki riwayat transaksi pembelian.');
    } else {
        set_flash('danger', 'Gagal menghapus pemasok: ' . $e->getMessage());
    }
}

header('Location: index.php');
exit;
