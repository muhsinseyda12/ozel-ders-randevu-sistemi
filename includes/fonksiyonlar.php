<?php
/**
 * Yardımcı fonksiyonlar: XSS koruması, CSRF, yetki kontrolü, bildirimler
 */

/** XSS'e karşı çıktı kaçışı */
function e($deger): string
{
    return htmlspecialchars((string) $deger, ENT_QUOTES, 'UTF-8');
}

/** Sayfa yönlendirme */
function yonlendir(string $adres): void
{
    header('Location: ' . $adres);
    exit;
}

/** Tek seferlik bildirim mesajı ekle */
function bildirim(string $mesaj, string $tur = 'basari'): void
{
    $_SESSION['bildirimler'][] = ['mesaj' => $mesaj, 'tur' => $tur];
}

/** Bildirimleri al ve temizle */
function bildirimleri_al(): array
{
    $liste = $_SESSION['bildirimler'] ?? [];
    unset($_SESSION['bildirimler']);
    return $liste;
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_alani(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_dogrula(): void
{
    $gelen = $_POST['csrf_token'] ?? '';
    if (!is_string($gelen) || !hash_equals(csrf_token(), $gelen)) {
        http_response_code(400);
        exit('Geçersiz form isteği. Lütfen sayfayı yenileyip tekrar deneyin.');
    }
}

/* ---------------- Oturum / Yetki ---------------- */

function giris_yapmis_mi(): bool
{
    return isset($_SESSION['kullanici_id']);
}

function aktif_kullanici(): ?array
{
    if (!giris_yapmis_mi()) {
        return null;
    }
    return [
        'id'       => (int) $_SESSION['kullanici_id'],
        'ad_soyad' => $_SESSION['ad_soyad'],
        'rol'      => $_SESSION['rol'],
    ];
}

function rol(): ?string
{
    return $_SESSION['rol'] ?? null;
}

/** Giriş zorunlu; isteğe bağlı olarak belirli rollere izin ver */
function yetki_gerekli(array $roller = []): array
{
    if (!giris_yapmis_mi()) {
        bildirim('Bu sayfayı görüntülemek için giriş yapmalısınız.', 'hata');
        yonlendir('giris.php');
    }
    if ($roller && !in_array(rol(), $roller, true)) {
        http_response_code(403);
        bildirim('Bu sayfaya erişim yetkiniz yok.', 'hata');
        yonlendir('panel.php');
    }
    return aktif_kullanici();
}

function oturum_ac(array $kullanici): void
{
    session_regenerate_id(true);
    $_SESSION['kullanici_id'] = (int) $kullanici['id'];
    $_SESSION['ad_soyad']     = $kullanici['ad_soyad'];
    $_SESSION['rol']          = $kullanici['rol'];
}

/* ---------------- Doğrulama yardımcıları ---------------- */

function temiz(string $alan): string
{
    $deger = $_POST[$alan] ?? '';
    return is_string($deger) ? trim($deger) : '';
}

function tarih_gecerli_mi(string $tarih): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $tarih);
    return $d && $d->format('Y-m-d') === $tarih;
}

function saat_gecerli_mi(string $saat): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $saat);
}

function telefon_gecerli_mi(string $tel): bool
{
    return $tel === '' || (bool) preg_match('/^0?5\d{9}$/', preg_replace('/\s+/', '', $tel));
}

/* ---------------- Biçimlendirme ---------------- */

function rol_adi(string $rol): string
{
    return ['admin' => 'Yönetici', 'egitmen' => 'Eğitmen', 'ogrenci' => 'Öğrenci'][$rol] ?? $rol;
}

function tur_adi(string $tur): string
{
    return ['ozel_ders' => 'Özel Ders', 'etut' => 'Etüt'][$tur] ?? $tur;
}

function tarih_tr(string $tarih): string
{
    $gunler = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
    $t = strtotime($tarih);
    return date('d.m.Y', $t) . ' ' . $gunler[(int) date('w', $t)];
}

function saat_kisa(string $saat): string
{
    return substr($saat, 0, 5);
}

function para(float $tutar): string
{
    return number_format($tutar, 2, ',', '.') . ' ₺';
}

/* ---------------- Ortak iş kuralları ---------------- */

/**
 * Randevuyu siler ve ilgili ders saatini tekrar müsait yapar.
 * Başarılıysa true döner.
 */
function randevu_iptal_et(PDO $pdo, int $randevuId): bool
{
    try {
        $pdo->beginTransaction();
        $s = $pdo->prepare('SELECT musaitlik_id FROM randevular WHERE id = ? FOR UPDATE');
        $s->execute([$randevuId]);
        $musaitlikId = $s->fetchColumn();
        if (!$musaitlikId) {
            $pdo->rollBack();
            return false;
        }
        $pdo->prepare('DELETE FROM randevular WHERE id = ?')->execute([$randevuId]);
        $pdo->prepare("UPDATE musaitlikler SET durum = 'musait' WHERE id = ?")->execute([$musaitlikId]);
        $pdo->commit();
        return true;
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log($ex->getMessage());
        return false;
    }
}
