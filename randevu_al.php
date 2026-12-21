<?php
require_once __DIR__ . '/includes/baslat.php';
$kullanici = yetki_gerekli(['ogrenci']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    yonlendir('index.php');
}
csrf_dogrula();

$musaitlikId = filter_input(INPUT_POST, 'musaitlik_id', FILTER_VALIDATE_INT);
$notlar      = temiz('notlar');

if (!$musaitlikId) {
    bildirim('Geçersiz ders saati.', 'hata');
    yonlendir('index.php');
}
if (mb_strlen($notlar) > 500) {
    bildirim('Not en fazla 500 karakter olabilir.', 'hata');
    yonlendir('index.php');
}

try {
    $pdo->beginTransaction();

    // Saati kilitleyerek oku (aynı anda iki rezervasyonu engeller)
    $sorgu = $pdo->prepare(
        "SELECT id, tarih, baslangic, bitis, durum FROM musaitlikler
         WHERE id = ? AND TIMESTAMP(tarih, baslangic) > NOW() FOR UPDATE"
    );
    $sorgu->execute([$musaitlikId]);
    $saat = $sorgu->fetch();

    if (!$saat || $saat['durum'] !== 'musait') {
        $pdo->rollBack();
        bildirim('Bu ders saati artık müsait değil.', 'hata');
        yonlendir('index.php');
    }

    // Öğrencinin aynı saatlerde başka bir randevusu var mı?
    $cakisma = $pdo->prepare(
        "SELECT COUNT(*) FROM randevular r
         JOIN musaitlikler m ON m.id = r.musaitlik_id
         WHERE r.ogrenci_id = ? AND m.tarih = ?
           AND m.baslangic < ? AND m.bitis > ?"
    );
    $cakisma->execute([$kullanici['id'], $saat['tarih'], $saat['bitis'], $saat['baslangic']]);
    if ($cakisma->fetchColumn() > 0) {
        $pdo->rollBack();
        bildirim('Bu saatlerde zaten başka bir randevunuz var.', 'hata');
        yonlendir('index.php');
    }

    $ekle = $pdo->prepare('INSERT INTO randevular (musaitlik_id, ogrenci_id, notlar) VALUES (?, ?, ?)');
    $ekle->execute([$musaitlikId, $kullanici['id'], $notlar !== '' ? $notlar : null]);

    $guncelle = $pdo->prepare("UPDATE musaitlikler SET durum = 'dolu' WHERE id = ?");
    $guncelle->execute([$musaitlikId]);

    $pdo->commit();
    bildirim('Randevunuz başarıyla oluşturuldu.');
    yonlendir('randevularim.php');
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($ex->getMessage());
    bildirim('Randevu oluşturulamadı, lütfen tekrar deneyin.', 'hata');
    yonlendir('index.php');
}
