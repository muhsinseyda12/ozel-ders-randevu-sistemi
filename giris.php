<?php
require_once __DIR__ . '/includes/baslat.php';

if (giris_yapmis_mi()) {
    yonlendir('panel.php');
}

$hatalar = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $email = temiz('email');
    $sifre = $_POST['sifre'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $hatalar[] = 'Geçerli bir e-posta adresi girin.';
    }
    if (!is_string($sifre) || $sifre === '') {
        $hatalar[] = 'Şifre boş bırakılamaz.';
    }

    if (!$hatalar) {
        $sorgu = $pdo->prepare('SELECT id, ad_soyad, sifre, rol FROM kullanicilar WHERE email = ? LIMIT 1');
        $sorgu->execute([$email]);
        $kayit = $sorgu->fetch();

        if ($kayit && password_verify($sifre, $kayit['sifre'])) {
            if (password_needs_rehash($kayit['sifre'], PASSWORD_DEFAULT)) {
                $yeni = $pdo->prepare('UPDATE kullanicilar SET sifre = ? WHERE id = ?');
                $yeni->execute([password_hash($sifre, PASSWORD_DEFAULT), $kayit['id']]);
            }
            oturum_ac($kayit);
            bildirim('Hoş geldiniz, ' . $kayit['ad_soyad'] . '!');
            yonlendir('panel.php');
        }
        $hatalar[] = 'E-posta veya şifre hatalı.';
    }
}

$sayfaBasligi = 'Giriş Yap';
require __DIR__ . '/includes/ust.php';
?>
<section class="kart form-kart">
    <h1>Giriş Yap</h1>
    <?php foreach ($hatalar as $h): ?>
        <div class="uyari uyari-hata"><?= e($h) ?></div>
    <?php endforeach; ?>
    <form method="post" novalidate>
        <?= csrf_alani() ?>
        <label>E-posta
            <input type="email" name="email" value="<?= e($email) ?>" required maxlength="150">
        </label>
        <label>Şifre
            <input type="password" name="sifre" required>
        </label>
        <button type="submit" class="btn btn-blok">Giriş Yap</button>
    </form>
    <p class="kucuk-yazi">Hesabınız yok mu? <a href="kayit.php">Kayıt olun</a></p>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
