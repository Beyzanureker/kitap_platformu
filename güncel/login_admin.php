<?php
// login_admin.php
session_start();
include 'db.php';

if (isset($_SESSION['rol'])) {
    if ($_SESSION['rol'] === 'admin') {
        header('Location: admin.php');
    } else {
        header('Location: user.php');
    }
    exit();
}

$mesaj = '';
$mesaj_class = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $mesaj = 'Geçersiz istek.';
        $mesaj_class = 'hata';
    } else {
        $kullanici_adi = trim($_POST['kullanici_adi']);
        $sifre = $_POST['psw'];

        if ($kullanici_adi && $sifre) {
            try {
                $stmt = $conn->prepare("SELECT * FROM kullanicilar WHERE kullanici_adi = ? AND rol = 'admin'");
                $stmt->execute([$kullanici_adi]);
                $kullanici = $stmt->fetch();

                if ($kullanici && password_verify($sifre, $kullanici['sifre'])) {
                    $_SESSION['kullanici_id'] = $kullanici['id'];
                    $_SESSION['kullanici_adi'] = $kullanici['kullanici_adi'];
                    $_SESSION['rol'] = $kullanici['rol'];
                    header('Location: admin.php');
                    exit();
                } else {
                    $mesaj = 'Incorrect username, password, or the user is not an admin.';
                    $mesaj_class = 'hata';
                }
            } catch (PDOException $e) {
                error_log("Giriş hatası: " . $e->getMessage());
                $mesaj = 'An error occurred during login.';
                $mesaj_class = 'hata';
            }
        } else {
            $mesaj = 'Please fill in all fields.';
            $mesaj_class = 'hata';
        }
    }
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Admin Giriş</title>
    <link rel="icon" href="favicon.png" type="image/png">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, sans-serif;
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
        }

        nav a:hover {
            color: #c8e6c9;
        }

        .container {
            max-width: 420px;
            margin: 80px auto;
            background-color: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        h1 {
            text-align: center;
            color: #2e7d32;
            margin-bottom: 20px;
        }

        .mesaj {
            padding: 12px;
            text-align: center;
            border-radius: 6px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .mesaj.hata {
            background-color: #ffcdd2;
            color: #b71c1c;
            border: 1px solid #ef9a9a;
        }

        label {
            font-weight: 600;
        }

        .input-group {
            margin-bottom: 20px;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px;
            margin-top: 6px;
            border: 2px solid #a5d6a7;
            border-radius: 6px;
            font-size: 1rem;
        }

        input:focus {
            border-color: #2e7d32;
            outline: none;
        }

        button {
            width: 100%;
            padding: 14px;
            background-color: #388e3c;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #2e7d32;
        }

        .links {
            text-align: center;
            margin-top: 20px;
        }

        .links a {
            color: #2e7d32;
            text-decoration: none;
            margin: 0 10px;
        }

        .links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

    <nav>
        <a href="index.php">Homepage</a>
        <a href="login.php">User Login</a>
        <a href="register.php">Sign Up</a>
    </nav>

    <div class="container">
        <h1>Admin Login</h1>

        <?php if ($mesaj): ?>
            <p class="mesaj <?= htmlspecialchars($mesaj_class) ?>"><?= htmlspecialchars($mesaj) ?></p>
        <?php endif; ?>

        <form action="login_admin.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

            <div class="input-group">
                <label for="kullanici_adi">User name</label>
                <input type="text" id="kullanici_adi" name="kullanici_adi" required>
            </div>

            <div class="input-group">
                <label for="psw">Password</label>
                <input type="password" id="psw" name="psw" required>
            </div>

            <button type="submit">Log in</button>
        </form>

        <div class="links">
            <a href="index.php">User Page</a> |
            <a href="register.php">Sign Up</a>
        </div>
    </div>

</body>
</html>