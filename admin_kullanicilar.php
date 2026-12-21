<?php
/**
 * Yönetici: kullanıcı yönetimi (CRUD)
 */
require_once __DIR__ . '/includes/baslat.php';
$yonetici = yetki_gerekli(['admin']);

$roller = ['admin', 'egitmen', 'ogrenci'];
$hatalar = [];
$form = ['id' => 0, 'ad_soyad' => '', 'email' => '', 'telefon' => '', 'rol' => 'ogrenci'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $islem = $_POST['islem'] ?? '';

    /* ---------- SİLME ---------- */
    if ($islem === 'sil') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id === $yonetici['id']) {
            bildirim('Kendi hesabınızı silemezsiniz.', 'hata');
        } elseif ($id) {
            $s = $pdo->prepare('DELETE FROM kullanicilar WHERE id = ?');
            $s->execute([$id]);
            bildirim($s->rowCount() ? 'Kullanıcı silindi.' : 'Kullanıcı bulunamadı.', $s->rowCount() ? 'basari' : 'hata');
        }
        yonlendir('admin_kullanicilar.php');
    }

    /* ---------- EKLEME / GÜNCELLEME ---------- */
    if ($islem === 'kaydet') {
        $form = [
            'id'       => filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0,
            'ad_soyad' => temiz('ad_soyad'),
            'email'    => temiz('email'),
            'telefon'  => temiz('telefon'),
            'rol'      => temiz('rol'),
        ];
        $sifre = $_POST['sifre'] ?? '';
        $sifre = is_string($sifre) ? $sifre : '';

        if (mb_strlen($form['ad_soyad']) < 3 || mb_strlen($form['ad_soyad']) > 100) {
            $hatalar[] = 'Ad soyad 3-100 karakter arasında olmalıdır.';
        }
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
            $hatalar[] = 'Geçerli bir e-posta adresi girin.';
        }
        if (!telefon_gecerli_mi($form['telefon'])) {
            $hatalar[] = 'Telefon numarası 05XXXXXXXXX biçiminde olmalıdır.';
        }
        if (!in_array($form['rol'], $roller, true)) {
            $hatalar[] = 'Geçersiz rol.';
        }
        if ($form['id'] === $yonetici['id'] && $form['rol'] !== 'admin') {
            $hatalar[] = 'Kendi yönetici rolünüzü değiştiremezsiniz.';
        }
        // Yeni kullanıcıda şifre zorunlu, düzenlemede isteğe bağlı
        if (($form['id'] === 0 || $sifre !== '') &&
            (strlen($sifre) < 8 || !preg_match('/[A-Za-z]/', $sifre) || !preg_match('/\d/', $sifre))) {
            $hatalar[] = 'Şifre en az 8 karakter olmalı, harf ve rakam içermelidir.';
        }

        if (!$hatalar) {
            $c = $pdo->prepare('SELECT COUNT(*) FROM kullanicilar WHERE email = ? AND id <> ?');
            $c->execute([$form['email'], $form['id']]);
            if ($c->fetchColumn() > 0) {
                $hatalar[] = 'Bu e-posta adresi başka bir kullanıcıya ait.';
            }
        }

        if (!$hatalar) {
            $tel = $form['telefon'] ?: null;
            if ($form['id']) {
                if ($sifre !== '') {
                    $s = $pdo->prepare('UPDATE kullanicilar SET ad_soyad = ?, email = ?, telefon = ?, rol = ?, sifre = ? WHERE id = ?');
                    $s->execute([$form['ad_soyad'], $form['email'], $tel, $form['rol'], password_hash($sifre, PASSWORD_DEFAULT), $form['id']]);
                } else {
                    $s = $pdo->prepare('UPDATE kullanicilar SET ad_soyad = ?, email = ?, telefon = ?, rol = ? WHERE id = ?');
                    $s->execute([$form['ad_soyad'], $form['email'], $tel, $form['rol'], $form['id']]);
                }
                bildirim('Kullanıcı güncellendi.');
            } else {
                $s = $pdo->prepare('INSERT INTO kullanicilar (ad_soyad, email, sifre, telefon, rol) VALUES (?, ?, ?, ?, ?)');
                $s->execute([$form['ad_soyad'], $form['email'], password_hash($sifre, PASSWORD_DEFAULT), $tel, $form['rol']]);
                bildirim('Kullanıcı eklendi.');
            }
            yonlendir('admin_kullanicilar.php');
        }
    }
}

$duzenleId = filter_input(INPUT_GET, 'duzenle', FILTER_VALIDATE_INT);
if ($duzenleId && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $s = $pdo->prepare('SELECT id, ad_soyad, email, telefon, rol FROM kullanicilar WHERE id = ?');
    $s->execute([$duzenleId]);
    $kayit = $s->fetch();
    if (!$kayit) {
        bildirim('Kullanıcı bulunamadı.', 'hata');
        yonlendir('admin_kullanicilar.php');
    }
    $form = $kayit;
    $form['telefon'] = $form['telefon'] ?? '';
}

