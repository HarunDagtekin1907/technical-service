<?php
// language switch (TR / EN)
// pages are written in english, when turkish is selected the page output
// goes through translate_page() and the texts are replaced from the list below

function current_lang(): string
{
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['tr', 'en'])) {
        setcookie('lang', $_GET['lang'], time() + 60 * 60 * 24 * 365, '/');
        $_COOKIE['lang'] = $_GET['lang'];
    }
    return ($_COOKIE['lang'] ?? 'en') === 'tr' ? 'tr' : 'en';
}

// whole texts (a button, a label, a table header...)
const TR_TEXTS = [
    // menu + general
    'Technical Service System' => 'Teknik Servis Sistemi',
    'Internet Programming II term project' => 'İnternet Programcılığı II dönem projesi',
    'Tax (' => 'KDV (',
    '(Technician)' => '(Teknisyen)',
    '(Service Staff)' => '(Servis Personeli)',
    '(Admin)' => '(Yönetici)',
    'steps,' => 'aşamalarında,',
    'by the assigned technician or the admin.' => 'atanan teknisyen veya yönetici tarafından değiştirilebilir.',
    'Services' => 'Servis Kayıtları',
    'New Service' => 'Yeni Kayıt',
    '+ New Service' => '+ Yeni Kayıt',
    'Parts' => 'Parçalar',
    'Users' => 'Kullanıcılar',
    'Customer Tracking' => 'Müşteri Takip',
    'Track My Car' => 'Aracımı Takip Et',
    'Staff Login' => 'Personel Girişi',
    'Logout' => 'Çıkış',
    'Dark mode' => 'Koyu tema',
    'Light mode' => 'Açık tema',
    'Admin' => 'Yönetici',
    'Technician' => 'Teknisyen',
    'Technician 2' => 'Teknisyen 2',
    'Service Staff' => 'Servis Personeli',
    'Something went wrong:' => 'Bir hata oluştu:',
    'Go back' => 'Geri dön',
    'Error' => 'Hata',
    'Forbidden' => 'Erişim engellendi',

    // statuses
    'Received' => 'Kayıt Açıldı',
    'Diagnosis' => 'Arıza Tespiti',
    'Waiting Approval' => 'Onay Bekleniyor',
    'In Repair' => 'Onarımda',
    'Testing' => 'Test',
    'Ready for Pickup' => 'Teslime Hazır',
    'Delivered' => 'Teslim Edildi',
    'Cancelled' => 'İptal',

    // status buttons
    'Start diagnosis' => 'Arıza tespitine başla',
    'Send cost to customer' => 'Maliyeti müşteri onayına gönder',
    'Customer approved, start repair' => 'Müşteri onayladı, onarıma başla',
    'Back to diagnosis' => 'Tekrar arıza tespitine al',
    'Customer rejected, cancel' => 'Müşteri reddetti, iptal et',
    'Repair done, send to test' => 'Onarım bitti, teste gönder',
    'Test passed, ready for pickup' => 'Testi geçti, teslime hazır',
    'Test failed, back to repair' => 'Testten kaldı, onarıma geri',
    'Deliver to customer' => 'Müşteriye teslim et',
    'Cancel record' => 'Kaydı iptal et',

    // login
    'Login' => 'Giriş',
    'Welcome back' => 'Tekrar hoş geldiniz',
    'Sign in to manage service records.' => 'Servis kayıtlarını yönetmek için giriş yapın.',
    'Username' => 'Kullanıcı adı',
    'Password' => 'Şifre',
    'Customer?' => 'Müşteri misiniz?',
    'Track your car here' => 'Aracınızı buradan takip edin',
    'with your tracking code.' => 'takip kodunuzla.',
    'Test accounts' => 'Deneme hesapları',
    'Wrong username or password.' => 'Kullanıcı adı veya şifre hatalı.',

    // list page
    'Service Records' => 'Servis Kayıtları',
    'Open records' => 'Açık kayıtlar',
    'Delivered this month' => 'Bu ay teslim edilen',
    'Revenue this month' => 'Bu ayın geliri',
    'Total records' => 'Toplam kayıt',
    'All statuses' => 'Tüm durumlar',
    'Only open records' => 'Sadece açık kayıtlar',
    'Newest first' => 'En yeni',
    'Oldest first' => 'En eski',
    'Last updated' => 'Son güncellenen',
    'Customer name (A-Z)' => 'Müşteri adı (A-Z)',
    'Highest total' => 'En yüksek tutar',
    'Search' => 'Ara',
    'Clear' => 'Temizle',
    'More filters' => 'Detaylı filtreler',
    'Serial / VIN no' => 'Seri / Şasi no',
    'Serial / VIN' => 'Seri / Şasi',
    'Phone' => 'Telefon',
    'Customer name' => 'Müşteri adı',
    'Tracking code' => 'Takip kodu',
    'From' => 'Başlangıç',
    'To' => 'Bitiş',
    'All' => 'Hepsi',
    'Assigned to me' => 'Bana atananlar',
    'Not assigned' => 'Atanmamış',
    'Save this filter' => 'Bu filtreyi kaydet',
    'Show only starred' => 'Sadece yıldızlılar',
    'Record' => 'Kayıt',
    'Customer' => 'Müşteri',
    'Vehicle' => 'Araç',
    'Status' => 'Durum',
    'Total' => 'Tutar',
    'Date' => 'Tarih',
    'day(s)' => 'gün',
    'No service records yet. Click "+ New Service" to add the first one.' => 'Henüz servis kaydı yok. İlk kaydı eklemek için "+ Yeni Kayıt" butonuna tıklayın.',
    'No matching records found. Try changing the filters.' => 'Uygun kayıt bulunamadı. Filtreleri değiştirmeyi deneyin.',
    'You have no starred records in this list.' => 'Bu listede yıldızlı kaydınız yok.',

    // new / edit
    'New Service Record' => 'Yeni Servis Kaydı',
    'Back' => 'Geri',
    'Full name' => 'Ad soyad',
    'Email' => 'E-posta',
    'Plate' => 'Plaka',
    'Brand' => 'Marka',
    'Model' => 'Model',
    'Km' => 'Km',
    'Complaint' => 'Şikayet',
    'What is the problem?' => 'Sorun nedir?',
    'Note (damage on the car, items inside etc.)' => 'Not (araçtaki hasar, içindeki eşyalar vb.)',
    'Create Record' => 'Kaydı Oluştur',
    'Save Changes' => 'Değişiklikleri Kaydet',
    'Cancel' => 'Vazgeç',

    // service page
    'Print' => 'Yazdır',
    'Edit' => 'Düzenle',
    'Delete' => 'Sil',
    'Back to list' => 'Listeye dön',
    'Customer & Vehicle' => 'Müşteri ve Araç',
    'Opened by' => 'Kaydı açan',
    'Take this record' => 'Kaydı üstlen',
    '-- none --' => '-- yok --',
    'Assign' => 'Ata',
    'Parts & Labor' => 'Parça ve İşçilik',
    'Part' => 'Parça',
    'Qty' => 'Adet',
    'Price' => 'Fiyat',
    'No parts yet.' => 'Henüz parça eklenmedi.',
    'Choose a part...' => 'Parça seçin...',
    'Other (not in catalog)' => 'Diğer (katalogda yok)',
    '(not in catalog)' => '(katalogda yok)',
    'Add part' => 'Parça ekle',
    'Labor' => 'İşçilik',
    'Work done' => 'Yapılan iş',
    'Hours' => 'Saat',
    'Rate' => 'Ücret',
    'No labor yet.' => 'Henüz işçilik eklenmedi.',
    'Add labor' => 'İşçilik ekle',
    'Subtotal' => 'Ara toplam',
    'TOTAL' => 'GENEL TOPLAM',
    'Next Step' => 'Sonraki Adım',
    'Note' => 'Not',
    '(saved with the date and your name)' => '(tarih ve adınızla kaydedilir)',
    'This record is closed.' => 'Bu kayıt kapatıldı.',
    'There is nothing you can do at this step.' => 'Bu aşamada yapabileceğiniz bir işlem yok.',
    'Take the record first.' => 'Önce kaydı üstlenin.',
    'Add Note' => 'Not Ekle',
    'Add' => 'Ekle',
    'History' => 'Geçmiş',
    'This service record was cancelled.' => 'Bu servis kaydı iptal edildi.',
    'steps,' => 'aşamalarında,',
    'by the assigned technician or the admin.' => 'atanan teknisyen veya yönetici tarafından değiştirilebilir.',
    'Parts and labor can only be changed in' => 'Parça ve işçilik sadece',
    'and' => 've',

    // history actions
    'Record opened' => 'Kayıt açıldı',
    'Status changed' => 'Durum değişti',
    'Technician assigned' => 'Teknisyen atandı',
    'Note added' => 'Not eklendi',
    'Part added' => 'Parça eklendi',
    'Part removed' => 'Parça çıkarıldı',
    'Labor added' => 'İşçilik eklendi',
    'Labor removed' => 'İşçilik çıkarıldı',
    'Record updated' => 'Kayıt güncellendi',

    // print
    'SERVICE RECEIPT' => 'SERVİS FİŞİ',
    'Car Repair &amp; Maintenance' => 'Araç Bakım ve Onarım',
    'Service' => 'Servis',
    'Description' => 'Açıklama',
    'Qty / Hours' => 'Adet / Saat',
    'Unit Price' => 'Birim Fiyat',
    'Amount' => 'Tutar',
    'No parts or labor added yet.' => 'Henüz parça veya işçilik eklenmedi.',
    'Customer signature' => 'Müşteri imzası',
    'Service signature' => 'Servis imzası',
    'Complaint:' => 'Şikayet:',

    // tracking
    'Where is my car?' => 'Aracım ne durumda?',
    'Enter the tracking code you got from the service and the last 4 digits of your phone.' => 'Servisten aldığınız takip kodunu ve telefonunuzun son 4 hanesini girin.',
    'Check' => 'Sorgula',
    'Cost' => 'Maliyet',
    'Item' => 'Kalem',
    'The cost will be shown here after the diagnosis.' => 'Maliyet, arıza tespitinden sonra burada görünecek.',
    'We are waiting for your approval.' => 'Onayınızı bekliyoruz.',
    'Please check the cost below and call us to approve it.' => 'Lütfen aşağıdaki maliyeti inceleyip onay için bizi arayın.',
    'Your car is ready!' => 'Aracınız hazır!',
    'You can come and pick it up.' => 'Gelip teslim alabilirsiniz.',
    'Please enter the last 4 digits of your phone number.' => 'Lütfen telefon numaranızın son 4 hanesini girin.',
    'No service record found with this information.' => 'Bu bilgilerle eşleşen bir servis kaydı bulunamadı.',

    // parts
    'Parts Catalog' => 'Parça Kataloğu',
    'Add Part' => 'Parça Ekle',
    'Code' => 'Kod',
    'Name' => 'Ad',
    'Price (TL, without tax)' => 'Fiyat (TL, KDV hariç)',
    'Stock' => 'Stok',
    'Settings' => 'Ayarlar',
    'Default hourly rate (TL)' => 'Varsayılan saat ücreti (TL)',
    'Tax rate (%)' => 'KDV oranı (%)',
    'Save' => 'Kaydet',
    'Price / Stock' => 'Fiyat / Stok',
    'Update' => 'Güncelle',
    'Default hourly rate:' => 'Varsayılan saat ücreti:',

    // users
    'Add User' => 'Kullanıcı Ekle',
    'Role' => 'Rol',
    'Change password' => 'Şifre değiştir',
    'Active' => 'Aktif',
    'Disabled' => 'Pasif',
    'Enable' => 'Aktif yap',
    'Disable' => 'Pasif yap',

    // messages (flash)
    'Add at least one part or labor item before sending it to the customer.' => 'Müşteriye göndermeden önce en az bir parça veya işçilik ekleyin.',
    'Brand is required.' => 'Marka zorunludur.',
    'Model is required.' => 'Model zorunludur.',
    'Plate is required.' => 'Plaka zorunludur.',
    'Phone is required.' => 'Telefon zorunludur.',
    'Customer name is required.' => 'Müşteri adı zorunludur.',
    'Customer name must be at least 3 characters.' => 'Müşteri adı en az 3 karakter olmalı.',
    'Email is not valid.' => 'E-posta adresi geçersiz.',
    'Enter a name and price for the part.' => 'Parça için ad ve fiyat girin.',
    'Hourly rate is not valid.' => 'Saat ücreti geçersiz.',
    'Hours must be between 0 and 100.' => 'Saat 0 ile 100 arasında olmalı.',
    'Invalid price or stock.' => 'Geçersiz fiyat veya stok.',
    'Invalid technician.' => 'Geçersiz teknisyen.',
    'Invalid values.' => 'Geçersiz değerler.',
    'Km looks too high.' => 'Km değeri çok yüksek.',
    'Km must be a whole number (no letters, no minus).' => 'Km tam sayı olmalı (harf ve eksi olamaz).',
    'Labor added.' => 'İşçilik eklendi.',
    'Labor removed.' => 'İşçilik çıkarıldı.',
    'Labor item not found.' => 'İşçilik kalemi bulunamadı.',
    'Note added.' => 'Not eklendi.',
    'Note is too short.' => 'Not çok kısa.',
    'Only admin can do this.' => 'Bunu sadece yönetici yapabilir.',
    'Part added.' => 'Parça eklendi.',
    'Part deleted.' => 'Parça silindi.',
    'Part not found.' => 'Parça bulunamadı.',
    'Part removed.' => 'Parça çıkarıldı.',
    'Part updated.' => 'Parça güncellendi.',
    'Password changed.' => 'Şifre değiştirildi.',
    'Password must be at least 4 characters.' => 'Şifre en az 4 karakter olmalı.',
    'Phone number should look like 05XX XXX XX XX.' => 'Telefon 05XX XXX XX XX biçiminde olmalı.',
    'Please check the fields (password must be at least 4 characters).' => 'Lütfen alanları kontrol edin (şifre en az 4 karakter olmalı).',
    'Please fill code, name, price and stock correctly.' => 'Lütfen kod, ad, fiyat ve stoğu doğru girin.',
    'Please write a note (at least 3 characters) for this step.' => 'Bu adım için bir not yazın (en az 3 karakter).',
    'Please write the customer complaint (at least 5 characters).' => 'Müşteri şikayetini yazın (en az 5 karakter).',
    'Quantity must be between 1 and 100.' => 'Adet 1 ile 100 arasında olmalı.',
    'Record not found, nothing was changed.' => 'Kayıt bulunamadı, hiçbir şey değiştirilmedi.',
    'Record not found, nothing was deleted.' => 'Kayıt bulunamadı, hiçbir şey silinmedi.',
    'Record not found.' => 'Kayıt bulunamadı.',
    'Record updated.' => 'Kayıt güncellendi.',
    'Serial / VIN no must be at least 5 characters.' => 'Seri / şasi no en az 5 karakter olmalı.',
    'Settings saved.' => 'Ayarlar kaydedildi.',
    'Technician removed.' => 'Teknisyen kaldırıldı.',
    'Technician updated.' => 'Teknisyen güncellendi.',
    'This part code already exists.' => 'Bu parça kodu zaten var.',
    'This record already has a technician.' => 'Bu kaydın zaten bir teknisyeni var.',
    'This record is assigned to another technician.' => 'Bu kayıt başka bir teknisyene atanmış.',
    'This record is closed and can not be changed.' => 'Bu kayıt kapatıldı, değiştirilemez.',
    'This record is closed, it can not be edited.' => 'Bu kayıt kapatıldı, düzenlenemez.',
    'This username is taken.' => 'Bu kullanıcı adı alınmış.',
    'Unknown action.' => 'Bilinmeyen işlem.',
    'User added.' => 'Kullanıcı eklendi.',
    'User updated.' => 'Kullanıcı güncellendi.',
    'Write what was done.' => 'Yapılan işi yazın.',
    'You are not allowed to do this step.' => 'Bu adımı yapma yetkiniz yok.',
    'You need to take this record first.' => 'Önce bu kaydı üstlenmelisiniz.',
    'You took this record.' => 'Kaydı üstlendiniz.',
    'You can&#039;t do that.' => 'Bunu yapamazsınız.',
    'You don&#039;t have access to that page.' => 'Bu sayfaya erişim yetkiniz yok.',
    'You can&#039;t disable your own account.' => 'Kendi hesabınızı pasif yapamazsınız.',
    'Can&#039;t add notes to a closed record.' => 'Kapalı kayda not eklenemez.',
    'You can&#039;t add parts at this step.' => 'Bu aşamada parça eklenemez.',
    'You can&#039;t remove parts at this step.' => 'Bu aşamada parça çıkarılamaz.',
    'You can&#039;t add labor at this step.' => 'Bu aşamada işçilik eklenemez.',
    'You can&#039;t remove labor at this step.' => 'Bu aşamada işçilik çıkarılamaz.',
];

