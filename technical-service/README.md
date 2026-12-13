Teknik Servis Sistemi (Technical Service System)

İnternet Programcılığı II (MBP281) dönem projesi.

Bir araç servisi için küçük bir web uygulaması. Müşteri aracı bıraktığında servis personeli kayıt açar, teknisyen kaydı adım adım ilerletir (arıza tespiti, onarım, test...), parça ve işçilik ekler. Müşteri de takip koduyla aracının durumunu ve maliyetini görebilir.

PHP, HTML, CSS ve JavaScript ile yapıldı. Veritabanı yok, veriler JSON dosyalarında tutuluyor.

Özellikler
Servis kayıtları için CRUD: ekleme (new_service.php), listeleme + arama (index.php), düzenleme (edit_service.php), silme (delete_service.php, sadece yönetici)
Parça kataloğu için CRUD (parts.php, sadece yönetici)
Hash'li şifre ile giriş: kullanıcı oluşturulurken password_hash(), girişte password_verify(), giriş yapan kullanıcı için PHP oturumu (session), çıkış
Adım adım süreç: Kayıt Açıldı → Arıza Tespiti → Müşteri Onayı Bekleniyor → Onarımda → Test → Teslime Hazır → Teslim Edildi (kurallar includes/workflow.php dosyasında). Her adımda not yazmak zorunlu; tarih ve yapan kişi geçmişe kaydedilir.
Parça ve işçilik maliyeti: parça ekleme/çıkarma (stok düşer / geri artar), işçilik = saat x saat ücreti, KDV dahil toplam
Arama ve filtreleme: seri no, telefon, müşteri adı, takip kodu, durum, tarih aralığı, teknisyen
Müşteri takip sayfası (track.php): takip kodu + telefonun son 4 hanesi, giriş gerekmez
Yazdırılabilir servis fişi (print.php): müşteri, araç, parça, işçilik, toplam ve imza alanları olan iş emri
Yönetici özeti: açık kayıtlar, bu ay teslim edilen araçlar ve bu ayın geliri
Sıralama ve sayfalama (sayfa başına 10 kayıt), her kayıt için serviste geçen gün sayısı
Koyu / açık tema
Roller: yönetici, teknisyen, servis personeli. Sayfalar ve tüm form işlemleri sunucu tarafında kontrol edilir.
Nasıl çalıştırılır (XAMPP)
technical-service klasörünü C:\xampp\htdocs\ içine kopyalayın
XAMPP Control Panel'den Apache'yi başlatın
http://localhost/technical-service/ adresini açın

Apache başka bir portta çalışıyorsa (örneğin 8080) http://localhost:8080/technical-service/ adresini kullanın.

XAMPP olmadan PHP'nin dahili sunucusuyla da çalıştırılabilir (PHP 8 gerekir):

cd technical-service
php -S localhost:8000 router.php

ardından http://localhost:8000 adresini açın.

Deneme hesapları

Bu hesaplar sadece bu proje için oluşturulmuştur.

Rol	Ad Soyad	Kullanıcı adı	Şifre
Yönetici	Service Manager	admin	admin123
Yönetici	Selin Aksoy	selin	1234
Teknisyen	Ahmet Usta	technician	1234
Teknisyen	Mehmet Usta	technician2	1234
Teknisyen	Hasan Kurt	hasan	1234
Teknisyen	Burak Yıldırım	burak	1234
Teknisyen	Oğuz Tan	oguz	1234
Teknisyen	Serkan Avcı	serkan	1234
Teknisyen	Kemal Şen	kemal	1234 (pasif hesap, giriş engellenir)
Servis Personeli	Elif Demir	staff	1234
Servis Personeli	Zeynep Aydın	zeynep	1234
Servis Personeli	Merve Koç	merve	1234
Servis Personeli	Can Erdem	can	1234

Farklı aşamalarda (kayıt açıldı, arıza tespiti, onay bekleniyor, onarımda, test, teslime hazır, teslim edildi, iptal) ve farklı teknisyenlere atanmış 17 örnek servis kaydı vardır.

Müşteri takip örneği: kod TS-A7K3P9, son 4 hane 4567

Veriler nerede

Tüm veriler data/ klasöründedir:

data/services.json - servis kayıtları (parça, işçilik ve geçmişle birlikte)
data/users.json - kullanıcılar, şifreler sadece hash olarak saklanır
data/parts.json - parça kataloğu ve stok
data/settings.json - saat ücreti ve KDV oranı

Depoda bu dosyalarda sentetik örnek veriler bulunur. data/ klasörü silinirse bir sonraki sayfa açılışında aynı örnek verilerle yeniden oluşturulur.

