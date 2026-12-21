<?php
require_once __DIR__ . '/includes/baslat.php';
$kullanici = yetki_gerekli();
$id = $kullanici['id'];

$kartlar = [];
$yaklasan = [];

if ($kullanici['rol'] === 'admin') {
    $sayac = $pdo->query(
        "SELECT
            (SELECT COUNT(*) FROM kullanicilar WHERE rol = 'ogrenci') AS ogrenci,
            (SELECT COUNT(*) FROM kullanicilar WHERE rol = 'egitmen') AS egitmen,
            (SELECT COUNT(*) FROM dersler) AS ders,
            (SELECT COUNT(*) FROM randevular) AS randevu"
    )->fetch();
    $kartlar = [
        'Öğrenci'        => $sayac['ogrenci'],
        'Eğitmen'        => $sayac['egitmen'],
        'Ders'           => $sayac['ders'],
        'Toplam Randevu' => $sayac['randevu'],
    ];
    $yaklasan = $pdo->query(
        "SELECT m.tarih, m.baslangic, m.bitis, d.ad AS ders_adi,
                e.ad_soyad AS egitmen_adi, o.ad_soyad AS ogrenci_adi
         FROM randevular r
         JOIN musaitlikler m ON m.id = r.musaitlik_id
         JOIN dersler d      ON d.id = m.ders_id
         JOIN kullanicilar e ON e.id = m.egitmen_id
         JOIN kullanicilar o ON o.id = r.ogrenci_id
         WHERE TIMESTAMP(m.tarih, m.baslangic) >= NOW()
         ORDER BY m.tarih, m.baslangic LIMIT 5"
    )->fetchAll();
} elseif ($kullanici['rol'] === 'egitmen') {
    $s = $pdo->prepare(
        "SELECT
            SUM(durum = 'musait' AND TIMESTAMP(tarih, baslangic) > NOW()) AS musait,
            SUM(durum = 'dolu') AS dolu,
            COUNT(*) AS toplam
         FROM musaitlikler WHERE egitmen_id = ?"
    );
    $s->execute([$id]);
    $sayac = $s->fetch();
    $kartlar = [
        'Açık Saat'      => (int) $sayac['musait'],
        'Dolu Saat'      => (int) $sayac['dolu'],
        'Toplam Kayıt'   => (int) $sayac['toplam'],
    ];
    $s = $pdo->prepare(
        "SELECT m.tarih, m.baslangic, m.bitis, d.ad AS ders_adi, o.ad_soyad AS ogrenci_adi
         FROM randevular r
         JOIN musaitlikler m ON m.id = r.musaitlik_id
         JOIN dersler d      ON d.id = m.ders_id
         JOIN kullanicilar o ON o.id = r.ogrenci_id
         WHERE m.egitmen_id = ? AND TIMESTAMP(m.tarih, m.baslangic) >= NOW()
         ORDER BY m.tarih, m.baslangic LIMIT 5"
    );
    $s->execute([$id]);
    $yaklasan = $s->fetchAll();
} else {
    $s = $pdo->prepare(
        "SELECT
            SUM(TIMESTAMP(m.tarih, m.baslangic) >= NOW()) AS gelecek,
            SUM(TIMESTAMP(m.tarih, m.baslangic) <  NOW()) AS gecmis,
            COALESCE(SUM(m.ucret), 0) AS harcama
         FROM randevular r JOIN musaitlikler m ON m.id = r.musaitlik_id
         WHERE r.ogrenci_id = ?"
    );
    $s->execute([$id]);
    $sayac = $s->fetch();
    $kartlar = [
        'Yaklaşan Ders'  => (int) $sayac['gelecek'],
        'Tamamlanan Ders' => (int) $sayac['gecmis'],
        'Toplam Ücret'   => para((float) $sayac['harcama']),
    ];
    $s = $pdo->prepare(
        "SELECT m.tarih, m.baslangic, m.bitis, d.ad AS ders_adi, e.ad_soyad AS egitmen_adi
         FROM randevular r
         JOIN musaitlikler m ON m.id = r.musaitlik_id
         JOIN dersler d      ON d.id = m.ders_id
         JOIN kullanicilar e ON e.id = m.egitmen_id
         WHERE r.ogrenci_id = ? AND TIMESTAMP(m.tarih, m.baslangic) >= NOW()
         ORDER BY m.tarih, m.baslangic LIMIT 5"
    );
    $s->execute([$id]);
    $yaklasan = $s->fetchAll();
}

$sayfaBasligi = 'Panel';
require __DIR__ . '/includes/ust.php';
?>
<h1>Merhaba, <?= e($kullanici['ad_soyad']) ?></h1>
<p class="alt-baslik"><?= e(rol_adi($kullanici['rol'])) ?> paneline hoş geldiniz.</p>

<div class="istatistikler">
    <?php foreach ($kartlar as $etiket => $deger): ?>
        <div class="istatistik">
            <span class="deger"><?= e($deger) ?></span>
            <span class="etiket"><?= e($etiket) ?></span>
        </div>
    <?php endforeach; ?>
</div>

<section class="kart">
    <div class="kart-baslik">
        <h2>Yaklaşan Randevular</h2>
        <?php if ($kullanici['rol'] === 'ogrenci'): ?>
            <a href="index.php" class="btn btn-kucuk">+ Yeni Randevu Al</a>
        <?php elseif ($kullanici['rol'] === 'egitmen'): ?>
            <a href="musaitlik.php" class="btn btn-kucuk">+ Müsaitlik Ekle</a>
        <?php endif; ?>
    </div>
    <?php if (!$yaklasan): ?>
        <p class="bos">Yaklaşan randevu bulunmuyor.</p>
    <?php else: ?>
        <div class="tablo-sarici">
            <table>
                <thead>
                <tr>
                    <th>Tarih</th><th>Saat</th><th>Ders</th>
                    <?php if ($kullanici['rol'] !== 'egitmen'): ?><th>Eğitmen</th><?php endif; ?>
                    <?php if ($kullanici['rol'] !== 'ogrenci'): ?><th>Öğrenci</th><?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($yaklasan as $r): ?>
                    <tr>
                        <td><?= e(tarih_tr($r['tarih'])) ?></td>
                        <td><?= e(saat_kisa($r['baslangic'])) ?> – <?= e(saat_kisa($r['bitis'])) ?></td>
                        <td><?= e($r['ders_adi']) ?></td>
                        <?php if ($kullanici['rol'] !== 'egitmen'): ?><td><?= e($r['egitmen_adi']) ?></td><?php endif; ?>
                        <?php if ($kullanici['rol'] !== 'ogrenci'): ?><td><?= e($r['ogrenci_adi']) ?></td><?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
