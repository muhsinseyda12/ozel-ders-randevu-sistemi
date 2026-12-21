<?php
/**
 * Yönetici: ders (branş) yönetimi (CRUD)
 */
require_once __DIR__ . '/includes/baslat.php';
yetki_gerekli(['admin']);

$hatalar = [];
$form = ['id' => 0, 'ad' => '', 'aciklama' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $islem = $_POST['islem'] ?? '';

    if ($islem === 'sil') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $c = $pdo->prepare('SELECT COUNT(*) FROM musaitlikler WHERE ders_id = ?');
        $c->execute([$id]);
        if ($c->fetchColumn() > 0) {
            bildirim('Bu derse ait müsaitlik kayıtları olduğu için silinemez.', 'hata');
        } else {
            $s = $pdo->prepare('DELETE FROM dersler WHERE id = ?');
            $s->execute([$id]);
            bildirim('Ders silindi.');
        }
        yonlendir('admin_dersler.php');
    }

    if ($islem === 'kaydet') {
        $form = [
            'id'       => filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0,
            'ad'       => temiz('ad'),
            'aciklama' => temiz('aciklama'),
        ];
        if (mb_strlen($form['ad']) < 2 || mb_strlen($form['ad']) > 100) {
            $hatalar[] = 'Ders adı 2-100 karakter arasında olmalıdır.';
        }
        if (mb_strlen($form['aciklama']) > 255) {
            $hatalar[] = 'Açıklama en fazla 255 karakter olabilir.';
        }
        if (!$hatalar) {
            $c = $pdo->prepare('SELECT COUNT(*) FROM dersler WHERE ad = ? AND id <> ?');
            $c->execute([$form['ad'], $form['id']]);
            if ($c->fetchColumn() > 0) {
                $hatalar[] = 'Bu isimde bir ders zaten var.';
            }
        }
        if (!$hatalar) {
            $aciklama = $form['aciklama'] !== '' ? $form['aciklama'] : null;
            if ($form['id']) {
                $s = $pdo->prepare('UPDATE dersler SET ad = ?, aciklama = ? WHERE id = ?');
                $s->execute([$form['ad'], $aciklama, $form['id']]);
                bildirim('Ders güncellendi.');
            } else {
                $s = $pdo->prepare('INSERT INTO dersler (ad, aciklama) VALUES (?, ?)');
                $s->execute([$form['ad'], $aciklama]);
                bildirim('Ders eklendi.');
            }
            yonlendir('admin_dersler.php');
        }
    }
}

$duzenleId = filter_input(INPUT_GET, 'duzenle', FILTER_VALIDATE_INT);
if ($duzenleId && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $s = $pdo->prepare('SELECT * FROM dersler WHERE id = ?');
    $s->execute([$duzenleId]);
    $form = $s->fetch() ?: $form;
    $form['aciklama'] = $form['aciklama'] ?? '';
}

$liste = $pdo->query(
    "SELECT d.*, COUNT(m.id) AS saat_sayisi, SUM(m.durum = 'dolu') AS dolu_sayisi
     FROM dersler d LEFT JOIN musaitlikler m ON m.ders_id = d.id
     GROUP BY d.id ORDER BY d.ad"
)->fetchAll();

$sayfaBasligi = 'Ders Yönetimi';
require __DIR__ . '/includes/ust.php';
?>
<h1>Ders Yönetimi</h1>

<section class="kart">
    <h2><?= $form['id'] ? 'Dersi Düzenle' : 'Yeni Ders Ekle' ?></h2>
    <?php foreach ($hatalar as $h): ?>
        <div class="uyari uyari-hata"><?= e($h) ?></div>
    <?php endforeach; ?>
    <form method="post" class="izgara-form" novalidate>
        <?= csrf_alani() ?>
        <input type="hidden" name="islem" value="kaydet">
        <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
        <label>Ders Adı
            <input type="text" name="ad" value="<?= e($form['ad']) ?>" required maxlength="100">
        </label>
        <label class="genis">Açıklama
            <input type="text" name="aciklama" value="<?= e($form['aciklama']) ?>" maxlength="255">
        </label>
        <div class="form-butonlar">
            <button type="submit" class="btn"><?= $form['id'] ? 'Güncelle' : 'Ekle' ?></button>
            <?php if ($form['id']): ?>
                <a href="admin_dersler.php" class="btn btn-ikincil">Vazgeç</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="kart">
    <h2>Dersler</h2>
    <div class="tablo-sarici">
        <table>
            <thead><tr><th>Ders</th><th>Açıklama</th><th>Ders Saati</th><th>Dolu</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($liste as $d): ?>
                <tr>
                    <td><strong><?= e($d['ad']) ?></strong></td>
                    <td><?= e($d['aciklama'] ?? '—') ?></td>
                    <td><?= (int) $d['saat_sayisi'] ?></td>
                    <td><?= (int) $d['dolu_sayisi'] ?></td>
                    <td class="islemler">
                        <a href="admin_dersler.php?duzenle=<?= (int) $d['id'] ?>" class="btn btn-kucuk btn-ikincil">Düzenle</a>
                        <form method="post" onsubmit="return confirm('Ders silinsin mi?');">
                            <?= csrf_alani() ?>
                            <input type="hidden" name="islem" value="sil">
                            <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                            <button type="submit" class="btn btn-kucuk btn-tehlike">Sil</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
