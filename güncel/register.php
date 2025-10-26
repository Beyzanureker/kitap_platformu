<?php
// register.php
session_start();
include 'db.php';

$mesaj = '';
$mesaj_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kullanici_adi = trim($_POST['kullanici_adi']);
    $sifre = $_POST['sifre'];

    if (strlen($kullanici_adi) > 0 && strlen($sifre) >= 6) {
        // Kullanıcı adı kontrolü
        $stmt = $conn->prepare("SELECT id FROM kullanicilar WHERE kullanici_adi = ?");
        $stmt->execute([$kullanici_adi]);
        if ($stmt->rowCount() > 0) {
            $mesaj = "This username has already been taken";
            $mesaj_class = 'hata';
        } else {
            // Şifreyi hash'le
            $sifre_hash = password_hash($sifre, PASSWORD_DEFAULT);
            $rol = 'kullanici';

            try {
                $stmt = $conn->prepare("INSERT INTO kullanicilar (kullanici_adi, sifre, rol) VALUES (?, ?, ?)");
                $stmt->execute([$kullanici_adi, $sifre_hash, $rol]);

                // Otomatik giriş yap
                $kullanici_id = $conn->lastInsertId();
                $_SESSION['kullanici_id'] = $kullanici_id;
                $_SESSION['kullanici_adi'] = $kullanici_adi;
                $_SESSION['rol'] = $rol;

                header("Location: user.php");
                exit();
            } catch (PDOException $e) {
                $mesaj = "An error occurred during registration.";
                $mesaj_class = 'hata';
            }
        }
    } else {
        $mesaj = "Username and password (minimum 6 characters) are required.";
        $mesaj_class = 'hata';
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Sign Up</title>
    <link rel="icon" href="favicon.png" type="image/png">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #e8f5e9;
            margin: 0;
            padding: 0;
            color: #1b5e20;
        }

        nav {
            background-color: #2e7d32;
            padding: 15px 25px;
            display: flex;
            justify-content: center;
            gap: 30px;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 1.1rem;
            transition: color 0.3s ease;
        }

        nav a:hover {
            color: #c8e6c9;
        }

        h2 {
            text-align: center;
            margin-top: 40px;
            color: #2e7d32;
            font-size: 2rem;
        }

        .mesaj {
            max-width: 400px;
            margin: 20px auto;
            padding: 15px;
            text-align: center;
            border-radius: 5px;
            font-weight: bold;
        }

        .mesaj.hata {
            background-color: #ffcdd2;
            color: #b71c1c;
            border: 1px solid #ef9a9a;
        }

        .mesaj.basarili {
            background-color: #c8e6c9;
            color: #1b5e20;
            border: 1px solid #a5d6a7;
        }

        form.search-section {
            max-width: 420px;
            margin: 30px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border: 2px solid #a5d6a7;
            border-radius: 6px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: #2e7d32;
            outline: none;
        }

        button[type="submit"] {
            width: 100%;
            padding: 12px;
            background-color: #388e3c;
            color: white;
            font-size: 1.1rem;
            font-weight: 600;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        button[type="submit"]:hover {
            background-color: #2e7d32;
        }
    </style>
</head>
<body>
    <nav>
        <a href="index.php">Homepage</a>
        <a href="login.php">Log in </a>
    </nav>

    <h2>Sign Up</h2>

    <?php if ($mesaj): ?>
        <p class="mesaj <?= htmlspecialchars($mesaj_class) ?>"><?= htmlspecialchars($mesaj) ?></p>
    <?php endif; ?>

    <form action="register.php" method="POST" class="search-section">
        <label for="kullanici_adi">User name:</label>
        <input type="text" name="kullanici_adi" id="kullanici_adi" required>

        <label for="sifre">Password:</label>
        <input type="password" name="sifre" id="sifre" required minlength="6">

        <button type="submit">Sign Up</button>
    </form>
</body>
</html>