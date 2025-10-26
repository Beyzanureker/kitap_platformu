<?php
// login.php
session_start();
if (isset($_SESSION['rol'])) {
    header("Location: " . ($_SESSION['rol'] === 'admin' ? 'admin.php' : 'user.php'));
    exit();
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>User Login</title>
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

        h2 {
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
        <a href="login_admin.php">Admin Login</a>
        <a href="register.php">Sign Up</a>
    </nav>

    <div class="container">
        <h2>User Login</h2>

        <?php if (isset($_GET['hata'])): ?>
            <p class="mesaj hata"><?= htmlspecialchars($_GET['hata']) ?></p>
        <?php endif; ?>

        <form action="login_process.php" method="POST">
            <div class="input-group">
                <label for="kullanici_adi">User name</label>
                <input type="text" id="kullanici_adi" name="kullanici_adi" required>
            </div>

            <div class="input-group">
                <label for="sifre">Password</label>
                <input type="password" id="sifre" name="sifre" required>
            </div>

            <button type="submit">Log in</button>
        </form>

        <div class="links">
            <a href="register.php">Sign Up</a>
        </div>
    </div>

</body>
</html>