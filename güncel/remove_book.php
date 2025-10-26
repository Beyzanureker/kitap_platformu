<?php
// remove_book.php
session_start();
include 'db.php';

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'kullanici') {
    header('Location: index.php');
    exit();
}

if (isset($_GET['kitap_id'])) {
    $kitap_id = (int)$_GET['kitap_id'];
    $kullanici_id = (int)$_SESSION['kullanici_id'];
    
    try {
        $stmt = $conn->prepare("DELETE FROM kullanici_kitaplari WHERE kullanici_id = ? AND kitap_id = ?");
        $stmt->execute([$kullanici_id, $kitap_id]);
    } catch (PDOException $e) {
        // Hata yönetimi
    }
}

header("Location: user.php");
exit();
?>