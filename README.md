# oeyecioglu — Kişisel Akademik Web Uygulaması

Doç. Dr. Önder Eyecioğlu için geliştirilmiş, tam fonksiyonel akademik portfolyo ve
içerik yönetim sistemi. Saf PHP 8 (OOP + PDO), MySQL/MariaDB, bağımlılıksız CSS/JS.

Başlangıç verileri iki kaynaktan üretilmiştir — `OEyecioglu_CV_10_20_2025.pdf` ve
proje kökündeki YÖK Akademik çıktısı `27901306154_08_07_2026.pdf`:
**41 yayın** (9'u DOI'li, en yenisi 2026 tarihli IEEE Access makalesi), 15 deneyim
kaydı, 13 aktivite (proje, patent, tez danışmanlığı, konferans görevi, editörlük),
24 yetenek ve LaTeX içeren 3 örnek blog yazısı.

---

## 1. Dosya Ağacı

```
oeyecioglu/
├── index.php              → Hakkımda (giriş sayfası)
├── experiences.php        → Deneyimler (zaman tüneli)
├── publications.php       → Yayınlar (IEEE biçimi, yıla göre gruplu)
├── blog.php               → Blog listesi (sayfalanmış)
├── blog-detail.php?id=…   → Blog detayı (MathJax ile LaTeX render)
├── skills.php             → Yetenekler (bar / etiket bulutu)
├── activities.php         → Aktiviteler (tür filtreli)
├── contact.php            → İletişim (CSRF korumalı form + harita)
├── .htaccess              → Güvenlik başlıkları, dizin koruması
│
├── config/
│   └── config.php         → DB bilgileri, oturum sertleştirme, autoloader
│
├── src/                   → Uygulama sınıfları (App\ ad alanı, PSR-4 benzeri)
│   ├── Database.php       → Tek örnekli PDO (prepared statements, emülasyon kapalı)
│   ├── Auth.php           → password_hash, oturum yenileme, kaba kuvvet kilidi
│   ├── Csrf.php           → Oturum başına jeton, hash_equals doğrulama
│   ├── Flash.php          → Tek kullanımlık bildirimler
│   ├── Sanitizer.php      → richHtml (blog) / basicHtml (aktiviteler)
│   ├── ImageProcessor.php → GD ile pozisyona özel kırpma/ölçekleme
│   ├── BibTeXParser.php   → Bağımlılıksız BibTeX ayrıştırıcı
│   ├── IeeeFormatter.php  → Kayıt → IEEE atıf dizesi
│   └── Model/             → BaseModel, About, Activity, Experience, Message,
│                            Post, Publication, Setting, Skill
│
├── includes/
│   ├── helpers.php        → e(), url(), upload(), tr_date(), slugify() …
│   ├── header.php         → Ortak <head> + navigasyon (+ koşullu MathJax)
│   └── footer.php
│
├── admin/                 → Oturum korumalı yönetim paneli
│   ├── login.php          → Giriş     · logout.php → Çıkış (POST + CSRF)
│   ├── index.php          → Gösterge paneli
│   ├── about.php          → Metin bölümleri + görsel yuvaları
│   ├── experiences.php    → Deneyim CRUD
│   ├── publications.php   → Yayın listesi/silme
│   ├── publication-ekle.php     → BibTeX yapıştır → önizle → içe aktar
│   ├── publication-duzenle.php  → Alan düzeltme
│   ├── blog.php           → Yazı listesi
│   ├── blog-ekle.php      → Yeni yazı (TinyMCE + LaTeX önizleme)
│   ├── blog-duzenle.php   → Yazı düzenleme
│   ├── skills.php         → Kategori + yetenek CRUD
│   ├── activities.php     → Aktivite listesi
│   ├── activity-form.php  → Aktivite ekle/düzenle (temel editör)
│   ├── messages.php       → Gelen mesajlar
│   ├── settings.php       → Site ayarları + şifre değiştirme
│   └── includes/          → auth.php, header/footer, tinymce.php, post-helpers.php
│
├── assets/
│   ├── css/style.css      → Ziyaretçi arayüzü (kurumsal lacivert paleti)
│   ├── css/admin.css      → Yönetim paneli
│   ├── js/main.js         → Menü, atıf kopyalama, yetenek barları
│   └── js/admin.js        → Silme onayı, slug önerisi, görsel önizleme
│
├── uploads/               → about/ blog/ activities/  (PHP çalıştırma kapalı)
└── database/
    └── oeyecioglu.sql     → Şema + seed verileri
```

---

## 2. Yerel Kurulum (XAMPP)

> Bu makinede kurulum **tamamlanmıştır**. Aşağıdakiler sıfırdan tekrar kurmak içindir.

