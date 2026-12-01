<?php
require_once __DIR__ . '/../config/db.php';

$idMenu = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idMenu || !$pdo) {
    set_flash('warning', 'Permintaan hapus menu tidak valid.');
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM menu WHERE id_menu = :id");
    $stmt->execute([':id' => $idMenu]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Menu beserta varian dan resep terkait berhasil dihapus.');
    } else {
        set_flash('warning', 'Data menu tidak ditemukan.');
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23503') {
        set_flash('warning', 'Menu tidak dapat dihapus karena sudah memiliki riwayat transaksi penjualan.');
    } else {
        set_flash('danger', 'Gagal menghapus menu: ' . $e->getMessage());
    }
}

header('Location: index.php');
exit;