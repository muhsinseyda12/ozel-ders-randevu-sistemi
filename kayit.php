<?php
require_once __DIR__ . '/includes/baslat.php';

if (giris_yapmis_mi()) {
    yonlendir('panel.php');
}

$hatalar = [];
$veri = ['ad_soyad' => '', 'email' => '', 'telefon' => '', 'rol' => 'ogrenci'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $veri['ad_soyad'] = temiz('ad_soyad');
    $veri['email']    = temiz('email');
    $veri['telefon']  = temiz('telefon');
    $veri['rol']      = temiz('rol');
    $sifre            = $_POST['sifre'] ?? '';
    $sifreTekrar      = $_POST['sifre_tekrar'] ?? '';

    if (mb_strlen($veri['ad_soyad']) < 3 || mb_strlen($veri['ad_soyad']) > 100) {
        $hatalar[] = 'Ad soyad 3-100 karakter arasında olmalıdır.';
    }
    if (!filter_var($veri['email'], FILTER_VALIDATE_EMAIL)) {
        $hatalar[] = 'Geçerli bir e-posta adresi girin.';
    }
    if (!telefon_gecerli_mi($veri['telefon'])) {
        $hatalar[] = 'Telefon numarası 05XXXXXXXXX biçiminde olmalıdır.';
    }
    // Kayıt formundan yalnızca öğrenci veya eğitmen hesabı açılabilir
    if (!in_array($veri['rol'], ['ogrenci', 'egitmen'], true)) {
        $hatalar[] = 'Geçersiz hesap türü.';
    }
    if (!is_string($sifre) || strlen($sifre) < 8 || !preg_match('/[A-Za-z]/', $sifre) || !preg_match('/\d/', $sifre)) {
        $hatalar[] = 'Şifre en az 8 karakter olmalı, harf ve rakam içermelidir.';
    }
    if ($sifre !== $sifreTekrar) {
        $hatalar[] = 'Şifreler eşleşmiyor.';
    }

    if (!$hatalar) {
        $kontrol = $pdo->prepare('SELECT COUNT(*) FROM kullanicilar WHERE email = ?');
        $kontrol->execute([$veri['email']]);
        if ($kontrol->fetchColumn() > 0) {
            $hatalar[] = 'Bu e-posta adresi zaten kayıtlı.';
        }
    }

    if (!$hatalar) {
        $ekle = $pdo->prepare(
            'INSERT INTO kullanicilar (ad_soyad, email, sifre, telefon, rol) VALUES (?, ?, ?, ?, ?)'
        );
        $ekle->execute([
            $veri['ad_soyad'],
            $veri['email'],
            password_hash($sifre, PASSWORD_DEFAULT),
            $veri['telefon'] ?: null,
            $veri['rol'],
        ]);
        bildirim('Kayıt başarılı! Şimdi giriş yapabilirsiniz.');
        yonlendir('giris.php');
    }
}

$sayfaBasligi = 'Kayıt Ol';
require __DIR__ . '/includes/ust.php';
?>
<section class="kart form-kart">
    <h1>Kayıt Ol</h1>
    <?php foreach ($hatalar as $h): ?>
        <div class="uyari uyari-hata"><?= e($h) ?></div>
    <?php endforeach; ?>
    <form method="post" novalidate>
        <?= csrf_alani() ?>
        <label>Ad Soyad
            <input type="text" name="ad_soyad" value="<?= e($veri['ad_soyad']) ?>" required maxlength="100">
        </label>
        <label>E-posta
            <input type="email" name="email" value="<?= e($veri['email']) ?>" required maxlength="150">
        </label>
        <label>Telefon (isteğe bağlı)
            <input type="tel" name="telefon" value="<?= e($veri['telefon']) ?>" placeholder="05XXXXXXXXX" maxlength="15">
        </label>
        <label>Hesap Türü
            <select name="rol">
                <option value="ogrenci" <?= $veri['rol'] === 'ogrenci' ? 'selected' : '' ?>>Öğrenci</option>
                <option value="egitmen" <?= $veri['rol'] === 'egitmen' ? 'selected' : '' ?>>Eğitmen</option>
            </select>
        </label>
        <div class="iki-kolon">
            <label>Şifre
                <input type="password" name="sifre" required minlength="8">
            </label>
            <label>Şifre (Tekrar)
                <input type="password" name="sifre_tekrar" required minlength="8">
            </label>
        </div>
        <button type="submit" class="btn btn-blok">Kayıt Ol</button>
    </form>
    <p class="kucuk-yazi">Zaten hesabınız var mı? <a href="giris.php">Giriş yapın</a></p>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
