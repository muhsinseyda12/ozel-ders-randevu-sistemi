# Özel Ders ve Etüt Randevu Sistemi

**Kategori:** Eğitim ve Okul Yönetimi

Eğitmenlerin müsaitlik takvimi oluşturduğu, öğrencilerin bu takvim üzerinden ders saati rezerve ettiği PHP + MySQL tabanlı bir web uygulamasıdır.
site : https://muhsinseyda12.github.io/ozel-ders-randevu-sistemi/

## Özellikler

| Rol | Yapabildikleri |
|-----|----------------|
| **Yönetici (Admin)** | Kullanıcı ekleme/düzenleme/silme, ders (branş) yönetimi, tüm randevuları filtreleme ve silme, genel istatistikler |
| **Eğitmen** | Müsaitlik takvimine ders saati ekleme, düzenleme, silme; kendisine alınan randevuları görme ve iptal etme |
| **Öğrenci** | Takvimde ders, eğitmen, tür ve tarihe göre filtreleme; ders saati rezerve etme; randevu notunu güncelleme ve randevu iptali |

Ek olarak her kullanıcı kendi profil bilgilerini ve şifresini güncelleyebilir.

## Proje Gereksinimlerinin Karşılanması

### 1. Veritabanı Tasarımı (PDO)
Birbiriyle ilişkili 4 tablo bulunur:

```
kullanicilar (1) ──< musaitlikler (N) >── (1) dersler
      │                    │
      │ (1)                │ (1)
      └────< randevular >──┘
```

- `kullanicilar` – admin, eğitmen ve öğrenci hesapları
- `dersler` – branşlar (Matematik, Fizik ...)
- `musaitlikler` – eğitmenin açtığı ders saatleri (`egitmen_id`, `ders_id` yabancı anahtarları)
- `randevular` – öğrencinin rezerve ettiği saatler (`musaitlik_id`, `ogrenci_id` yabancı anahtarları)

Veritabanı bağlantısı `config/veritabani.php` dosyasında **PDO** ile kurulur (`ERRMODE_EXCEPTION`, `EMULATE_PREPARES = false`).

### 2. Oturum ve Yetkilendirme
- `$_SESSION` tabanlı giriş/çıkış (`giris.php`, `cikis.php`)
- Şifreler `password_hash()` ile saklanır, `password_verify()` ile doğrulanır
- Girişte `session_regenerate_id()` ile oturum sabitleme saldırısı önlenir
- 3 rol: **admin**, **egitmen**, **ogrenci** — her sayfa `yetki_gerekli([...])` ile korunur

### 3. Tam CRUD İşlemleri
| İşlem | Nerede |
|-------|--------|
| Create | Kayıt, müsaitlik ekleme, randevu alma, admin kullanıcı/ders ekleme |
| Read / Filtre | Ders takvimi (ders, eğitmen, tür, tarih filtresi), randevu listeleri, admin arama ve filtreleri |
| Update | Müsaitlik düzenleme, randevu notu güncelleme, kullanıcı/ders düzenleme, profil |
| Delete | Müsaitlik silme, randevu iptali, kullanıcı/ders silme |

### 4. Güvenlik ve Veri Doğrulama
- **SQL Injection:** Tüm sorgular `prepare()` + `execute()` ile parametreli çalışır
- **XSS:** Tüm çıktılar `e()` fonksiyonu (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`) ile kaçışlanır
- **CSRF:** Tüm POST formlarında oturuma bağlı token doğrulanır
- **Form doğrulama:** e-posta, telefon, şifre gücü, tarih/saat biçimi, geçmiş tarih, saat çakışması, ücret aralığı vb. sunucu tarafında kontrol edilir
- Aynı ders saatinin iki kez rezerve edilmesi veritabanı işlemi (`transaction` + `FOR UPDATE`) ve `UNIQUE` anahtar ile engellenir
- `config/` ve `includes/` klasörlerine doğrudan erişim `.htaccess` ile kapatılmıştır

## Kurulum

### Gereksinimler
- PHP 8.0 veya üzeri (PDO MySQL eklentisi)
- MySQL 5.7+ / MariaDB 10.3+
- XAMPP, WAMP veya benzeri bir yerel sunucu

### Adımlar
1. Depoyu klonlayın veya indirin ve klasörü `htdocs` içine kopyalayın:
   ```
   C:\xampp\htdocs\ozel-ders-randevu
   ```
2. XAMPP Kontrol Paneli'nden **Apache** ve **MySQL**'i başlatın.
3. `http://localhost/phpmyadmin` adresine gidin, **İçe Aktar** sekmesinden `database.sql` dosyasını yükleyin.
   (Dosya `ozel_ders_db` veritabanını kendisi oluşturur.)
4. Gerekirse `config/veritabani.php` içindeki kullanıcı adı / şifre bilgilerini düzenleyin.
5. Tarayıcıda `http://localhost/ozel-ders-randevu` adresini açın.

### Deneme Hesapları

| Rol | E-posta | Şifre |
|-----|---------|-------|
| Admin | admin@site.com | Admin123! |
| Eğitmen | ayse@site.com | Egitmen123! |
| Eğitmen | mehmet@site.com | Egitmen123! |
| Öğrenci | zeynep@site.com | Ogrenci123! |
| Öğrenci | can@site.com | Ogrenci123! |

## Dosya Yapısı

```
├── assets/css/stil.css        Arayüz stilleri
├── config/veritabani.php      PDO bağlantısı
├── includes/
│   ├── baslat.php             Oturum + bağlantı başlatma
│   ├── fonksiyonlar.php       Güvenlik ve yardımcı fonksiyonlar
│   ├── ust.php / alt.php      Sayfa şablonu
├── index.php                  Ders takvimi (müsait saatler + filtre)
├── giris.php / kayit.php / cikis.php
├── panel.php                  Role göre özet panel
├── profil.php                 Profil ve şifre güncelleme
├── musaitlik.php              Eğitmen: müsaitlik CRUD
├── randevu_al.php             Öğrenci: rezervasyon işlemi
├── randevularim.php           Öğrenci/Eğitmen: randevu listesi, not güncelleme, iptal
├── admin_kullanicilar.php     Admin: kullanıcı CRUD
├── admin_dersler.php          Admin: ders CRUD
├── admin_randevular.php       Admin: tüm randevular
├── database.sql               Veritabanı yapısı + örnek veriler
└── screenshots/               Ekran görüntüleri
```

## Ekran Görüntüleri

### Ders Takvimi
![Ders Takvimi](screenshots/takvim.png)

### Giriş
![Giriş](screenshots/giris.png)

### Öğrenci – Panel
![Öğrenci Paneli](screenshots/ogrenci-panel.png)

### Öğrenci – Randevularım
![Randevularım](screenshots/randevularim.png)

### Eğitmen – Müsaitlik Takvimi
![Müsaitlik](screenshots/musaitlik.png)

### Admin – Kullanıcı Yönetimi
![Kullanıcılar](screenshots/admin-kullanicilar.png)

### Admin – Tüm Randevular
![Tüm Randevular](screenshots/admin-randevular.png)

---
**Hazırlayan:** Muhsin Teymüroğlu – 257040007
