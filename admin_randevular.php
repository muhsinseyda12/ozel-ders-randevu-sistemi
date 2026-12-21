<?php
/**
 * Yönetici: tüm randevuları listeleme, filtreleme ve iptal etme
 */
require_once __DIR__ . '/includes/baslat.php';
yetki_gerekli(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if (($_POST['islem'] ?? '') === 'sil' && $id && randevu_iptal_et($pdo, $id)) {
        bildirim('Randevu silindi, ders saati tekrar müsait.');
    } else {
        bildirim('Randevu silinemedi.', 'hata');
    }
    yonlendir('admin_randevular.php');
}

$fEgitmen = filter_input(INPUT_GET, 'egitmen', FILTER_VALIDATE_INT) ?: null;
$fDers    = filter_input(INPUT_GET, 'ders', FILTER_VALIDATE_INT) ?: null;
$fBas     = isset($_GET['bas']) && is_string($_GET['bas']) && tarih_gecerli_mi($_GET['bas']) ? $_GET['bas'] : '';
$fBit     = isset($_GET['bit']) && is_string($_GET['bit']) && tarih_gecerli_mi($_GET['bit']) ? $_GET['bit'] : '';
$ara      = isset($_GET['ara']) && is_string($_GET['ara']) ? trim($_GET['ara']) : '';

$egitmenler = $pdo->query("SELECT id, ad_soyad FROM kullanicilar WHERE rol = 'egitmen' ORDER BY ad_soyad")->fetchAll();
$dersler    = $pdo->query('SELECT id, ad FROM dersler ORDER BY ad')->fetchAll();

$sql = "SELECT r.id, r.notlar, m.tarih, m.baslangic, m.bitis, m.tur, m.ucret,
               d.ad AS ders_adi, e.ad_soyad AS egitmen_adi, o.ad_soyad AS ogrenci_adi
        FROM randevular r
        JOIN musaitlikler m ON m.id = r.musaitlik_id
        JOIN dersler d      ON d.id = m.ders_id
        JOIN kullanicilar e ON e.id = m.egitmen_id
        JOIN kullanicilar o ON o.id = r.ogrenci_id
        WHERE 1 = 1";
$params = [];
if ($fEgitmen) { $sql .= ' AND m.egitmen_id = ?'; $params[] = $fEgitmen; }
if ($fDers)    { $sql .= ' AND m.ders_id = ?';    $params[] = $fDers; }
if ($fBas)     { $sql .= ' AND m.tarih >= ?';     $params[] = $fBas; }
if ($fBit)     { $sql .= ' AND m.tarih <= ?';     $params[] = $fBit; }
if ($ara !== '') { $sql .= ' AND o.ad_soyad LIKE ?'; $params[] = '%' . $ara . '%'; }
$sql .= ' ORDER BY m.tarih DESC, m.baslangic DESC';

$s = $pdo->prepare($sql);
$s->execute($params);
$liste = $s->fetchAll();
$toplam = array_sum(array_map(fn($r) => (float) $r['ucret'], $liste));

$sayfaBasligi = 'Tüm Randevular';
require __DIR__ . '/includes/ust.php';
?>
<h1>Tüm Randevular</h1>

<section class="kart">
    <form method="get" class="filtre">
        <label>Eğitmen
            <select name="egitmen">
                <option value="">Tümü</option>
                <?php foreach ($egitmenler as $eg): ?>
                    <option value="<?= (int) $eg['id'] ?>" <?= $fEgitmen === (int) $eg['id'] ? 'selected' : '' ?>><?= e($eg['ad_soyad']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Ders
            <select name="ders">
                <option value="">Tümü</option>
                <?php foreach ($dersler as $d): ?>
                    <option value="<?= (int) $d['id'] ?>" <?= $fDers === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['ad']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Başlangıç
            <input type="date" name="bas" value="<?= e($fBas) ?>">
        </label>
        <label>Bitiş
            <input type="date" name="bit" value="<?= e($fBit) ?>">
        </label>
        <label>Öğrenci
            <input type="search" name="ara" value="<?= e($ara) ?>" placeholder="Öğrenci adı">
        </label>
        <div class="filtre-butonlar">
            <button type="submit" class="btn">Filtrele</button>
            <a href="admin_randevular.php" class="btn btn-ikincil">Temizle</a>
        </div>
    </form>
</section>

<section class="kart">
    <div class="kart-baslik">
        <h2><?= count($liste) ?> randevu</h2>
        <span class="toplam">Toplam: <?= e(para($toplam)) ?></span>
    </div>
    <?php if (!$liste): ?>
        <p class="bos">Randevu bulunamadı.</p>
    <?php else: ?>
        <div class="tablo-sarici">
            <table>
                <thead><tr><th>Tarih</th><th>Saat</th><th>Ders</th><th>Tür</th><th>Eğitmen</th><th>Öğrenci</th><th>Ücret</th><th>Not</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($liste as $r): ?>
                    <tr>
                        <td><?= e(tarih_tr($r['tarih'])) ?></td>
                        <td><?= e(saat_kisa($r['baslangic'])) ?> – <?= e(saat_kisa($r['bitis'])) ?></td>
                        <td><?= e($r['ders_adi']) ?></td>
                        <td><?= e(tur_adi($r['tur'])) ?></td>
                        <td><?= e($r['egitmen_adi']) ?></td>
                        <td><?= e($r['ogrenci_adi']) ?></td>
                        <td><?= e(para((float) $r['ucret'])) ?></td>
                        <td class="not-hucre"><?= e($r['notlar'] ?? '—') ?></td>
                        <td class="islemler">
                            <form method="post" onsubmit="return confirm('Randevu silinsin mi?');">
                                <?= csrf_alani() ?>
                                <input type="hidden" name="islem" value="sil">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <button type="submit" class="btn btn-kucuk btn-tehlike">Sil</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
