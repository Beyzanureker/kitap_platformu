<?php
session_start();
include 'db.php';

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header('Location: index.php');
    exit();
}

$mesaj = '';
$mesaj_class = '';

$books_per_page = 12;

$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

$offset = ($page - 1) * $books_per_page;

$filtre = isset($_GET['filtre']) ? trim($_GET['filtre']) : '';
$arama_terimi = isset($_GET['arama']) ? trim($_GET['arama']) : '';

$sorgu = "SELECT * FROM kitaplar";
$count_sorgu = "SELECT COUNT(*) FROM kitaplar";
$parametreler = [];

if (!empty($arama_terimi)) {
    if ($filtre === 'kitap') {
        $sorgu .= " WHERE kitap_adi LIKE ?";
        $count_sorgu .= " WHERE kitap_adi LIKE ?";
        $parametreler[] = "%$arama_terimi%";
    } elseif ($filtre === 'yazar') {
        $sorgu .= " WHERE yazar_adi LIKE ?";
        $count_sorgu .= " WHERE yazar_adi LIKE ?";
        $parametreler[] = "%$arama_terimi%";
    }
}

$stmt = $conn->prepare($count_sorgu);
if (!empty($parametreler)) {
    $stmt->execute($parametreler);
} else {
    $stmt->execute();
}
$total_books = $stmt->fetchColumn();
$total_pages = ceil($total_books / $books_per_page);

$sorgu .= " ORDER BY kitap_adi LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sorgu);

foreach ($parametreler as $index => $param) {
    $stmt->bindValue($index + 1, $param, PDO::PARAM_STR);
}

$stmt->bindValue(count($parametreler) + 1, $books_per_page, PDO::PARAM_INT);
$stmt->bindValue(count($parametreler) + 2, $offset, PDO::PARAM_INT);
$stmt->execute();
$kitaplar = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                
                if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                    
                    $mesaj_class = 'hata';
                } else {
                    $kitap_adi = trim($_POST['kitap_adi']);
                    $yazar_adi = trim($_POST['yazar_adi']);
                    $yayin_yili = (int)$_POST['yayin_yili'];
                    $tur = trim($_POST['tur']);
                    
                    $resim_adi = '';
                    if (isset($_FILES['resim']) && $_FILES['resim']['error'] === 0) {
                        $resim = $_FILES['resim'];
                        $uzanti = pathinfo($resim['name'], PATHINFO_EXTENSION);
                        $resim_adi = uniqid() . '.' . $uzanti;
                        move_uploaded_file($resim['tmp_name'], 'Uploads/' . $resim_adi);
                    }
                    if (strlen($kitap_adi) > 0 && strlen($yazar_adi) > 0) {
                        try {
                            $stmt = $conn->prepare("INSERT INTO kitaplar (kitap_adi, yazar_adi, resim, yayin_yili, tur) VALUES (?, ?, ?, ?, ?)");
                            $stmt->execute([$kitap_adi, $yazar_adi, $resim_adi, $yayin_yili, $tur]);
                            $mesaj = "Book successfully added!";
                            $mesaj_class = 'basari';
                        } catch (PDOException $e) {
                            $mesaj = "An error occurred while adding a book: " . $e->getMessage();
                            $mesaj_class = 'hata';
                        }
                    }
                }
                break;
            
            case 'update':
                if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
                  
                    $mesaj_class = 'hata';
                } else {
                    $kitap_id = (int)$_POST['kitap_id'];
                    $kitap_adi = trim($_POST['kitap_adi']);
                    $yazar_adi = trim($_POST['yazar_adi']);
                    $yayin_yili = (int)$_POST['yayin_yili'];
                    $tur = trim($_POST['tur']);
                    
                    $resim_adi = $_POST['mevcut_resim'];
                    if (isset($_FILES['resim']) && $_FILES['resim']['error'] === 0) {
                        $resim = $_FILES['resim'];
                        $uzanti = pathinfo($resim['name'], PATHINFO_EXTENSION);
                        $resim_adi = uniqid() . '.' . $uzanti;
                        move_uploaded_file($resim['tmp_name'], 'Uploads/' . $resim_adi);
                       
                        if (!empty($_POST['mevcut_resim'])) {
                            @unlink('Uploads/' . $_POST['mevcut_resim']);
                        }
                    }

                    if (strlen($kitap_adi) > 0 && strlen($yazar_adi) > 0) {
                        try {
                            $stmt = $conn->prepare("UPDATE kitaplar SET kitap_adi=?, yazar_adi=?, resim=?, yayin_yili=?, tur=? WHERE id=?");
                            $stmt->execute([$kitap_adi, $yazar_adi, $resim_adi, $yayin_yili, $tur, $kitap_id]);
                            $mesaj = "The book has been successfully updated!";
                            $mesaj_class = 'basari';
                        } catch (PDOException $e) {
                            $mesaj = "An error occurred while updating the book.";
                            $mesaj_class = 'hata';
                        }
                    }
                }
                break;
        }
    }
}
if (isset($_GET['sil'])) {
    $kitap_id = (int)$_GET['sil'];
    try {
        $stmt = $conn->prepare("SELECT resim FROM kitaplar WHERE id = ?");
        $stmt->execute([$kitap_id]);
        $kitap = $stmt->fetch();
        if ($kitap['resim']) {
            @unlink('Uploads/' . $kitap['resim']);
        }

        $stmt = $conn->prepare("DELETE FROM kitaplar WHERE id = ?");
        $stmt->execute([$kitap_id]);
        $mesaj = "The book was successfully deleted!";
        $mesaj_class = 'basari';
    } catch (PDOException $e) {
        $mesaj = "An error occurred while deleting the book.";
        $mesaj_class = 'hata';
    }
}
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - Book Management</title>
    <link rel="stylesheet" href="stylee.css">
    <link rel="icon" href="favicon.png" type="image/png">

   <style>
        nav {
            background-color:#388e3c;
            padding: 15px 25px;
            display: flex;
        }
    </style>