// parts of longer texts (dates, names or numbers are mixed in)
const TR_PARTS = [
    'records found' => 'kayıt bulundu',
    'day(s) in service' => 'gündür serviste',
    'Tracking code:' => 'Takip kodu:',
    'Opened:' => 'Açılış:',
    'Tracking:' => 'Takip:',
    'Received:' => 'Giriş:',
    'Status:' => 'Durum:',
    'Technician:' => 'Teknisyen:',
    'Labor:' => 'İşçilik:',
    'Dear ' => 'Sayın ',
    '&middot; Record ' => '&middot; Kayıt ',
    '&middot; Received ' => '&middot; Giriş ',
    '(Assigned to ' => '(Atanan: ',
    'You can follow your car online with the tracking code' => 'Aracınızı internetten şu takip koduyla izleyebilirsiniz:',
    'Technical Service System' => 'Teknik Servis Sistemi',
    'Welcome, ' => 'Hoş geldiniz, ',
    ' - Service Receipt' => ' - Servis Fişi',
    'Edit SRV' => 'Düzenle: SRV',
    'Edit Service' => 'Kaydı Düzenle',
    'Customer / vehicle info was edited.' => 'Müşteri / araç bilgileri düzenlendi.',
    'Car received.' => 'Araç teslim alındı.',
    ' took the record.' => ' kaydı üstlendi.',
    ' assigned.' => ' atandı.',

    // confirm boxes
    'Remove this part?' => 'Bu parça çıkarılsın mı?',
    'Remove this labor item?' => 'Bu işçilik çıkarılsın mı?',
    'Delete this part?' => 'Bu parça silinsin mi?',
    'Delete this record? This can not be undone.' => 'Bu kayıt silinsin mi? Bu işlem geri alınamaz.',
    'Cancel this record? You can\\\'t undo this.' => 'Bu kayıt iptal edilsin mi? Geri alınamaz.',
];

