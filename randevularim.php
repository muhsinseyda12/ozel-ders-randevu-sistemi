<?php
/**
 * Öğrenci: kendi randevularını görüntüler, notunu günceller, iptal eder.
 * Eğitmen: kendi ders saatlerine alınan randevuları görüntüler ve iptal eder.
 */
require_once __DIR__ . '/includes/baslat.php';
$kullanici = yetki_gerekli(['ogrenci', 'egitmen']);
$ogrenciMi = $kullanici['rol'] === 'ogrenci';

/** Kullanıcının erişebildiği randevuyu getir */
function randevu_getir(PDO $pdo, int $id, array $kullanici): ?array
{
    $alan = $kullanici['rol'] === 'ogrenci' ? 'r.ogrenci_id' : 'm.egitmen_id';
    $s = $pdo->prepare(
        "SELECT r.*, m.tarih, m.baslangic FROM randevular r
         JOIN musaitlikler m ON m.id = r.musaitlik_id
         WHERE r.id = ? AND $alan = ?"
    );
    $s->execute([$id, $kullanici['id']]);
    return $s->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $islem = $_POST['islem'] ?? '';
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $randevu = $id ? randevu_getir($pdo, $id, $kullanici) : null;

    if (!$randevu) {
        bildirim('Randevu bulunamadı.', 'hata');
        yonlendir('randevularim.php');
    }
    $gecmis = strtotime($randevu['tarih'] . ' ' . $randevu['baslangic']) <= time();

    if ($islem === 'iptal') {
        if ($gecmis) {
            bildirim('Geçmiş randevular iptal edilemez.', 'hata');
        } elseif (randevu_iptal_et($pdo, $id)) {
            bildirim('Randevu iptal edildi, ders saati tekrar müsait duruma getirildi.');
        } else {
            bildirim('Randevu iptal edilemedi.', 'hata');
        }
        yonlendir('randevularim.php');
    }

    if ($islem === 'not_guncelle' && $ogrenciMi) {
        $notlar = temiz('notlar');
        if (mb_strlen($notlar) > 500) {
            bildirim('Not en fazla 500 karakter olabilir.', 'hata');
        } else {
            $s = $pdo->prepare('UPDATE randevular SET notlar = ? WHERE id = ? AND ogrenci_id = ?');
            $s->execute([$notlar !== '' ? $notlar : null, $id, $kullanici['id']]);
            bildirim('Randevu notu güncellendi.');
        }
        yonlendir('randevularim.php');
    }
}

/* ---------- LİSTELEME / FİLTRELEME ---------- */
$fZaman = in_array($_GET['zaman'] ?? '', ['gelecek', 'gecmis'], true) ? $_GET['zaman'] : 'gelecek';
$fDers  = filter_input(INPUT_GET, 'ders', FILTER_VALIDATE_INT) ?: null;
$dersler = $pdo->query('SELECT id, ad FROM dersler ORDER BY ad')->fetchAll();

$sql = "SELECT r.id, r.notlar, r.olusturma_tarihi, m.tarih, m.baslangic, m.bitis, m.tur, m.ucret,
               d.ad AS ders_adi, e.ad_soyad AS egitmen_adi, e.telefon AS egitmen_tel,
               o.ad_soyad AS ogrenci_adi, o.email AS ogrenci_email, o.telefon AS ogrenci_tel
        FROM randevular r
        JOIN musaitlikler m ON m.id = r.musaitlik_id
        JOIN dersler d      ON d.id = m.ders_id
        JOIN kullanicilar e ON e.id = m.egitmen_id
        JOIN kullanicilar o ON o.id = r.ogrenci_id
        WHERE " . ($ogrenciMi ? 'r.ogrenci_id = ?' : 'm.egitmen_id = ?');
$params = [$kullanici['id']];
if ($fDers) {
    $sql .= ' AND m.ders_id = ?';
    $params[] = $fDers;
}
$sql .= $fZaman === 'gelecek'
    ? ' AND TIMESTAMP(m.tarih, m.baslangic) > NOW() ORDER BY m.tarih, m.baslangic'
    : ' AND TIMESTAMP(m.tarih, m.baslangic) <= NOW() ORDER BY m.tarih DESC, m.baslangic DESC';
$s = $pdo->prepare($sql);
$s->execute($params);
$liste = $s->fetchAll();

$sayfaBasligi = $ogrenciMi ? 'Randevularım' : 'Randevular';
require __DIR__ . '/includes/ust.php';
?>
<h1><?= e($sayfaBasligi) ?></h1>

<section class="kart">
    <div class="kart-baslik">
        <form method="get" class="satir-filtre">
            <select name="zaman">
                <option value="gelecek">Yaklaşan</option>
                <option value="gecmis" <?= $fZaman === 'gecmis' ? 'selected' : '' ?>>Geçmiş</option>
            </select>
            <select name="ders">
                <option value="">Tüm dersler</option>
                <?php foreach ($dersler as $d): ?>
                    <option value="<?= (int) $d['id'] ?>" <?= $fDers === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['ad']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-kucuk">Filtrele</button>
        </form>
        <?php if ($ogrenciMi): ?>
            <a href="index.php" class="btn btn-kucuk">+ Yeni Randevu</a>
        <?php endif; ?>
    </div>

    <?php if (!$liste): ?>
        <p class="bos">Bu kriterlere uygun randevu bulunamadı.</p>
    <?php endif; ?>

    <div class="randevu-listesi">
        <?php foreach ($liste as $r): ?>
            <article class="randevu">
                <div class="randevu-bilgi">
                    <h3><?= e($r['ders_adi']) ?> <span class="rozet rozet-<?= e($r['tur']) ?>"><?= e(tur_adi($r['tur'])) ?></span></h3>
                    <p>📅 <?= e(tarih_tr($r['tarih'])) ?> · 🕒 <?= e(saat_kisa($r['baslangic'])) ?> – <?= e(saat_kisa($r['bitis'])) ?> · <?= e(para((float) $r['ucret'])) ?></p>
                    <?php if ($ogrenciMi): ?>
                        <p>👤 Eğitmen: <?= e($r['egitmen_adi']) ?><?= $r['egitmen_tel'] ? ' · ' . e($r['egitmen_tel']) : '' ?></p>
                    <?php else: ?>
                        <p>🎓 Öğrenci: <?= e($r['ogrenci_adi']) ?> · <?= e($r['ogrenci_email']) ?><?= $r['ogrenci_tel'] ? ' · ' . e($r['ogrenci_tel']) : '' ?></p>
                        <p class="not">📝 <?= $r['notlar'] ? e($r['notlar']) : '<em>Not yok</em>' ?></p>
                    <?php endif; ?>
                </div>

                <?php if ($fZaman === 'gelecek'): ?>
                    <div class="randevu-islem">
                        <?php if ($ogrenciMi): ?>
                            <form method="post" class="not-form">
                                <?= csrf_alani() ?>
                                <input type="hidden" name="islem" value="not_guncelle">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <textarea name="notlar" maxlength="500" rows="2" placeholder="Eğitmene not"><?= e($r['notlar'] ?? '') ?></textarea>
                                <button type="submit" class="btn btn-kucuk btn-ikincil">Notu Güncelle</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" onsubmit="return confirm('Randevu iptal edilsin mi?');">
                            <?= csrf_alani() ?>
                            <input type="hidden" name="islem" value="iptal">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button type="submit" class="btn btn-kucuk btn-tehlike">İptal Et</button>
                        </form>
                    </div>
                <?php elseif ($ogrenciMi && $r['notlar']): ?>
                    <p class="not">📝 <?= e($r['notlar']) ?></p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