```bash
# 1) Veritabanını oluştur
C:\xampp\mysql\bin\mysql.exe -u root -p -e "CREATE DATABASE oeyecioglu DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 2) Şemayı ve seed verilerini yükle
C:\xampp\mysql\bin\mysql.exe -u root -p --default-character-set=utf8mb4 oeyecioglu < database/oeyecioglu.sql
```

### MySQL kimlik bilgileri

| Ayar | Değer |
|---|---|
| Sunucu | `localhost` |
| Veritabanı | `oeyecioglu` |
| Kullanıcı | `root` |
| Şifre | `(yerel parolanız)` |

Bu şifre üç yerde tanımlıdır — biri değişirse hepsi değişmelidir:

1. MySQL'in kendisi (`root@localhost`, `root@127.0.0.1`, `root@::1`)
2. `config/config.php` → `DB_PASS`
3. `C:\xampp\phpMyAdmin\config.inc.php` → `$cfg['Servers'][$i]['password']`

### phpMyAdmin kontrol kullanıcısı (`pma`)

XAMPP varsayılanında `pma@localhost` **şifresizdi**; kapatıldı. Artık şifresi
`(pma parolanız)` ve phpMyAdmin bunu `controlpass` olarak kullanır. `pma` yalnızca
`phpmyadmin` yapılandırma veritabanına erişir (yer imleri, sorgu geçmişi, tasarımcı).

| Hesap | Şifre | Nerede tanımlı |
|---|---|---|
| `root` | `(yerel parolanız)` | MySQL + config.php + config.inc.php `password` |
| `pma`  | `(pma parolanız)` | MySQL + config.inc.php `controlpass` |

Yedekler: `config.php.bak.20260708`, `config.inc.php.bak.20260708` (özgün, şifresiz hâl),
`config.inc.php.bak.20260709` (root şifresi eklendikten sonraki hâl).

**GD eklentisi gereklidir** (görsel kırpma için). `php.ini` içinde şu satır açık olmalı:

```ini
extension=gd
```

> Bu kurulumda `C:\xampp\php\php.ini` dosyasında `;extension=gd` satırının yorumu
> kaldırıldı ve orijinali `php.ini.bak.<tarih>` olarak yedeklendi.
> Apache çalışıyorsa **yeniden başlatın**.

Site: `http://localhost/oeyecioglu/` · Panel: `http://localhost/oeyecioglu/admin/login.php`

### Yönetici girişi

| Kullanıcı adı | Şifre |
|---|---|
| `oeyecioglu` | `(kurulumda belirlenen parola)` |

> **İlk girişten sonra Ayarlar → Şifre Değiştir üzerinden mutlaka değiştirin.**

---

## 3. Canlı Sunucuya Taşıma (cPanel + Cloudflare)

> Cloudflare DNS/SSL/CDN dahil **adım adım tam kılavuz** için: **[DEPLOY.md](DEPLOY.md)**.
> Cloudflare PHP çalıştırmaz; PHP barındırmanızın (cPanel/VPS) **önünde** durur.

1. Kodu sunucuya alın: `git clone https://github.com/oeyeci/myWebPage.git`
   ya da depoyu `.zip` indirip `public_html/` altına çıkarın.
2. **MySQL Veritabanı Sihirbazı** ile veritabanı + kullanıcı oluşturun, `ALL PRIVILEGES` verin.
3. **phpMyAdmin → İçe Aktar** ile `database/oeyecioglu.sql` dosyasını yükleyin.
   Dosyada `CREATE DATABASE` / `USE` satırı yoktur — oluşturduğunuz veritabanına aktarın.
4. Gizli bilgileri ayarlayın (koda/depoya **yazılmaz**):

   ```bash
   cp config/local.php.example config/local.php
   ```
   `config/local.php` içine gerçek değerleri girin — `APP_ENV=production`, DB adı/kullanıcı/parola.
   Bu dosya `.gitignore` ile dışlanmıştır; kimlik bilgileri GitHub'a gitmez.
5. İlk yönetici hesabını oluşturun (depoda seed **yok**):

   ```bash
   php bin/create-admin.php <kullanıcı> <e-posta> "<Ad Soyad>" <parola>
   ```
6. `uploads/` klasörüne yazma izni verin (`755`). Yüklü görseller depoda yoktur —
   panelden yeniden yükleyin ya da yerel `uploads/` klasörünü SFTP ile taşıyın.
7. Cloudflare'de SSL modunu **Full (strict)** yapın; **Always Use HTTPS** ve **HSTS**'i açın.

---

## 4. Öne Çıkan Modüller

### BibTeX → IEEE boru hattı

`admin/publication-ekle.php` sayfasına ham BibTeX yapıştırılır. `src/BibTeXParser.php`
girdi metnini tarayarak her kaydı bileşenlerine ayırır ve `publications` tablosuna yazar.