data/.htaccess dosyası tarayıcıdan doğrudan erişimi engeller (örneğin http://localhost/technical-service/data/users.json adresi 403 verir). Okuma ve yazma sadece PHP tarafından yapılır (includes/db.php). Dosyalar kaydedilirken kilitlenir; bir JSON dosyası bozuksa uygulama hata gösterir ve üzerine boş liste yazmaz.

localStorage

Tarayıcıda saklanır ve sayfa tekrar açıldığında uygulanır:

Tema (koyu / açık) - üst menüdeki buton
Liste sıralaması - liste tekrar açıldığında aynı şekilde sıralanır
Liste sayfasındaki "Sadece yıldızlılar" seçeneği ve yıldızlanan kayıtlar
Liste sayfasındaki kayıtlı filtreler ve son arama
Müşteri sayfasındaki son takip kodu

localStorage'a şifre, hash veya giriş bilgisi kaydedilmez.

Doğrulama ve mesajlar
Zorunlu alan ve değer kontrolleri PHP'de yapılır (HTML kontrolleri sadece ek önlemdir). Örnekler: boş ad, yanlış telefon formatı, negatif km, 0 veya daha düşük fiyat, stoktan fazla adet.
Her işlemden sonra sayfanın üstünde başarı veya hata mesajı gösterilir.
Boş liste: "No service records yet", arama sonucu yok: "No matching records found".
Kayıt bulunamazsa hiçbir şey değiştirilmez ve hata mesajı gösterilir.
Bilinen eksikler
Kayıt olma (sign up) sayfası yoktur; kullanıcıları yönetici, Kullanıcılar sayfasından ekler.
Teslim edilmiş veya iptal edilmiş kayıtlar artık düzenlenemez (sadece yönetici silebilir).
Örnek verilerdeki tarihler, verinin ilk oluşturulduğu zamana göredir.




# English

# Technical Service System

Internet Programming II (MBP281) term project.

A small web app for a car service. Staff open a record when a customer drops off a car, technicians
move it step by step (diagnosis, repair, test...), add parts and labor, and the customer can check
the status and cost with a tracking code.

Built with PHP, HTML, CSS and JavaScript. No database, data is kept in JSON files.

## Features

- **CRUD for service records:** add (`new_service.php`), list + search (`index.php`), edit (`edit_service.php`), delete (`delete_service.php`, admin only)
- **CRUD for parts catalog** (`parts.php`, admin only)
- **Login with hashed passwords:** `password_hash()` when the user is created, `password_verify()` at login, PHP session for the logged in user, logout
- **Step by step process:** Received → Diagnosis → Waiting Approval → In Repair → Testing → Ready for Pickup → Delivered (rules are in `includes/workflow.php`). Every step needs a note, the date and user are saved in the history.
- **Parts and labor cost:** add/remove parts (stock goes down / back up), labor = hours x rate, total with tax
- **Search and filter:** serial no, phone, customer name, tracking code, status, date range, technician
- **Customer tracking page** (`track.php`): tracking code + last 4 digits of phone, no login
- **Printable service receipt** (`print.php`): job card with customer, vehicle, parts, labor, total and signature lines
- **Admin summary:** open records, cars delivered this month and this month's revenue
- **Sorting and pagination** on the list (10 records per page), days in service for every record
- **Dark / light theme**
- **Roles:** admin, technician, service staff. Pages and every form action are checked on the server.

## How to run (XAMPP)

1. Copy the `technical-service` folder into `C:\xampp\htdocs\`
2. Start **Apache** in the XAMPP Control Panel
3. Open **http://localhost/technical-service/**

If Apache runs on another port (for example 8080) use http://localhost:8080/technical-service/

Without XAMPP you can also use the PHP built-in server (PHP 8 needed):
```
cd technical-service
php -S localhost:8000 router.php
```
and open http://localhost:8000

## Test accounts

These are only for this project.

| Role | Name | Username | Password |
|---|---|---|---|
| Admin | Service Manager | admin | admin123 |
| Admin | Selin Aksoy | selin | 1234 |
| Technician | Ahmet Usta | technician | 1234 |
| Technician | Mehmet Usta | technician2 | 1234 |
| Technician | Hasan Kurt | hasan | 1234 |
| Technician | Burak Yıldırım | burak | 1234 |
| Technician | Oğuz Tan | oguz | 1234 |
| Technician | Serkan Avcı | serkan | 1234 |
| Technician | Kemal Şen | kemal | 1234 (disabled account, login is blocked) |
| Service Staff | Elif Demir | staff | 1234 |
| Service Staff | Zeynep Aydın | zeynep | 1234 |
| Service Staff | Merve Koç | merve | 1234 |
| Service Staff | Can Erdem | can | 1234 |

There are 17 sample service records in different steps (received, diagnosis, waiting approval, in repair, testing, ready, delivered, cancelled) assigned to different technicians.

Customer tracking example: code `TS-A7K3P9`, last 4 digits `4567`

## Where the data is

All data is in the `data/` folder:

- `data/services.json` - service records (with parts, labor and history)
- `data/users.json` - users, passwords are stored only as hash
- `data/parts.json` - parts catalog and stock
- `data/settings.json` - hourly rate and tax rate

The repo has synthetic sample data in these files. If the `data/` folder is deleted, it is created
again with the same sample data on the next page load.

`data/.htaccess` blocks direct access from the browser (for example http://localhost/technical-service/data/users.json gives 403).
Reading and writing is done only by PHP (`includes/db.php`). Files are locked while saving, and if a
JSON file is broken the app shows an error and does **not** save an empty list over it.

## localStorage

Saved in the browser and applied again when the page is opened:

- **Theme** (dark / light) - button in the top menu
- **Sort order** of the list - when the list is opened again it is sorted the same way
- **Show only starred** checkbox and the starred records on the list page
- **Saved filters** and the last search on the list page
- **Last tracking code** on the customer page

No password, hash or login info is saved in localStorage.

## Validation and messages

- Required fields and value checks are done in PHP (HTML checks are only extra).
  Examples: empty name, wrong phone format, negative km, price ≤ 0, quantity more than stock.
- Success and error messages are shown at the top of the page after every action.
- Empty list: "No service records yet", no search result: "No matching records found".
- If a record is not found nothing is changed and an error is shown.

## Known limitations

- There is no sign up page, users are added by the admin on the Users page.
- Delivered or cancelled records can not be edited anymore (only admin can delete them).
- Sample dates are relative to the time the data was first created. 