</head>
<body>
    <nav style="display: flex; justify-content: space-between; align-items: center;">
    <h2 style="color: white;">Admin Panel - Book Management</h2>
    <a href="logout.php" style="margin-left: auto; text-decoration: none; color: white;">Log out</a>
</nav>
    <?php if ($mesaj): ?>
        <p class="mesaj <?= htmlspecialchars($mesaj_class) ?>"><?= htmlspecialchars($mesaj) ?></p>
    <?php endif; ?>

   <h3>Add New Book</h3>
<form method="POST" action="" class="search-section" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
    <input type="hidden" name="action" value="add">
    
    <label>Name:</label><br>
    <input type="text" name="kitap_adi" required maxlength="255"><br>

    <label>Author:</label><br>
    <input type="text" name="yazar_adi" required maxlength="255"><br>

    <label>Year:</label><br>
    <input type="number" name="yayin_yili" min="1000" max="<?= date('Y') ?>"><br>

    <label>Type:</label><br>
    <input type="text" name="tur" maxlength="100"><br>

    <label>Image:</label><br>
    <input type="file" id="fileInput" name="resim" accept="image/*" style="display:none;">
    <button type="button" onclick="document.getElementById('fileInput').click()">Choose File</button><br>

    <button type="submit">Add Book</button>
</form>

    <h3>Book List</h3>
    <form method="GET" action="" class="search-section">
        <select name="filtre">
            <option value="">Add Filter</option>
            <option value="kitap" <?= $filtre === 'kitap' ? 'selected' : '' ?>>by Title</option>
            <option value="yazar" <?= $filtre === 'yazar' ? 'selected' : '' ?>>by Author</option>
        </select>
        <input type="text" name="arama" placeholder="Arama..." value="<?= htmlspecialchars($arama_terimi) ?>">
        <button type="submit">Filter</button>
        <a href="admin.php">Remove Filter</a>
    </form>

    <table class="kitap-tablosu">
        <tr>
        <th>ID</th>
        <th>Image</th>
        <th>Title</th>
        <th>Author</th>
        <th>Year</th>
        <th>Type</th>
        <th>Processes</th>
    </tr>
</thead>
<tbody>
    <?php foreach ($kitaplar as $kitap): ?>
        <tr>
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="kitap_id" value="<?= $kitap['id'] ?>">
                <input type="hidden" name="mevcut_resim" value="<?= htmlspecialchars($kitap['resim']) ?>">
                
                <td><?= htmlspecialchars($kitap['id']) ?></td>
                <td>
                    <?php if ($kitap['resim']): ?>
                        <img src="Uploads/<?= htmlspecialchars($kitap['resim']) ?>" width="50" height="70"><br>
                    <?php endif; ?>
                    <input type="file" id="fileInput_<?= $kitap['id'] ?>" name="resim" accept="image/*" style="display:none;">
                    <button type="button" onclick="document.getElementById('fileInput_<?= $kitap['id'] ?>').click()">Choose File</button>
                </td>
                <td><input type="text" name="kitap_adi" value="<?= htmlspecialchars($kitap['kitap_adi']) ?>" required></td>
                <td><input type="text" name="yazar_adi" value="<?= htmlspecialchars($kitap['yazar_adi']) ?>" required></td>
                <td><input type="number" name="yayin_yili" value="<?= htmlspecialchars($kitap['yayin_yili']) ?>" min="1000" max="<?= date('Y') ?>"></td>
                <td><input type="text" name="tur" value="<?= htmlspecialchars($kitap['tur']) ?>" maxlength="100"></td>
                <td>
                    <button type="submit">Update</button>
                    <a href="?sil=<?= $kitap['id'] ?>&filtre=<?= urlencode($filtre) ?>&arama=<?= urlencode($arama_terimi) ?>" onclick="return confirm('Are you sure you want to delete this book?')">Delete</a>
                </td>
            </form>
        </tr>
    <?php endforeach; ?>
</tbody>
    </table>
    
    <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>&filtre=<?= urlencode($filtre) ?>&arama=<?= urlencode($arama_terimi) ?>">« Previous</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?= $i ?>&filtre=<?= urlencode($filtre) ?>&arama=<?= urlencode($arama_terimi) ?>" <?= $i === $page ? 'class="active"' : '' ?>><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($page < $total_pages): ?>
                <a href="?page=<?= $page + 1 ?>&filtre=<?= urlencode($filtre) ?>&arama=<?= urlencode($arama_terimi) ?>">Next »</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</body>
</html>