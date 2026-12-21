<?php
/**
 * Eğitmen müsaitlik takvimi yönetimi (CRUD)
 */
require_once __DIR__ . '/includes/baslat.php';
$kullanici = yetki_gerekli(['egitmen']);
$egitmenId = $kullanici['id'];

$dersler = $pdo->query('SELECT id, ad FROM dersler ORDER BY ad')->fetchAll();
$dersIdleri = array_map('intval', array_column($dersler, 'id'));

/** Eğitmene ait tek bir saati getir */
function saat_getir(PDO $pdo, int $id, int $egitmenId): ?array
{
    $s = $pdo->prepare('SELECT * FROM musaitlikler WHERE id = ? AND egitmen_id = ?');
    $s->execute([$id, $egitmenId]);
    return $s->fetch() ?: null;
}

$hatalar = [];
$form = ['id' => 0, 'ders_id' => '', 'tarih' => '', 'baslangic' => '', 'bitis' => '', 'tur' => 'ozel_ders', 'ucret' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $islem = $_POST['islem'] ?? '';

    /* ---------- SİLME ---------- */
    if ($islem === 'sil') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $saat = $id ? saat_getir($pdo, $id, $egitmenId) : null;
        if (!$saat) {
            bildirim('Kayıt bulunamadı.', 'hata');
        } elseif ($saat['durum'] === 'dolu') {
            bildirim('Rezerve edilmiş bir saat silinemez. Önce randevuyu iptal edin.', 'hata');
        } else {
            $sil = $pdo->prepare('DELETE FROM musaitlikler WHERE id = ? AND egitmen_id = ?');
            $sil->execute([$id, $egitmenId]);
            bildirim('Müsaitlik silindi.');
        }
        yonlendir('musaitlik.php');
    }

    /* ---------- EKLEME / GÜNCELLEME ---------- */
    if ($islem === 'kaydet') {
        $form = [
            'id'        => filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0,
            'ders_id'   => filter_input(INPUT_POST, 'ders_id', FILTER_VALIDATE_INT) ?: 0,
            'tarih'     => temiz('tarih'),
            'baslangic' => temiz('baslangic'),
            'bitis'     => temiz('bitis'),
            'tur'       => temiz('tur'),
            'ucret'     => str_replace(',', '.', temiz('ucret')),
        ];

        if (!in_array($form['ders_id'], $dersIdleri, true)) {
            $hatalar[] = 'Geçerli bir ders seçin.';
        }
        if (!tarih_gecerli_mi($form['tarih'])) {
            $hatalar[] = 'Geçerli bir tarih girin.';
        }
        if (!saat_gecerli_mi($form['baslangic']) || !saat_gecerli_mi($form['bitis'])) {
            $hatalar[] = 'Saatleri SS:DD biçiminde girin.';
        } elseif ($form['bitis'] <= $form['baslangic']) {
            $hatalar[] = 'Bitiş saati başlangıç saatinden sonra olmalıdır.';
        } else {
            $dakika = (strtotime($form['bitis']) - strtotime($form['baslangic'])) / 60;
            if ($dakika < 30 || $dakika > 240) {
                $hatalar[] = 'Ders süresi 30 dakika ile 4 saat arasında olmalıdır.';
            }
        }
        if (!$hatalar && strtotime($form['tarih'] . ' ' . $form['baslangic']) <= time()) {
            $hatalar[] = 'Geçmiş bir tarih/saat için müsaitlik eklenemez.';
        }
        if (!in_array($form['tur'], ['ozel_ders', 'etut'], true)) {
            $hatalar[] = 'Geçersiz ders türü.';
        }
        if (!is_numeric($form['ucret']) || (float) $form['ucret'] < 0 || (float) $form['ucret'] > 100000) {
            $hatalar[] = 'Ücret 0 ile 100.000 arasında bir sayı olmalıdır.';
        }

        if ($form['id']) {
            $mevcut = saat_getir($pdo, $form['id'], $egitmenId);
            if (!$mevcut) {
                $hatalar[] = 'Düzenlenecek kayıt bulunamadı.';
            } elseif ($mevcut['durum'] === 'dolu') {
                $hatalar[] = 'Rezerve edilmiş bir saat düzenlenemez.';
            }
        }

        // Aynı eğitmenin çakışan saati var mı?
        if (!$hatalar) {
            $c = $pdo->prepare(
                'SELECT COUNT(*) FROM musaitlikler
                 WHERE egitmen_id = ? AND tarih = ? AND baslangic < ? AND bitis > ? AND id <> ?'
            );
            $c->execute([$egitmenId, $form['tarih'], $form['bitis'], $form['baslangic'], $form['id']]);
            if ($c->fetchColumn() > 0) {
                $hatalar[] = 'Bu saat aralığı mevcut bir müsaitliğinizle çakışıyor.';
            }
        }

        if (!$hatalar) {
            if ($form['id']) {
                $s = $pdo->prepare(
                    'UPDATE musaitlikler SET ders_id = ?, tarih = ?, baslangic = ?, bitis = ?, tur = ?, ucret = ?
                     WHERE id = ? AND egitmen_id = ?'
                );
                $s->execute([$form['ders_id'], $form['tarih'], $form['baslangic'], $form['bitis'],
                    $form['tur'], $form['ucret'], $form['id'], $egitmenId]);
                bildirim('Müsaitlik güncellendi.');
            } else {
                $s = $pdo->prepare(
                    'INSERT INTO musaitlikler (egitmen_id, ders_id, tarih, baslangic, bitis, tur, ucret)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $s->execute([$egitmenId, $form['ders_id'], $form['tarih'], $form['baslangic'],
                    $form['bitis'], $form['tur'], $form['ucret']]);
                bildirim('Yeni müsaitlik eklendi.');
            }
            yonlendir('musaitlik.php');
        }
    }
}

