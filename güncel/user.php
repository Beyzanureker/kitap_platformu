<?php
// user.php
session_start();
include 'db.php';

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'kullanici') {
    header('Location: index.php');
    exit();
}

$kullanici_id = (int) $_SESSION['kullanici_id'];
$mesaj = '';
$mesaj_class = '';

// Number of books per page
$books_per_page = 12;

// Get current page from URL, default to 1
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;

// Calculate offset for SQL query
$offset = ($page - 1) * $books_per_page;

// Kitap ekleme işlemi
if (isset($_GET['kitap_id'])) {
    $kitap_id = (int) $_GET['kitap_id'];

    $kitap_kontrol = $conn->prepare("SELECT id FROM kitaplar WHERE id = ?");
    $kitap_kontrol->execute([$kitap_id]);
    if ($kitap_kontrol->rowCount() > 0) {
        $kontrol = $conn->prepare("SELECT * FROM kullanici_kitaplari WHERE kullanici_id = ? AND kitap_id = ?");
        $kontrol->execute([$kullanici_id, $kitap_id]);

        if ($kontrol->rowCount() == 0) {
            $ekle = $conn->prepare("INSERT INTO kullanici_kitaplari (kullanici_id, kitap_id) VALUES (?, ?)");
            $ekle->execute([$kullanici_id, $kitap_id]);
            $mesaj = "The book has been successfully added to your list.";
            $mesaj_class = 'basari';
        } else {
            $mesaj = "This book is already on your list.";
            $mesaj_class = 'hata';
        }
    } else {
        $mesaj = "Invalid book ID.";
        $mesaj_class = 'hata';
    }
}

// Filtreleme parametreleri
$filtre = isset($_GET['filtre']) ? trim($_GET['filtre']) : '';
$arama_terimi = isset($_GET['arama']) ? trim($_GET['arama']) : '';

// Tüm kitapları getir (filtreli)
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

// Get total number of books (with filter applied)
$stmt = $conn->prepare($count_sorgu);
if (!empty($parametreler)) {
    $stmt->execute($parametreler);
} else {
    $stmt->execute();
}
$total_books = $stmt->fetchColumn();
$total_pages = ceil($total_books / $books_per_page);

