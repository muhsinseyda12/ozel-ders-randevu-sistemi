<?php
$kullanici = aktif_kullanici();
$aktifSayfa = basename($_SERVER['PHP_SELF']);
function menu_link(string $dosya, string $etiket, string $aktif): string
{
    $sinif = $dosya === $aktif ? ' class="aktif"' : '';
    return '<a href="' . e($dosya) . '"' . $sinif . '>' . e($etiket) . '</a>';
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($sayfaBasligi ?? 'Özel Ders ve Etüt Randevu Sistemi') ?></title>
    <link rel="stylesheet" href="assets/css/stil.css">
</head>
<body>
<header class="ust-bar">
    <div class="kapsayici ust-icerik">
        <a href="index.php" class="logo">📚 Etüt<span>Randevu</span></a>
        <nav class="menu">
            <?= menu_link('index.php', 'Ders Takvimi', $aktifSayfa) ?>
            <?php if ($kullanici): ?>
                <?= menu_link('panel.php', 'Panel', $aktifSayfa) ?>
                <?php if ($kullanici['rol'] === 'egitmen'): ?>
                    <?= menu_link('musaitlik.php', 'Müsaitliklerim', $aktifSayfa) ?>
                    <?= menu_link('randevularim.php', 'Randevular', $aktifSayfa) ?>
                <?php elseif ($kullanici['rol'] === 'ogrenci'): ?>
                    <?= menu_link('randevularim.php', 'Randevularım', $aktifSayfa) ?>
                <?php elseif ($kullanici['rol'] === 'admin'): ?>
                    <?= menu_link('admin_kullanicilar.php', 'Kullanıcılar', $aktifSayfa) ?>
                    <?= menu_link('admin_dersler.php', 'Dersler', $aktifSayfa) ?>
                    <?= menu_link('admin_randevular.php', 'Tüm Randevular', $aktifSayfa) ?>
                <?php endif; ?>
                <?= menu_link('profil.php', 'Profil', $aktifSayfa) ?>
                <span class="kullanici-etiket"><?= e($kullanici['ad_soyad']) ?> · <?= e(rol_adi($kullanici['rol'])) ?></span>
                <a href="cikis.php" class="btn btn-kucuk btn-ikincil">Çıkış</a>
            <?php else: ?>
                <a href="giris.php" class="btn btn-kucuk btn-ikincil">Giriş Yap</a>
                <a href="kayit.php" class="btn btn-kucuk">Kayıt Ol</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="kapsayici">
    <?php foreach (bildirimleri_al() as $b): ?>
        <div class="uyari uyari-<?= e($b['tur']) ?>"><?= e($b['mesaj']) ?></div>
    <?php endforeach; ?>