// placeholders and titles
const TR_ATTRS = [
    'Search record no, tracking code, customer, phone, serial no, plate...' => 'Kayıt no, takip kodu, müşteri, telefon, seri no, plaka ara...',
    'Filter name' => 'Filtre adı',
    'Part name' => 'Parça adı',
    'Price' => 'Fiyat',
    'Hours' => 'Saat',
    'What was done' => 'Yapılan iş',
    'Add a note without changing the status' => 'Durumu değiştirmeden not ekleyin',
    'e.g. Front pads are worn out, need to be changed.' => 'örn. Ön balatalar bitmiş, değişmesi gerekiyor.',
    'Last 4 digits' => 'Son 4 hane',
    'New password' => 'Yeni şifre',
    'Hourly rate' => 'Saat ücreti',
    'Stock' => 'Stok',
    'Sort' => 'Sıralama',
    'Remove' => 'Çıkar',
    'Delete' => 'Sil',
];

function tr_text(string $text): string
{
    $trimmed = trim($text);
    if ($trimmed === '') return $text;

    // labels like "Phone *"
    $star = '';
    if (substr($trimmed, -2) === ' *') {
        $star = ' *';
        $trimmed = substr($trimmed, 0, -2);
    }

    if (isset(TR_TEXTS[$trimmed])) {
        return str_replace(trim($text), TR_TEXTS[$trimmed] . $star, $text);
    }

    // messages with names / numbers inside
    $text = preg_replace('/page (\d+) of (\d+)/', 'sayfa $1 / $2', $text);
    $text = preg_replace('/Record (SRV-\S+) created\. Tracking code for the customer: (TS-\S+)/', '$1 kaydı oluşturuldu. Müşteriye verilecek takip kodu: $2', $text);
    $text = preg_replace('/Printed on (.+?) by (.+?)\./', 'Yazdırma: $1, $2.', $text);
    $text = preg_replace('/Record (SRV-\S+) deleted\./', '$1 kaydı silindi.', $text);
    $text = preg_replace('/Not enough stock for (.+) \(only (\d+) left\)\./', 'Yetersiz stok: $1 (sadece $2 adet var).', $text);
    $text = preg_replace_callback('/Status changed to &quot;(.+?)&quot;\./', function ($m) {
        return 'Durum &quot;' . (TR_TEXTS[$m[1]] ?? $m[1]) . '&quot; olarak değiştirildi.';
    }, $text);
    $text = preg_replace_callback('/Can not go from &quot;(.+?)&quot; to &quot;(.+?)&quot;\./', function ($m) {
        return '&quot;' . (TR_TEXTS[$m[1]] ?? $m[1]) . '&quot; durumundan &quot;' . (TR_TEXTS[$m[2]] ?? $m[2]) . '&quot; durumuna geçilemez.';
    }, $text);

    return strtr($text, TR_PARTS);
}

function translate_page(string $html): string
{
    // text between tags
    $html = preg_replace_callback('/>([^<]+)</', function ($m) {
        return '>' . tr_text($m[1]) . '<';
    }, $html);

    // placeholder="..." and title="..."
    $html = preg_replace_callback('/(placeholder|title)="([^"]*)"/', function ($m) {
        $value = TR_ATTRS[$m[2]] ?? strtr($m[2], TR_PARTS);
        return $m[1] . '="' . $value . '"';
    }, $html);

    // confirm('...') boxes
    $html = preg_replace_callback('/confirm\(\'(.*?)\'\)/', function ($m) {
        return "confirm('" . strtr($m[1], TR_PARTS) . "')";
    }, $html);

    return $html;
}
