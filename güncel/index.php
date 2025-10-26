<?php
session_start();
include 'db.php';

$books_per_page = 12;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

$offset = ($page - 1) * $books_per_page;

$total_books = $conn->query("SELECT COUNT(*) FROM kitaplar")->fetchColumn();
$total_pages = ceil($total_books / $books_per_page);

$stmt = $conn->prepare("SELECT * FROM kitaplar ORDER BY kitap_adi LIMIT ? OFFSET ?");
$stmt->bindValue(1, $books_per_page, PDO::PARAM_INT);
$stmt->bindValue(2, $offset, PDO::PARAM_INT);
$stmt->execute();
$kitaplar = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Library</title>
    <link rel="stylesheet" href="stylee.css">
    <link rel="icon" href="favicon.png" type="image/png">
</head>
<body>
    <nav>
        <a href="#">Homepage</a>
        <a href="login.php">User Login</a>
        <a href="login_admin.php">Admin Login</a>
        <a href="register.php">Sign Up</a>
    </nav>
   <section id="anasayfa">
      
    </section>

    <h2>The books in the library</h2>

    <div class="search-section">
        <label for="tur">Book Type:</label>
        <select id="tur">
            <option value="">All</option>
            <option value="Novel">Novel</option>
            <option value="Poem">Poem</option>
            <option value="Manga">Manga</option>
            <option value="Literature">Literature</option>
            <option value="Theatre">Theatre</option>
            <option value="History">History</option>
            <option value="Speech">Speech</option>
            <option value="Fantastic">Fantastic</option>
            <option value="Thriller">Thriller</option>
            <option value="Fairy Tale">Fairy Tale</option>
            <option value="Dystopia">Dystopia</option>
        </select>
    </div>

    <div id="kitaplar-container" class="kitaplar-grid">
        <?php foreach ($kitaplar as $kitap): ?>
            <div class="kitap-karti">
                <?php if ($kitap['resim']): ?>
                    <img src="Uploads/<?= htmlspecialchars($kitap['resim']) ?>" alt="<?= 
                        htmlspecialchars($kitap['kitap_adi']) ?>">
                <?php else: ?>
                    <div class="resim-yok">No Image</div>
                <?php endif; ?>
                <div class="kitap-bilgileri">
                    <h3><?= htmlspecialchars($kitap['kitap_adi']) ?></h3>
                    <p><strong>Author:</strong> <?= htmlspecialchars($kitap['yazar_adi']) ?></p>
                    <p><strong>Publication time:</strong> <?= htmlspecialchars($kitap['yayin_yili']) ?></p>
                    <p><strong>Type:</strong> <?= htmlspecialchars($kitap['tur']) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>">« Previous</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?= $i ?>" <?= $i === $page ? 'class="active"' : '' ?>><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <a href="?page=<?= $page + 1 ?>">Next »</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <footer>
        <p>© 2025 Library App</p>
    </footer>

    <!-- AJAX Filtreleme -->
    <script>
    document.getElementById('tur').addEventListener('change', function () {
        const tur = this.value;

        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'filtrele.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

        xhr.onload = function () {
            if (xhr.status === 200) {
                document.getElementById('kitaplar-container').innerHTML = xhr.responseText;
            }
        };

        xhr.send('tur=' + encodeURIComponent(tur));
    });
    </script>
</body>
</html>