/* ---------- LİSTELEME / FİLTRELEME ---------- */
$ara  = isset($_GET['ara']) && is_string($_GET['ara']) ? trim($_GET['ara']) : '';
$fRol = in_array($_GET['rol'] ?? '', $roller, true) ? $_GET['rol'] : '';

$sql = 'SELECT id, ad_soyad, email, telefon, rol, olusturma_tarihi FROM kullanicilar WHERE 1 = 1';
$params = [];
if ($ara !== '') {
    $sql .= ' AND (ad_soyad LIKE ? OR email LIKE ?)';
    $params[] = '%' . $ara . '%';
    $params[] = '%' . $ara . '%';
}
if ($fRol) {
    $sql .= ' AND rol = ?';
    $params[] = $fRol;
}
$sql .= ' ORDER BY olusturma_tarihi DESC, id DESC';
$s = $pdo->prepare($sql);
$s->execute($params);
$liste = $s->fetchAll();

$sayfaBasligi = 'Kullanıcı Yönetimi';
require __DIR__ . '/includes/ust.php';
?>
<h1>Kullanıcı Yönetimi</h1>

<section class="kart">
    <h2><?= $form['id'] ? 'Kullanıcıyı Düzenle' : 'Yeni Kullanıcı Ekle' ?></h2>
    <?php foreach ($hatalar as $h): ?>
        <div class="uyari uyari-hata"><?= e($h) ?></div>
    <?php endforeach; ?>
    <form method="post" class="izgara-form" novalidate>
        <?= csrf_alani() ?>
        <input type="hidden" name="islem" value="kaydet">
        <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
        <label>Ad Soyad
            <input type="text" name="ad_soyad" value="<?= e($form['ad_soyad']) ?>" required maxlength="100">
        </label>
        <label>E-posta
            <input type="email" name="email" value="<?= e($form['email']) ?>" required maxlength="150">
        </label>
        <label>Telefon
            <input type="tel" name="telefon" value="<?= e($form['telefon']) ?>" maxlength="15">
        </label>
        <label>Rol
            <select name="rol">
                <?php foreach ($roller as $r): ?>
                    <option value="<?= e($r) ?>" <?= $form['rol'] === $r ? 'selected' : '' ?>><?= e(rol_adi($r)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Şifre <?= $form['id'] ? '(değiştirmek için doldurun)' : '' ?>
            <input type="password" name="sifre" <?= $form['id'] ? '' : 'required' ?> minlength="8" autocomplete="new-password">
        </label>
        <div class="form-butonlar">
            <button type="submit" class="btn"><?= $form['id'] ? 'Güncelle' : 'Ekle' ?></button>
            <?php if ($form['id']): ?>
                <a href="admin_kullanicilar.php" class="btn btn-ikincil">Vazgeç</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<section class="kart">
    <div class="kart-baslik">
        <h2>Kullanıcılar (<?= count($liste) ?>)</h2>
        <form method="get" class="satir-filtre">
            <input type="search" name="ara" value="<?= e($ara) ?>" placeholder="Ad veya e-posta ara">
            <select name="rol">
                <option value="">Tüm roller</option>
                <?php foreach ($roller as $r): ?>
                    <option value="<?= e($r) ?>" <?= $fRol === $r ? 'selected' : '' ?>><?= e(rol_adi($r)) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-kucuk">Filtrele</button>
        </form>
    </div>
    <div class="tablo-sarici">
        <table>
            <thead><tr><th>#</th><th>Ad Soyad</th><th>E-posta</th><th>Telefon</th><th>Rol</th><th>Kayıt</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($liste as $k): ?>
                <tr>
                    <td><?= (int) $k['id'] ?></td>
                    <td><?= e($k['ad_soyad']) ?></td>
                    <td><?= e($k['email']) ?></td>
                    <td><?= e($k['telefon'] ?? '—') ?></td>
                    <td><span class="rozet rozet-<?= e($k['rol']) ?>"><?= e(rol_adi($k['rol'])) ?></span></td>
                    <td><?= e(date('d.m.Y', strtotime($k['olusturma_tarihi']))) ?></td>
                    <td class="islemler">
                        <a href="admin_kullanicilar.php?duzenle=<?= (int) $k['id'] ?>" class="btn btn-kucuk btn-ikincil">Düzenle</a>
                        <?php if ((int) $k['id'] !== $yonetici['id']): ?>
                            <form method="post" onsubmit="return confirm('Kullanıcı ve ilişkili tüm kayıtları silinsin mi?');">
                                <?= csrf_alani() ?>
                                <input type="hidden" name="islem" value="sil">
                                <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                                <button type="submit" class="btn btn-kucuk btn-tehlike">Sil</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
