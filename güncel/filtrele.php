<?php
// filtrele.php
include 'db.php';

$tur = isset($_POST['tur']) ? trim($_POST['tur']) : '';

if ($tur !== '') {
    $stmt = $conn->prepare("SELECT * FROM kitaplar WHERE tur = ?");
    $stmt->execute([$tur]);
} else {
    $stmt = $conn->query("SELECT * FROM kitaplar");
}
$kitaplar = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($kitaplar as $kitap): ?>
    <div class="kitap-karti">
        <?php if ($kitap['resim']): ?>
            <img src="Uploads/<?= htmlspecialchars($kitap['resim']) ?>" alt="<?= htmlspecialchars($kitap['kitap_adi']) ?>">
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