/* ---------- DÜZENLEME FORMU İÇİN KAYDI YÜKLE ---------- */
$duzenleId = filter_input(INPUT_GET, 'duzenle', FILTER_VALIDATE_INT);
if ($duzenleId && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $kayit = saat_getir($pdo, $duzenleId, $egitmenId);
    if ($kayit && $kayit['durum'] === 'musait') {
        $form = $kayit;
        $form['baslangic'] = saat_kisa($kayit['baslangic']);
        $form['bitis']     = saat_kisa($kayit['bitis']);
    } else {
        bildirim('Bu kayıt düzenlenemez.', 'hata');
        yonlendir('musaitlik.php');
    }
}

/* ---------- LİSTELEME / FİLTRELEME ---------- */
$fDurum = in_array($_GET['durum'] ?? '', ['musait', 'dolu'], true) ? $_GET['durum'] : '';
$fZaman = ($_GET['zaman'] ?? 'gelecek') === 'tumu' ? 'tumu' : 'gelecek';

$sql = "SELECT m.*, d.ad AS ders_adi, o.ad_soyad AS ogrenci_adi
        FROM musaitlikler m
        JOIN dersler d ON d.id = m.ders_id
        LEFT JOIN randevular r   ON r.musaitlik_id = m.id
        LEFT JOIN kullanicilar o ON o.id = r.ogrenci_id
        WHERE m.egitmen_id = ?";
$params = [$egitmenId];
if ($fDurum) {
    $sql .= ' AND m.durum = ?';
    $params[] = $fDurum;
}
if ($fZaman === 'gelecek') {
    $sql .= ' AND TIMESTAMP(m.tarih, m.bitis) >= NOW()';
}
$sql .= ' ORDER BY m.tarih, m.baslangic';
$s = $pdo->prepare($sql);
$s->execute($params);
$liste = $s->fetchAll();

$sayfaBasligi = 'Müsaitliklerim';
require __DIR__ . '/includes/ust.php';
?>
<h1>Müsaitlik Takvimim</h1>