// Fetch books for the current page
$sorgu .= " ORDER BY kitap_adi LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sorgu);
foreach ($parametreler as $index => $param) {
    $stmt->bindValue($index + 1, $param, PDO::PARAM_STR);
}
$stmt->bindValue(count($parametreler) + 1, $books_per_page, PDO::PARAM_INT);
$stmt->bindValue(count($parametreler) + 2, $offset, PDO::PARAM_INT);
$stmt->execute();
$kitaplar = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Kullanıcının kitaplarını getir (resim bilgisi ile birlikte)
$kendi_listesi = $conn->prepare("
    SELECT k.id, k.kitap_adi, k.yazar_adi, k.resim, k.yayin_yili, k.tur
    FROM kitaplar k
    JOIN kullanici_kitaplari uk ON k.id = uk.kitap_id
    WHERE uk.kullanici_id = ?
    ORDER BY k.kitap_adi
");
$kendi_listesi->execute([$kullanici_id]);
$kendi_kitaplar = $kendi_listesi->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Panel</title>
    <link rel="stylesheet" href="stylee.css">
    <link rel="icon" href="favicon.png" type="image/png">
    <style>
        /* Carousel Stilleri */
        .carousel-container {
            position: relative;
            max-width: 100%;
            margin: 20px 0;
            background: linear-gradient(135deg, #667eea 0%,rgb(27, 136, 133) 100%);
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }

        .carousel-title {
            color: white;
            text-align: center;
            margin-bottom: 20px;
            font-size: 24px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .carousel-wrapper {
            position: relative;
            overflow: hidden;
            border-radius: 10px;
        }

        .carousel-track {
            display: flex;
            transition: transform 0.5s ease-in-out;
        }

        .carousel-item {
            min-width: 200px;
            margin-right: 20px;
            background: white;
            border-radius: 10px;
            padding: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            text-align: center;
            position: relative;
        }

        .carousel-item img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .carousel-item .resim-yok {
            width: 100%;
            height: 150px;
            background: linear-gradient(45deg, #f0f0f0, #e0e0e0);
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            margin-bottom: 10px;
            color: #888;
            font-size: 14px;
        }

        .carousel-item h4 {
            font-size: 16px;
            margin: 5px 0;
            color: #2c3e50;
            font-weight: bold;
        }

        .carousel-item p {
            font-size: 14px;
            margin: 3px 0;
            color: #666;
        }

        .remove-btn {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #e74c3c;
            color: white;
            border: none;
            border-radius: 50%;
            width: 25px;
            height: 25px;
            cursor: pointer;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.3s;
        }

        .remove-btn:hover {
            background: #c0392b;
        }

        .carousel-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255,255,255,0.8);
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background-color 0.3s;
            z-index: 10;
        }

        .carousel-nav:hover {
            background: rgba(255,255,255,1);
        }

        .carousel-nav.prev {
            left: 10px;
        }

        .carousel-nav.next {
            right: 10px;
        }

        .empty-list {
            text-align: center;
            color: white;
            font-size: 18px;
            padding: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 10px;
            border: 2px dashed rgba(255,255,255,0.3);
        }

        .empty-list-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        /* Responsive tasarım */
        @media (max-width: 768px) {
            .carousel-item {
                min-width: 150px;
            }
            
            .carousel-nav {
                width: 35px;
                height: 35px;
                font-size: 16px;

            }

        }
        .carousel-container {
    background:rgb(27, 136, 133);
}
    </style>
</head>
<body>
    <nav>
        <a href="#">Homepage</a>
        <a href="login.php">User Login</a>
        <a href="login_admin.php">Admin Login</a>
        <a href="register.php">Sign Up</a>
        <a href="logout.php">Log Out</a>
    </nav>

    <!-- Okunanlar Listem Carousel - Sayfanın En Üstünde -->
    <div class="carousel-container">
        <h2 class="carousel-title">📚 MY READING LIST</h2>
        
        <?php if (count($kendi_kitaplar) > 0): ?>
            <div class="carousel-wrapper">
                <button class="carousel-nav prev" onclick="moveCarousel(-1)">‹</button>
                <div class="carousel-track" id="carouselTrack">
                    <?php foreach ($kendi_kitaplar as $kitap): ?>
                        <div class="carousel-item">
                            <a href="remove_book.php?kitap_id=<?= $kitap['id'] ?>" 
                               class="remove-btn" 
                               onclick="return confirm('Are you sure you want to remove this book from your list?')"
                               title="Remove from the list">×</a>
                            
                            <?php if ($kitap['resim']): ?>
                                <img src="Uploads/<?= htmlspecialchars($kitap['resim']) ?>" 
                                     alt="<?= htmlspecialchars($kitap['kitap_adi']) ?>">
                            <?php else: ?>
                                <div class="resim-yok">No Image</div>
                            <?php endif; ?>
                            
                            <h4><?= htmlspecialchars($kitap['kitap_adi']) ?></h4>
                            <p><strong><?= htmlspecialchars($kitap['yazar_adi']) ?></strong></p>
                            <?php if ($kitap['yayin_yili']): ?>
                                <p><?= htmlspecialchars($kitap['yayin_yili']) ?></p>
                            <?php endif; ?>
                            <?php if ($kitap['tur']): ?>
                                <p><em><?= htmlspecialchars($kitap['tur']) ?></em></p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="carousel-nav next" onclick="moveCarousel(1)">›</button>
            </div>
        <?php else: ?>
            <div class="empty-list">
                <div class="empty-list-icon">📖</div>
                <p>You haven't added any books yet.</p>
                <p>You can add the ones you liked from the books below to your list!</p>
            </div>
        <?php endif; ?>
    </div>

    <script>
        let currentPosition = 0;
        const itemWidth = 220; // 200px genişlik + 20px margin
        const visibleItems = Math.floor(window.innerWidth / itemWidth);
        const totalItems = <?= count($kendi_kitaplar) ?>;
        const maxPosition = Math.max(0, totalItems - visibleItems);

        function moveCarousel(direction) {
            currentPosition += direction;
            
            if (currentPosition < 0) {
                currentPosition = 0;
            } else if (currentPosition > maxPosition) {
                currentPosition = maxPosition;
            }
            
            const track = document.getElementById('carouselTrack');
            const translateX = -(currentPosition * itemWidth);
            track.style.transform = translateX(${translateX}px);
        }

        // Responsive carousel on window resize
        window.addEventListener('resize', function() {
            const newVisibleItems = Math.floor(window.innerWidth / itemWidth);
            const newMaxPosition = Math.max(0, totalItems - newVisibleItems);
            
            if (currentPosition > newMaxPosition) {
                currentPosition = newMaxPosition;
                moveCarousel(0);
            }
        });

        // Touch/swipe support for mobile
        let startX = 0;
        let isDragging = false;

        document.getElementById('carouselTrack').addEventListener('touchstart', function(e) {
            startX = e.touches[0].clientX;
            isDragging = true;
        });

        document.getElementById('carouselTrack').addEventListener('touchmove', function(e) {
            if (!isDragging) return;
            e.preventDefault();
        });

        document.getElementById('carouselTrack').addEventListener('touchend', function(e) {
            if (!isDragging) return;
            
            const endX = e.changedTouches[0].clientX;
            const diff = startX - endX;
            
            if (Math.abs(diff) > 50) {
                if (diff > 0) {
                    moveCarousel(1); // Swipe left - move right
                } else {
                    moveCarousel(-1); // Swipe right - move left
                }
            }
            
            isDragging = false;
        });
    </script>

    <h2>The books in the library</h2>

    <?php if ($mesaj): ?>
        <p class="mesaj <?= htmlspecialchars($mesaj_class) ?>"><?= htmlspecialchars($mesaj) ?></p>
    <?php endif; ?>

    <!-- Filtreleme Formu -->
    <form method="GET" action="" class="search-section">
        <select name="filtre">
            <option value="">Select a filter</option>
            <option value="kitap" <?= $filtre === 'kitap' ? 'selected' : '' ?>>According to title</option>
            <option value="yazar" <?= $filtre === 'yazar' ? 'selected' : '' ?>>According to author</option>
        </select>
        <input type="text" name="arama" placeholder="Arama..." value="<?= htmlspecialchars($arama_terimi) ?>">
        <button type="submit">Filter</button>
        <a href="user.php">Clean the filter</a>
    </form>

    <!-- Kitap Listesi (Grid Layout with Images) -->
    <div class="kitaplar-grid">
        <?php foreach ($kitaplar as $kitap): ?>
            <div class="kitap-karti">
                <?php if ($kitap['resim']): ?>
                    <img src="Uploads/<?= htmlspecialchars($kitap['resim']) ?>" alt="<?= htmlspecialchars($kitap['kitap_adi']) ?>">
                <?php else: ?>
                    <div class="resim-yok">No Image</div>
                <?php endif; ?>
                <div class="kitap-bilgileri">
                    <h3><?= htmlspecialchars($kitap['kitap_adi']) ?></h3>
                    <p><strong>Author:</strong> <?= htmlspecialchars($kitap['yazar_adi']) ?></p>
                    <p><strong>Publication date:</strong> <?= htmlspecialchars($kitap['yayin_yili']) ?></p>
                    <p><strong>Type:</strong> <?= htmlspecialchars($kitap['tur']) ?></p>
                <form method="GET" style="display:inline;">
                    <input type="hidden" name="kitap_id" value="<?= $kitap['id'] ?>">
                    <input type="hidden" name="page" value="<?= $page ?>">
                    <input type="hidden" name="filtre" value="<?= htmlspecialchars($filtre) ?>">
                    <input type="hidden" name="arama" value="<?= htmlspecialchars($arama_terimi) ?>">
                    <button type="submit" class="ekle-buton">Add to my list</button>
                </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Pagination Links -->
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

    <footer>
        <p>© 2025 Library App</p>
    </footer>
</body>
</html>