Desteklenenler: iç içe süslü parantezler (`title = {The {ZXCOM} Software}`), tırnaklı
değerler, `#` ile birleştirilmiş değerler, `@comment`/`@string` blokları, ve LaTeX aksan
makroları — `{\u{g}}` → **ğ**, `{\"o}` → **ö**, `{\c{s}}` → **ş**, `{\.I}` → **İ**.

Yazar adları `Soyad, Ad` biçiminden normalize edilir; ziyaretçi tarafında
`src/IeeeFormatter.php` bunları IEEE baş harflerine çevirir ve altıdan fazla yazar
varsa *et al.* kuralını uygular:

```
Ö. Eyecioğlu, A. M. El-Khayatt, Y. Karabul, M. Çağlar, O. Toker, and O. İçelli,
“BXCOM: a software for computation of radiation sensing,” Radiation Effects and
Defects in Solids, vol. 174, no. 1–2, pp. 1–13, 2019, doi: 10.1080/…
```

Aynı `bibtex_key` ikinci kez içe aktarılmaz. **Önizle** düğmesi veritabanına yazmadan
IEEE çıktısını gösterir.

### Blog: HTML + LaTeX

İçerik TinyMCE 7 (GPL, CDN) ile düzenlenir; **ham HTML serbesttir**. Matematik için
satır içi `$E=mc^2$`, blok için `$$…$$` yazılır. Editörde `$x$` ve `$$x$$` düğmeleri ile
**LaTeX Önizleme** paneli bulunur (kaydetmeden MathJax ile dizer).

Ziyaretçi tarafında MathJax **yalnızca** `blog-detail.php` sayfasında yüklenir.
`skipHtmlTags` ayarı sayesinde `<pre>`/`<code>` blokları içindeki `$` işaretleri formül
sanılmaz. Matris satır ayracı `\\` dahil tüm ters bölüler uçtan uca korunur.

> `database/oeyecioglu.sql` dosyası `SQL_MODE='NO_BACKSLASH_ESCAPES'` ile başlar;
> LaTeX içeriğindeki `\Sigma`, `\frac` gibi diziler MySQL tarafından kaçış sanılmaz.

### Görsel yuvaları

`src/ImageProcessor.php::PRESETS` şablondaki her pozisyonu bir boyuta bağlar:

| Pozisyon | Hedef | Davranış |
|---|---|---|
| `about_hero` | 440×550 | merkezden kırpma (ana sayfa portresi, dikey) |
| `about_right_top` | 420×520 | merkezden kırpma |
| `about_left_block` | 520×360 | merkezden kırpma |
| `blog_featured` | 1200×630 | merkezden kırpma |
| `activity_card` | 800×500 | merkezden kırpma |
| `*_inline` | max genişlik | oran korunur |

Yüklenen görsel GD ile otomatik olarak bu ölçüye getirilir; yönetici tasarımı bozamaz.
Dosya türü uzantıya değil **içeriğe** bakılarak doğrulanır (`getimagesize`), ad rastgele
üretilir ve `uploads/.htaccess` her türlü betik çalıştırmayı kapatır.

---

## 5. Güvenlik Notları

- Tüm sorgular **hazırlanmış ifadelerle** çalışır; `PDO::ATTR_EMULATE_PREPARES = false`.
- Şifreler `password_hash()` (bcrypt); giriş sırasında `password_needs_rehash()` denetlenir.
- Kullanıcı yoksa bile geçerli bir hash üzerinde doğrulama yapılır (zamanlama saldırısı).
- 15 dakikada 5 başarısız denemeden sonra giriş kilitlenir.
- Başarılı girişte `session_regenerate_id(true)` + CSRF jetonu tazelenir.
- Her POST isteği CSRF jetonu doğrular (çıkış dahil); eksikse **419**.
- Çıkış yalnızca POST ile yapılır (`<img src="logout.php">` ile oturum kapatılamaz).
- İletişim formu: bal küpü alanı + oturum başına 60 saniyelik oran sınırı.
- `config/`, `src/`, `includes/`, `database/` dizinlerine HTTP erişimi kapalıdır.

**`Sanitizer` hakkında dürüst bir not:** blog içeriği yalnızca kimliği doğrulanmış
yöneticiden geldiği için `richHtml()` birincil savunma değil, *derinlemesine savunmadır*.
`<script>`, olay yakalayıcı öznitelikler (`onclick=`), `javascript:` URL'leri ve
izin listesi dışındaki `<iframe>`'ler temizlenir; LaTeX'e dokunulmaz. Bu regex tabanlı
bir filtredir — güvenilmeyen kullanıcı içeriği kabul edilecekse HTMLPurifier'a geçin.

---

## 6. Doğrulanan Davranışlar

Bu kurulumda uçtan uca çalıştırılıp gözlemlenmiştir:

