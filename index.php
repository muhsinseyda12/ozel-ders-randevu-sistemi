<?php
require_once __DIR__ . '/includes/baslat.php';

// Filtre değerleri (GET)
$fDers    = filter_input(INPUT_GET, 'ders', FILTER_VALIDATE_INT) ?: null;
$fEgitmen = filter_input(INPUT_GET, 'egitmen', FILTER_VALIDATE_INT) ?: null;
$fTur     = in_array($_GET['tur'] ?? '', ['ozel_ders', 'etut'], true) ? $_GET['tur'] : '';
$fTarih   = (isset($_GET['tarih']) && is_string($_GET['tarih']) && tarih_gecerli_mi($_GET['tarih'])) ? $_GET['tarih'] : '';

$dersler   = $pdo->query('SELECT id, ad FROM dersler ORDER BY ad')->fetchAll();
$egitmenler = $pdo->query("SELECT id, ad_soyad FROM kullanicilar WHERE rol = 'egitmen' ORDER BY ad_soyad")->fetchAll();

// Yalnızca gelecekteki müsait saatler listelenir
$sql = "SELECT m.*, d.ad AS ders_adi, k.ad_soyad AS egitmen_adi
        FROM musaitlikler m
        JOIN dersler d      ON d.id = m.ders_id
        JOIN kullanicilar k ON k.id = m.egitmen_id
        WHERE m.durum = 'musait'
          AND TIMESTAMP(m.tarih, m.baslangic) > NOW()";
$params = [];

if ($fDers) {
    $sql .= ' AND m.ders_id = ?';
    $params[] = $fDers;
}
if ($fEgitmen) {
    $sql .= ' AND m.egitmen_id = ?';
    $params[] = $fEgitmen;
}
if ($fTur) {
    $sql .= ' AND m.tur = ?';
    $params[] = $fTur;
}
if ($fTarih) {
    $sql .= ' AND m.tarih = ?';
    $params[] = $fTarih;
}
$sql .= ' ORDER BY m.tarih, m.baslangic';

$sorgu = $pdo->prepare($sql);
$sorgu->execute($params);
$saatler = $sorgu->fetchAll();

// Tarihe göre grupla (takvim görünümü)
$gunler = [];
foreach ($saatler as $s) {
    $gunler[$s['tarih']][] = $s;
}

$sayfaBasligi = 'Ders Takvimi';
require __DIR__ . '/includes/ust.php';
?>
<section class="hero">
    <h1>Özel Ders ve Etüt Randevu Sistemi</h1>
    <p>Eğitmenlerin müsaitlik takvimini inceleyin, size uygun ders saatini tek tıkla rezerve edin.</p>
</section>

<section class="kart">
    <form method="get" class="filtre">
        <label>Ders
            <select name="ders">
                <option value="">Tümü</option>
                <?php foreach ($dersler as $d): ?>
                    <option value="<?= (int) $d['id'] ?>" <?= $fDers === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['ad']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Eğitmen
            <select name="egitmen">
                <option value="">Tümü</option>
                <?php foreach ($egitmenler as $eg): ?>
                    <option value="<?= (int) $eg['id'] ?>" <?= $fEgitmen === (int) $eg['id'] ? 'selected' : '' ?>><?= e($eg['ad_soyad']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Tür
            <select name="tur">
                <option value="">Tümü</option>
                <option value="ozel_ders" <?= $fTur === 'ozel_ders' ? 'selected' : '' ?>>Özel Ders</option>
                <option value="etut" <?= $fTur === 'etut' ? 'selected' : '' ?>>Etüt</option>
            </select>
        </label>
        <label>Tarih
            <input type="date" name="tarih" value="<?= e($fTarih) ?>" min="<?= date('Y-m-d') ?>">
        </label>
        <div class="filtre-butonlar">
            <button type="submit" class="btn">Filtrele</button>
            <a href="index.php" class="btn btn-ikincil">Temizle</a>
        </div>
    </form>
</section>

<?php if (!$gunler): ?>
    <div class="kart bos">Seçtiğiniz kriterlere uygun müsait ders saati bulunamadı.</div>
<?php endif; ?>

<?php foreach ($gunler as $tarih => $liste): ?>
    <section class="gun">
        <h2 class="gun-baslik"><?= e(tarih_tr($tarih)) ?></h2>
        <div class="saat-izgara">
            <?php foreach ($liste as $s): ?>
                <article class="saat-kart">
                    <div class="saat-ust">
                        <span class="saat"><?= e(saat_kisa($s['baslangic'])) ?> – <?= e(saat_kisa($s['bitis'])) ?></span>
                        <span class="rozet rozet-<?= e($s['tur']) ?>"><?= e(tur_adi($s['tur'])) ?></span>
                    </div>
                    <h3><?= e($s['ders_adi']) ?></h3>
                    <p class="egitmen">👤 <?= e($s['egitmen_adi']) ?></p>
                    <p class="ucret"><?= e(para((float) $s['ucret'])) ?></p>

                    <?php if (rol() === 'ogrenci'): ?>
                        <form method="post" action="randevu_al.php" class="rezerve-form">
                            <?= csrf_alani() ?>
                            <input type="hidden" name="musaitlik_id" value="<?= (int) $s['id'] ?>">
                            <input type="text" name="notlar" maxlength="500" placeholder="Eğitmene not (isteğe bağlı)">
                            <button type="submit" class="btn btn-blok">Rezerve Et</button>
                        </form>
                    <?php elseif (!giris_yapmis_mi()): ?>
                        <a href="giris.php" class="btn btn-ikincil btn-blok">Rezerve etmek için giriş yapın</a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endforeach; ?>

<?php require __DIR__ . '/includes/alt.php'; ?>
