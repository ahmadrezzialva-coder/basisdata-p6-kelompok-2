<?php
require_once __DIR__ . '/../config/db.php';

$idBahan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$idBahan || !$pdo) {
    set_flash('warning', 'Permintaan hapus bahan baku tidak valid.');
    header('Location: index.php');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM bahan_baku WHERE id_bahan = :id");
    $stmt->execute([':id' => $idBahan]);

    if ($stmt->rowCount() > 0) {
        set_flash('success', 'Data bahan baku berhasil dihapus.');
    } else {
        set_flash('warning', 'Data bahan baku tidak ditemukan.');
    }
} catch (PDOException $e) {
    if ($e->getCode() === '23503') {
        set_flash('warning', 'Bahan baku tidak dapat dihapus karena masih terhubung dengan data resep atau detail pembelian.');
    } else {
        set_flash('danger', 'Gagal menghapus bahan baku: ' . $e->getMessage());
    }
}

header('Location: index.php');
exit;
