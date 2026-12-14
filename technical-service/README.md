# Teknik Servis Sistemi

🇹🇷 [Türkçe](#teknik-servis-sistemi) | 🇬🇧 [English](#english)

İnternet Programcılığı II (MBP281) dönem projesi.

Araç servisi için bir web uygulaması. Müşteri aracı bıraktığında servis personeli kayıt açar. Teknisyen kaydı
adım adım ilerletir (arıza tespiti, onarım, test...) ve parça ile işçilik ekler. Müşteri takip koduyla
aracının durumunu görür, maliyeti kendisi onaylayabilir. Servise gelecek araçlar için randevu takvimi vardır.

PHP, HTML, CSS ve JavaScript ile yapıldı. Veritabanı yok, veriler JSON dosyalarında tutuluyor.
Dışarıdan kütüphane kullanılmadı, grafikler ve ikonlar CSS/SVG ile çizildi (internet olmadan da çalışır).

## Özellikler

- **Panel** (`index.php`): özet kartlar, açık kayıtların durum dağılımı (halka grafik), son 6 ayın cirosu (çubuk grafik), teknisyen iş yükü, en çok kullanılan parçalar, bugünkü randevular, son hareketler
- **Servis kayıtları için CRUD:** ekleme (`kayit_ekle.php`), listeleme + arama (`kayitlar.php`), düzenleme (`kayit_duzenle.php`), silme (`kayit_sil.php`, sadece yönetici)
- **Adım adım süreç:** Kayıt Açıldı → Arıza Tespiti → Onay Bekleniyor → Onarımda → Test → Teslime Hazır → Teslim Edildi. Kurallar `includes/is_akisi.php` dosyasında. Her adımda not zorunlu, tarih ve yapan kişi geçmişe yazılır.
- **Parça ve işçilik maliyeti:** parça ekleme/çıkarma (stok düşer / geri artar), işçilik = saat x ücret, KDV dahil toplam
- **Müşteri onayı:** müşteri takip sayfasından (`takip.php`) maliyeti kendisi onaylayabilir veya reddedebilir. Takip kodu ve telefonun son 4 hanesi tekrar kontrol edilir.
- **Randevu takvimi** (`randevular.php`): haftalık görünüm, günün saatleri, aynı saate en fazla 2 araç, geçmiş tarih ve pazar günü engeli. Araç gelince "Geldi" butonu randevu bilgileriyle dolu bir servis kaydı açar.
- **Arama ve filtreleme:** seri no, telefon, müşteri adı, takip kodu, durum, tarih aralığı, teknisyen; sıralama ve sayfalama
- **Yazdırılabilir servis fişi** (`yazdir.php`)
- **Parça kataloğu** (`parcalar.php`) ve **kullanıcı yönetimi** (`kullanicilar.php`)
- **Hash'li şifre ile giriş:** `password_hash()` / `password_verify()`, PHP session, çıkış
- **Roller:** yönetici, teknisyen, servis personeli. Sayfalar ve tüm form işlemleri sunucu tarafında kontrol edilir.
- **TR / EN dil seçimi** ve **koyu / açık tema**

## Nasıl çalıştırılır (XAMPP)

1. `technical-service` klasörünü `C:\xampp\htdocs\` içine kopyalayın
2. XAMPP Control Panel'den **Apache**'yi başlatın
3. **http://localhost/technical-service/** adresini açın

Apache başka portta çalışıyorsa (örneğin 8080): http://localhost:8080/technical-service/

XAMPP olmadan (PHP 8 gerekir):
```
cd technical-service
php -S localhost:8000 router.php
```
ardından http://localhost:8000

## Deneme hesapları

| Rol | Ad Soyad | Kullanıcı adı | Şifre |
|---|---|---|---|
| Yönetici | Servis Müdürü | admin | admin123 |
| Yönetici | Selin Aksoy | selin | 1234 |
| Teknisyen | Ahmet Usta | teknisyen | 1234 |
| Teknisyen | Mehmet Usta | teknisyen2 | 1234 |
| Teknisyen | Hasan Kurt | hasan | 1234 |
| Teknisyen | Burak Yıldırım | burak | 1234 |
| Teknisyen | Oğuz Tan | oguz | 1234 |
| Teknisyen | Serkan Avcı | serkan | 1234 |
| Teknisyen | Kemal Şen | kemal | 1234 (pasif hesap, giriş engellenir) |
| Servis Personeli | Elif Demir | personel | 1234 |
| Servis Personeli | Zeynep Aydın | zeynep | 1234 |
| Servis Personeli | Merve Koç | merve | 1234 |
| Servis Personeli | Can Erdem | can | 1234 |

Müşteri takip örnekleri:
- `TS-A7K3P9` / `4567`: onay bekleyen kayıt (müşteri onayını buradan deneyebilirsiniz)
- `TS-M4Q8R2` / `6543`: teslime hazır kayıt

## Veriler nerede

Tüm veriler `data/` klasöründe:

- `data/kayitlar.json`: servis kayıtları (parça, işçilik ve geçmişle birlikte)
- `data/kullanicilar.json`: kullanıcılar (şifreler sadece hash olarak)
- `data/parcalar.json`: parça kataloğu ve stok
- `data/randevular.json`: randevular
- `data/ayarlar.json`: saat ücreti ve KDV oranı

Depodaki dosyalarda sentetik örnek veriler var. `data/` klasörü silinirse bir sonraki açılışta örnek
verilerle yeniden oluşturulur. Panel grafikleri boş kalmasın diye son 5 aya ait teslim edilmiş kayıtlar da eklendi.

`data/.htaccess` tarayıcıdan doğrudan erişimi engeller (403). Okuma/yazma sadece PHP ile yapılır (`includes/veri.php`).
Dosyalar kaydedilirken kilitlenir (`flock`). Bir JSON dosyası bozuksa uygulama hata gösterir ve üzerine boş liste **yazmaz**.

## localStorage

Tarayıcıda saklanır ve sayfa tekrar açıldığında uygulanır:

- **Tema** (koyu / açık)
- **Liste sıralaması**
- **"Sadece yıldızlılar"** seçeneği ve yıldızlanan kayıtlar
- **Kayıtlı filtreler** ve son arama
- Müşteri sayfasında **son takip kodu**

localStorage'a şifre, hash veya giriş bilgisi kaydedilmez. Dil seçimi PHP tarafında cookie ile tutulur.

## Doğrulama ve mesajlar

- Zorunlu alan ve değer kontrolleri PHP'de yapılır (HTML kontrolleri sadece ek önlemdir).
- Her işlemden sonra sayfanın üstünde başarı veya hata mesajı gösterilir.
- Boş liste: "Henüz servis kaydı yok", arama sonucu yok: "Uygun kayıt bulunamadı".
- Kayıt bulunamazsa hiçbir şey değiştirilmez ve hata mesajı gösterilir.

## Bilinen eksikler

- Kayıt olma sayfası yok; kullanıcıları yönetici ekler.
- Teslim edilmiş veya iptal edilmiş kayıtlar düzenlenemez (yönetici silebilir).
- EN modunda arayüz İngilizce olur; kullanıcıların girdiği veriler (isim, şikayet, notlar) olduğu gibi kalır.
- Örnek verilerdeki tarihler, verinin ilk oluşturulduğu güne göredir.

---

# English

Internet Programming II (MBP281) term project.

A web app for a car service. Staff open a record when a customer drops off a car, technicians move it step by step,
add parts and labor, and the customer can follow the car and approve the cost with a tracking code. There is also
an appointment calendar. Built with PHP, HTML, CSS and JavaScript; data is stored in JSON files (no database).
The code is written in Turkish; the interface can be switched to English with the **TR | EN** button.

**Main features:** dashboard with charts, full CRUD for service records, step-by-step workflow with rules
(`includes/is_akisi.php`), parts & labor cost with stock control, customer approval on the tracking page,
appointment calendar (max 2 cars per time slot), search / filter / sort / pagination, printable receipt,
hashed passwords (`password_hash` / `password_verify`), roles (admin, technician, service staff), dark mode.

**Run:** copy the folder into `C:\xampp\htdocs\`, start Apache and open http://localhost/technical-service/
(or `php -S localhost:8000 router.php`).

**Login:** `admin` / `admin123`. Other accounts use the password `1234` (see the table above).
Customer tracking example: `TS-A7K3P9` / `4567`.

**Data:** `data/*.json`, protected with `.htaccess`; files are locked while saving and a broken JSON file is never overwritten.

**localStorage:** theme, sort order, starred records, saved filters, last search, last tracking code.