- 8 ziyaretçi sayfası ve 14 yönetici sayfası: HTTP 200, PHP hatası/uyarısı yok.
- Giriş akışı: yanlış şifre reddi, CSRF'siz POST → 419, başarılı giriş → 302.
- BibTeX içe aktarma: LaTeX aksanları çözüldü, IEEE çıktısı üretildi, yinelenen kayıt atlandı.
- LaTeX uçtan uca: gönderilen `\\` matris ayracı DB'de ve HTML çıktısında birebir korundu.
- Sanitizer: `<script>`, `onmouseover=`, `javascript:` ve izinsiz `<iframe>` temizlendi;
  YouTube gömmesi, kod blokları ve tüm formüller korundu.
- Görsel yükleme: 1600×900 JPEG → tam 420×520'ye kırpıldı; `.jpg` adlı PHP betiği reddedildi.
- İletişim formu: geçersiz e-posta reddi, bal küpü sessiz yutma, 60 sn oran sınırı.

## 7. Dikkatinize Sunulanlar

**a) Ana sayfadaki profil ikonları.** Hero bölümünün altında ORCID, Google Scholar,
LinkedIn (ve doldurulursa GitHub/ResearchGate) marka ikonlarıyla listelenir.
`includes/social-links.php` bunları **Ayarlar**'dan dinamik okur: bir profil dolu ise
ikon görünür, boş ise gizlenir — yani asla ölü bağlantı çıkmaz. İkonlar inline SVG
(Simple Icons, CC0); harici istek yapılmaz.

- **ORCID, LinkedIn** — CV'deki gerçek URL'ler.
- **Google Scholar** — `scholar.google.com/citations?user=pUSiPdwAAAAJ`. Bu profil web
  aramasıyla bulundu; ad, üniversite ve alan (Fizik + Bilgisayar) birebir eşleşiyor,
  ancak Google Scholar CAPTCHA nedeniyle otomatik doğrulanamadı. **Bir kez göz atıp
  teyit edin**; yanlışsa Admin → Ayarlar → Google Scholar'dan düzeltin.
- **GitHub** — `github.com/oeyeci` (kullanıcı tarafından verildi).

Ana sayfada bu ikonlar, hero bölümündeki **portre fotoğrafının altına** yerleşir.

**Portre fotoğrafı.** Ana sayfadaki fotoğraf, YÖK Akademik çıktısı
(`27901306154_08_07_2026.pdf`) içindeki resmi profil fotoğrafından alındı; PIL/Lanczos
ile büyütülüp hafifçe keskinleştirilerek `about_hero` yuvasına (440×550, dikey) işlendi.
Kaynak görsel 135×167 olduğundan yakından bakıldığında hafif yumuşaklık normaldir. Daha
yüksek çözünürlüklü bir fotoğrafınız varsa **Admin → Ayarlar değil, Admin → Hakkımda →
Portre (dikey, ana sayfa)** yuvasından yükleyerek değiştirebilirsiniz; sistem otomatik
kırpar.

**b) Boş bırakılan diğer ayarlar.** `researchgate` ve `cv_url` boştur; panelden
doldurulunca ilgili yerlerde otomatik görünür.

**b) İş telefonu.** YÖK çıktısında iş telefonu `0374254100-` biçiminde kırpık görünüyor
(dahili numara eksik). Tahmin etmedim; `settings.phone` yalnızca CV'deki cep telefonunu
taşıyor. Doğru numarayı panelden girebilirsiniz.

**c) Kök dizindeki PDF.** `27901306154_08_07_2026.pdf` (YÖK CV çıktısı) proje kökünde
duruyor — silmedim. Ancak web kökü içinde olduğu için yayına alındığında
`https://…/oeyecioglu/27901306154_08_07_2026.pdf` adresinden **herkese açık indirilebilir**
ve içinde cep telefonu numaranız var. İki seçenek:

- Dosyayı web kökünün dışına taşıyın, **veya**
- Kök `.htaccess` içindeki uzantı engeline `pdf` ekleyin:
  ```apache
  <FilesMatch "\.(sql|md|log|ini|json|lock|bak|pdf)$">
      Require all denied
  </FilesMatch>
  ```

CV'yi bilerek yayınlamak isterseniz, temizlenmiş bir kopyayı `uploads/` altına koyup
**Ayarlar → CV (PDF) bağlantısı** alanına adresini girin; ana sayfada "CV (PDF)" düğmesi
otomatik belirir.

**d) `php.ini` değişikliği.** Görsel kırpma için `C:\xampp\php\php.ini` içindeki
`;extension=gd` satırının yorumu kaldırıldı. Orijinal dosya `php.ini.bak.20260708`
olarak yedeklendi. Apache çalışıyorsa yeniden başlatın.