<section class="kart">
    <h2><?= $form['id'] ? 'Müsaitliği Düzenle' : 'Yeni Müsaitlik Ekle' ?></h2>
    <?php foreach ($hatalar as $h): ?>
        <div class="uyari uyari-hata"><?= e($h) ?></div>
    <?php endforeach; ?>
    <form method="post" class="izgara-form" novalidate>
        <?= csrf_alani() ?>
        <input type="hidden" name="islem" value="kaydet">
        <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
        <label>Ders
            <select name="ders_id" required>
                <option value="">Seçiniz</option>
                <?php foreach ($dersler as $d): ?>
                    <option value="<?= (int) $d['id'] ?>" <?= (int) $form['ders_id'] === (int) $d['id'] ? 'selected' : '' ?>><?= e($d['ad']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Tarih
            <input type="date" name="tarih" value="<?= e($form['tarih']) ?>" min="<?= date('Y-m-d') ?>" required>
        </label>
        <label>Başlangıç
            <input type="time" name="baslangic" value="<?= e($form['baslangic']) ?>" required>
        </label>
        <label>Bitiş
            <input type="time" name="bitis" value="<?= e($form['bitis']) ?>" required>
        </label>
        <label>Tür
            <select name="tur">
                <option value="ozel_ders" <?= $form['tur'] === 'ozel_ders' ? 'selected' : '' ?>>Özel Ders</option>
                <option value="etut" <?= $form['tur'] === 'etut' ? 'selected' : '' ?>>Etüt</option>
            </select>
        </label>
        <label>Ücret (₺)
            <input type="number" name="ucret" value="<?= e($form['ucret']) ?>" min="0" max="100000" step="0.01" required>
        </label>
        <div class="form-butonlar">
            <button type="submit" class="btn"><?= $form['id'] ? 'Güncelle' : 'Ekle' ?></button>
            <?php if ($form['id']): ?>
                <a href="musaitlik.php" class="btn btn-ikincil">Vazgeç</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="kart">
    <div class="kart-baslik">
        <h2>Ders Saatlerim</h2>
        <form method="get" class="satir-filtre">
            <select name="durum">
                <option value="">Tüm durumlar</option>
                <option value="musait" <?= $fDurum === 'musait' ? 'selected' : '' ?>>Müsait</option>
                <option value="dolu" <?= $fDurum === 'dolu' ? 'selected' : '' ?>>Dolu</option>
            </select>
            <select name="zaman">
                <option value="gelecek">Yaklaşanlar</option>
                <option value="tumu" <?= $fZaman === 'tumu' ? 'selected' : '' ?>>Geçmiş dahil</option>
            </select>
            <button type="submit" class="btn btn-kucuk">Filtrele</button>
        </form>
    </div>

    <?php if (!$liste): ?>
        <p class="bos">Kayıt bulunamadı.</p>
    <?php else: ?>
        <div class="tablo-sarici">
            <table>
                <thead>
                <tr><th>Tarih</th><th>Saat</th><th>Ders</th><th>Tür</th><th>Ücret</th><th>Durum</th><th>Öğrenci</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($liste as $m): ?>
                    <tr>
                        <td><?= e(tarih_tr($m['tarih'])) ?></td>
                        <td><?= e(saat_kisa($m['baslangic'])) ?> – <?= e(saat_kisa($m['bitis'])) ?></td>
                        <td><?= e($m['ders_adi']) ?></td>
                        <td><?= e(tur_adi($m['tur'])) ?></td>
                        <td><?= e(para((float) $m['ucret'])) ?></td>
                        <td><span class="rozet rozet-<?= e($m['durum']) ?>"><?= $m['durum'] === 'musait' ? 'Müsait' : 'Dolu' ?></span></td>
                        <td><?= e($m['ogrenci_adi'] ?? '—') ?></td>
                        <td class="islemler">
                            <?php if ($m['durum'] === 'musait'): ?>
                                <a href="musaitlik.php?duzenle=<?= (int) $m['id'] ?>" class="btn btn-kucuk btn-ikincil">Düzenle</a>
                                <form method="post" onsubmit="return confirm('Bu müsaitlik silinsin mi?');">
                                    <?= csrf_alani() ?>
                                    <input type="hidden" name="islem" value="sil">
                                    <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                    <button type="submit" class="btn btn-kucuk btn-tehlike">Sil</button>
                                </form>
                            <?php else: ?>
                                <a href="randevularim.php" class="btn btn-kucuk btn-ikincil">Randevuya git</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
