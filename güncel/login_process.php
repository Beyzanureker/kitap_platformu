<?php
// login_process.php
session_start();
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kullanici_adi = trim($_POST['kullanici_adi']);
    $sifre = $_POST['sifre'];

    if ($kullanici_adi && $sifre) {
        $stmt = $conn->prepare("SELECT * FROM kullanicilar WHERE kullanici_adi = ?");
        $stmt->execute([$kullanici_adi]);
        $kullanici = $stmt->fetch();

        if ($kullanici) {
            // Şifre doğrulama
            if (password_verify($sifre, $kullanici['sifre'])) {
                $_SESSION['kullanici_id'] = $kullanici['id'];
                $_SESSION['kullanici_adi'] = $kullanici['kullanici_adi'];
                $_SESSION['rol'] = $kullanici['rol'];

                if ($kullanici['rol'] === 'admin') {
                    header("Location: admin.php");
                } else {
                    header("Location: user.php");
                }
                exit();
            }
        }
        
        // Kullanıcı adı veya şifre hatalıysa
        header("Location: login.php?hata=Incorrect username or password");
        exit();
    } else {
        header("Location: login.php?hata=Please fill in all fields");
        exit();
    }
} else {
    header("Location: index.php");
    exit();
}
?>