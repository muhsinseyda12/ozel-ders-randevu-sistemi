<?php
/**
 * Kullanıcının kendi bilgilerini ve şifresini güncellemesi
 */
require_once __DIR__ . '/includes/baslat.php';
$kullanici = yetki_gerekli();

$s = $pdo->prepare('SELECT ad_soyad, email, telefon, sifre FROM kullanicilar WHERE id = ?');
$s->execute([$kullanici['id']]);
$kayit = $s->fetch();
if (!$kayit) {
    yonlendir('cikis.php');
}

$hatalar = [];
$form = ['ad_soyad' => $kayit['ad_soyad'], 'telefon' => $kayit['telefon'] ?? ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $form['ad_soyad'] = temiz('ad_soyad');
    $form['telefon']  = temiz('telefon');
    $mevcut = $_POST['mevcut_sifre'] ?? '';
    $yeni   = $_POST['yeni_sifre'] ?? '';
    $mevcut = is_string($mevcut) ? $mevcut : '';
    $yeni   = is_string($yeni) ? $yeni : '';

    if (mb_strlen($form['ad_soyad']) < 3 || mb_strlen($form['ad_soyad']) > 100) {
        $hatalar[] = 'Ad soyad 3-100 karakter arasında olmalıdır.';
    }
    if (!telefon_gecerli_mi($form['telefon'])) {
        $hatalar[] = 'Telefon numarası 05XXXXXXXXX biçiminde olmalıdır.';
    }
    if ($yeni !== '') {
        if (!password_verify($mevcut, $kayit['sifre'])) {
            $hatalar[] = 'Mevcut şifreniz hatalı.';
        }
        if (strlen($yeni) < 8 || !preg_match('/[A-Za-z]/', $yeni) || !preg_match('/\d/', $yeni)) {
            $hatalar[] = 'Yeni şifre en az 8 karakter olmalı, harf ve rakam içermelidir.';
        }
    }

    if (!$hatalar) {
        $s = $pdo->prepare('UPDATE kullanicilar SET ad_soyad = ?, telefon = ? WHERE id = ?');
        $s->execute([$form['ad_soyad'], $form['telefon'] ?: null, $kullanici['id']]);
        if ($yeni !== '') {
            $s = $pdo->prepare('UPDATE kullanicilar SET sifre = ? WHERE id = ?');
            $s->execute([password_hash($yeni, PASSWORD_DEFAULT), $kullanici['id']]);
        }
        $_SESSION['ad_soyad'] = $form['ad_soyad'];
        bildirim('Profiliniz güncellendi.');
        yonlendir('profil.php');
    }
}

$sayfaBasligi = 'Profilim';
require __DIR__ . '/includes/ust.php';
?>
<section class="kart form-kart">
    <h1>Profilim</h1>
    <?php foreach ($hatalar as $h): ?>
        <div class="uyari uyari-hata"><?= e($h) ?></div>
    <?php endforeach; ?>
    <form method="post" novalidate>
        <?= csrf_alani() ?>
        <label>E-posta
            <input type="email" value="<?= e($kayit['email']) ?>" disabled>
        </label>
        <label>Ad Soyad
            <input type="text" name="ad_soyad" value="<?= e($form['ad_soyad']) ?>" required maxlength="100">
        </label>
        <label>Telefon
            <input type="tel" name="telefon" value="<?= e($form['telefon']) ?>" maxlength="15">
        </label>
        <h3>Şifre Değiştir</h3>
        <p class="kucuk-yazi">Şifrenizi değiştirmek istemiyorsanız boş bırakın.</p>
        <div class="iki-kolon">
            <label>Mevcut Şifre
                <input type="password" name="mevcut_sifre" autocomplete="current-password">
            </label>
            <label>Yeni Şifre
                <input type="password" name="yeni_sifre" minlength="8" autocomplete="new-password">
            </label>
        </div>
        <button type="submit" class="btn btn-blok">Kaydet</button>
    </form>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
