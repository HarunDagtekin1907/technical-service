<?php
// ilk çalıştırmada data klasörünü ve örnek verileri oluşturur
// sıfırdan başlamak için data klasörünü silmeniz yeterli

function veri_hazirla(): void
{
    if (!is_dir(VERI_KLASORU)) {
        mkdir(VERI_KLASORU, 0775, true);
    }

    if (!is_file(VERI_KLASORU . '/.htaccess')) {
        file_put_contents(VERI_KLASORU . '/.htaccess', "Require all denied\n");
    }

    if (!is_file(veri_yolu('ayarlar'))) {
        json_yaz('ayarlar', ['saat_ucreti' => 750, 'kdv_orani' => 20]);
    }

    if (!is_file(veri_yolu('kullanicilar'))) {
        json_yaz('kullanicilar', [
            kullanici_olustur('u1', 'Servis Müdürü', 'admin', 'admin123', 'yonetici'),
            kullanici_olustur('u2', 'Ahmet Usta', 'teknisyen', '1234', 'teknisyen'),
            kullanici_olustur('u3', 'Mehmet Usta', 'teknisyen2', '1234', 'teknisyen'),
            kullanici_olustur('u4', 'Elif Demir', 'personel', '1234', 'personel'),
            kullanici_olustur('u5', 'Selin Aksoy', 'selin', '1234', 'yonetici'),
            kullanici_olustur('u6', 'Hasan Kurt', 'hasan', '1234', 'teknisyen'),
            kullanici_olustur('u7', 'Burak Yıldırım', 'burak', '1234', 'teknisyen'),
            kullanici_olustur('u8', 'Oğuz Tan', 'oguz', '1234', 'teknisyen'),
            kullanici_olustur('u9', 'Serkan Avcı', 'serkan', '1234', 'teknisyen'),
            kullanici_olustur('u10', 'Kemal Şen', 'kemal', '1234', 'teknisyen', false),
            kullanici_olustur('u11', 'Zeynep Aydın', 'zeynep', '1234', 'personel'),
            kullanici_olustur('u12', 'Merve Koç', 'merve', '1234', 'personel'),
            kullanici_olustur('u13', 'Can Erdem', 'can', '1234', 'personel'),
        ]);
    }

    if (!is_file(veri_yolu('parcalar'))) {
        json_yaz('parcalar', [
            ['id' => 'p1', 'kod' => 'YF-001', 'ad' => 'Yağ filtresi', 'fiyat' => 350, 'stok' => 25],
            ['id' => 'p2', 'kod' => 'MY-530', 'ad' => 'Motor yağı 5W-30 (4L)', 'fiyat' => 1450, 'stok' => 18],
            ['id' => 'p3', 'kod' => 'HF-010', 'ad' => 'Hava filtresi', 'fiyat' => 420, 'stok' => 20],
            ['id' => 'p4', 'kod' => 'PF-020', 'ad' => 'Polen filtresi', 'fiyat' => 300, 'stok' => 15],
            ['id' => 'p5', 'kod' => 'FB-100', 'ad' => 'Ön fren balatası', 'fiyat' => 1850, 'stok' => 8],
            ['id' => 'p6', 'kod' => 'FD-110', 'ad' => 'Ön fren diski', 'fiyat' => 2100, 'stok' => 6],
            ['id' => 'p7', 'kod' => 'TS-200', 'ad' => 'Triger seti', 'fiyat' => 6200, 'stok' => 3],
            ['id' => 'p8', 'kod' => 'AK-072', 'ad' => 'Akü 72Ah', 'fiyat' => 3900, 'stok' => 5],
            ['id' => 'p9', 'kod' => 'SL-300', 'ad' => 'Silecek takımı', 'fiyat' => 480, 'stok' => 12],
            ['id' => 'p10', 'kod' => 'BJ-040', 'ad' => 'Buji takımı (4 adet)', 'fiyat' => 960, 'stok' => 2],
        ]);
    }

    if (!is_file(veri_yolu('kayitlar'))) {
        json_yaz('kayitlar', array_merge(guncel_ornek_kayitlar(), gecmis_ornek_kayitlar()));
    }

    if (!is_file(veri_yolu('randevular'))) {
        json_yaz('randevular', ornek_randevular());
    }
}

function kullanici_olustur($id, $adSoyad, $kullaniciAdi, $sifre, $rol, $aktif = true): array
{
    return [
        'id' => $id,
        'ad_soyad' => $adSoyad,
        'kullanici_adi' => $kullaniciAdi,
        'sifre_hash' => password_hash($sifre, PASSWORD_DEFAULT),
        'rol' => $rol,
        'aktif' => $aktif,
        'olusturma_tarihi' => simdi(),
    ];
}

function ornek_kullanici_adi($id): string
{
    foreach (json_oku('kullanicilar') as $k) {
        if ($k['id'] === $id) return $k['ad_soyad'];
    }
    return '-';
}

const ADIM_NOTLARI = [
    'kayit_acildi' => 'Araç müşteriden teslim alındı.',
    'ariza_tespiti' => 'Araç lifte alındı, sorun inceleniyor.',
    'onay_bekliyor' => 'Sorun bulundu, maliyet müşteriye gönderildi.',
    'onarimda' => 'Müşteri onay verdi, onarıma başlandı.',
    'test' => 'Onarım bitti, araç test ediliyor.',
    'hazir' => 'Test sorunsuz, araç hazır.',
    'teslim_edildi' => 'Araç teslim edildi, ödeme alındı.',
    'iptal' => 'Müşteri maliyeti onaylamadı.',
];

// bir kaydı verilen duruma kadar adım adım ilerletip geçmişini oluşturur
function ornek_kayit_olustur(int $no, array $bilgi, int $baslangic, array $kullanilanParcalar, array $iscilik, array $katalog): array
{
    [$ad, $telefon, $plaka, $marka, $model, $sasi, $km, $sikayet, $durum, $teknisyen, $personel] = $bilgi;

    $zaman = $baslangic;
    $tarih = function () use (&$zaman) {
        $t = date('Y-m-d H:i:s', $zaman);
        $zaman += 5400; // sonraki adım 1,5 saat sonra
        return $t;
    };

    $k = [
        'id' => 'k' . $no,
        'kayit_no' => sprintf('SRV-%s-%04d', date('Y', $baslangic), $no),
        'takip_kodu' => '',
        'musteri_adi' => $ad, 'telefon' => $telefon, 'eposta' => '',
        'plaka' => $plaka, 'marka' => $marka, 'model' => $model, 'seri_no' => $sasi,
        'km' => $km, 'sikayet' => $sikayet,
        'durum' => $durum, 'teknisyen_id' => $teknisyen, 'olusturan_id' => $personel, 'kdv_orani' => 20,
        'olusturma_tarihi' => '', 'guncelleme_tarihi' => '',
        'parcalar' => [], 'iscilik' => [], 'gecmis' => [],
    ];

    $personelAdi = ornek_kullanici_adi($personel);
    $teknisyenAdi = ornek_kullanici_adi($teknisyen);

    $k['olusturma_tarihi'] = $tarih();
    $k['gecmis'][] = ornek_gecmis($k['olusturma_tarihi'], $personel, $personelAdi, 'personel', 'Kayıt açıldı', null, 'kayit_acildi', ADIM_NOTLARI['kayit_acildi']);

    $yol = $durum === 'iptal' ? ['ariza_tespiti', 'onay_bekliyor', 'iptal'] : array_slice(ANA_YOL, 1, array_search($durum, ANA_YOL));
    $teknisyenAdimi = ['ariza_tespiti', 'onay_bekliyor', 'test', 'hazir'];
    $onceki = 'kayit_acildi';

    foreach ($yol as $adim) {
        $t = $tarih();
        if ($adim === 'ariza_tespiti') {
            foreach ($kullanilanParcalar as $j => [$parcaId, $adet]) {
                $k['parcalar'][] = ['id' => "k{$no}p$j", 'parca_id' => $parcaId, 'ad' => $katalog[$parcaId]['ad'], 'adet' => $adet,
                    'birim_fiyat' => $katalog[$parcaId]['fiyat'], 'ekleyen' => $teknisyenAdi, 'tarih' => $t];
            }
            foreach ($iscilik as $j => [$aciklama, $saat]) {
                $k['iscilik'][] = ['id' => "k{$no}i$j", 'aciklama' => $aciklama, 'saat' => $saat, 'ucret' => 750,
                    'ekleyen' => $teknisyenAdi, 'tarih' => $t];
            }
        }
        $tekn = in_array($adim, $teknisyenAdimi);
        $k['gecmis'][] = ornek_gecmis($t, $tekn ? $teknisyen : $personel, $tekn ? $teknisyenAdi : $personelAdi,
            $tekn ? 'teknisyen' : 'personel', 'Durum değişti', $onceki, $adim, ADIM_NOTLARI[$adim]);
        $onceki = $adim;
    }

    $k['guncelleme_tarihi'] = end($k['gecmis'])['tarih'];
    return $k;
}

function ornek_gecmis($tarih, $kullaniciId, $kullanici, $rol, $islem, $eski, $yeni, $not): array
{
    return [
        'tarih' => $tarih, 'kullanici_id' => $kullaniciId, 'kullanici' => $kullanici, 'rol' => $rol,
        'islem' => $islem, 'eski' => $eski, 'yeni' => $yeni, 'not' => $not,
    ];
}

function katalog(): array
{
    $katalog = [];
    foreach (json_oku('parcalar') as $p) {
        $katalog[$p['id']] = $p;
    }
    return $katalog;
}

// son iki haftadaki kayıtlar (her durumdan en az bir tane)
function guncel_ornek_kayitlar(): array
{
    // [müşteri, telefon, plaka, marka, model, şasi, km, şikayet, durum, teknisyen, personel], kaç gün önce, parçalar, işçilik
    $satirlar = [
        [['Ayşe Yılmaz', '05321234567', '35 ABC 123', 'Renault', 'Clio', 'VF1RJA00012345678', 84500, 'Fren yaparken ön taraftan ses geliyor.', 'onay_bekliyor', 'u2', 'u4'], 2, [['p5', 1]], [['Balata değişimi ve fren kontrolü', 1.5]]],
        [['Mehmet Kaya', '05439876543', '35 KLM 456', 'Fiat', 'Egea', 'ZFA35600006123456', 120300, 'Periyodik bakım (120.000 km).', 'hazir', 'u3', 'u4'], 1, [['p1', 1], ['p2', 1], ['p3', 1]], [['Periyodik bakım işçiliği', 1]]],
        [['Zeynep Demir', '05051112233', '34 XYZ 789', 'Toyota', 'Corolla', 'NMTBZ3BE70R123456', 45000, 'Motor arıza lambası yanıyor, rölantide titreme var.', 'kayit_acildi', null, 'u4'], 0, [], []],
        [['Ali Şimşek', '05301234501', '35 BDR 410', 'Volkswagen', 'Passat', 'WVWZZZ3CZ8E123401', 156000, 'Triger değişim zamanı geldi.', 'onarimda', 'u6', 'u11'], 1, [['p7', 1]], [['Triger seti değişimi', 3]]],
        [['Burcu Kara', '05312223344', '35 FG 2231', 'Hyundai', 'i20', 'NLHBB51CBKZ123402', 38000, 'Akü bitmiş, araç çalışmıyor.', 'teslim_edildi', 'u7', 'u12'], 6, [['p8', 1]], [['Akü değişimi ve şarj testi', 0.5]]],
        [['Cem Doğan', '05423334455', '35 CD 789', 'Ford', 'Focus', 'WF0PXXGCHPJ123403', 97000, 'Periyodik bakım ve silecekler.', 'test', 'u8', 'u4'], 2, [['p1', 1], ['p2', 1], ['p9', 1]], [['Periyodik bakım işçiliği', 1]]],
        [['Derya Öztürk', '05054445566', '34 DRY 55', 'Honda', 'Civic', 'NLAFC1760MW123404', 61000, 'Frenlerden gıcırtı sesi geliyor.', 'ariza_tespiti', 'u9', 'u11'], 0, [], []],
        [['Erkan Bulut', '05335556677', '35 EB 1907', 'Opel', 'Astra', 'W0LBD6EB5KG123405', 132000, 'Klimadan kötü koku geliyor.', 'hazir', 'u6', 'u13'], 3, [['p4', 1]], [['Klima temizliği', 1]]],
        [['Funda Çakır', '05446667788', '35 FC 600', 'Peugeot', '208', 'VR3UPHNKSKT123406', 25000, 'Motor arıza lambası yandı.', 'kayit_acildi', null, 'u12'], 0, [], []],
        [['Gürkan Acar', '05367778899', '09 GA 909', 'Dacia', 'Duster', 'UU1HSDACN5K123407', 88000, 'Ön frenler zayıf tutuyor.', 'onay_bekliyor', 'u7', 'u4'], 1, [['p5', 1], ['p6', 2]], [['Balata ve disk değişimi', 2]]],
        [['Hülya Tekin', '05078889900', '35 HT 4545', 'Skoda', 'Octavia', 'TMBJJ7NE6L0123408', 74000, 'Bakım için fiyat istedi, yaptırmaktan vazgeçti.', 'iptal', 'u8', 'u11'], 5, [['p1', 1], ['p2', 1]], [['Periyodik bakım işçiliği', 1]]],
        [['İsmail Uçar', '05389990011', '35 IU 321', 'Toyota', 'Yaris', 'VNKKD3D300A123409', 52000, 'Periyodik bakım.', 'teslim_edildi', 'u9', 'u13'], 9, [['p1', 1], ['p2', 1], ['p3', 1]], [['Periyodik bakım işçiliği', 1]]],
        [['Jale Ersoy', '05551112299', '35 JE 77', 'Renault', 'Megane', 'VF1RFB00X63123410', 143000, 'Yüksek hızda fren yaparken araç titriyor.', 'onarimda', 'u2', 'u12'], 2, [['p6', 2]], [['Fren diski değişimi', 1.5]]],
        [['Kaan Polat', '05362223311', '35 KP 1881', 'Fiat', 'Doblo', 'ZFA26300006123411', 201000, 'Motordan garip bir ses geliyor.', 'ariza_tespiti', 'u3', 'u4'], 1, [], []],
        [['Lale Tunç', '05473334422', '35 LT 202', 'BMW', '320i', 'WBA8E1105KA123412', 69000, 'Silecek ve polen filtresi değişimi.', 'teslim_edildi', 'u6', 'u11'], 12, [['p9', 1], ['p4', 1]], [['Filtre ve silecek değişimi', 0.5]]],
        [['Mert Aslan', '05384445533', '35 MA 999', 'Mercedes', 'C200', 'WDD2050421F123413', 115000, 'Hava filtresi ve yağ değişimi.', 'kayit_acildi', null, 'u13'], 0, [], []],
        [['Nur Yavuz', '05065556644', '45 NY 45', 'Citroen', 'C3', 'VF7SXHMZ6GT123414', 47000, 'Gösterge panelinde akü uyarı ışığı yanıyor.', 'test', 'u9', 'u12'], 2, [['p8', 1]], [['Akü ve şarj sistemi kontrolü', 1]]],
    ];

    $katalog = katalog();
    $kodlar = ['TS-A7K3P9', 'TS-M4Q8R2', 'TS-Z2X6C5'];
    $liste = [];

    foreach ($satirlar as $i => [$bilgi, $gunOnce, $parcalar, $iscilik]) {
        $baslangic = strtotime("-$gunOnce days 09:00") + $i * 600;
        if ($i === 2) $baslangic = time() - 3600; // biri az önce açılmış olsun
        $k = ornek_kayit_olustur($i + 1, $bilgi, $baslangic, $parcalar, $iscilik, $katalog);
        $k['takip_kodu'] = $kodlar[$i] ?? takip_kodu_uret(array_merge($liste, [['takip_kodu' => 'TS-A7K3P9'], ['takip_kodu' => 'TS-M4Q8R2'], ['takip_kodu' => 'TS-Z2X6C5']]));
        $liste[] = $k;
    }

    return $liste;
}

// panel grafikleri boş görünmesin diye son 5 ayda teslim edilmiş kayıtlar
function gecmis_ornek_kayitlar(): array
{
    mt_srand(1907); // her seferinde aynı veriler oluşsun

    $isimler = ['Can Öztürk', 'Deniz Şahin', 'Emre Çelik', 'Fatma Arslan', 'Gökhan Yıldız', 'Hande Koç', 'İlker Aydın',
        'Kemal Polat', 'Leyla Erdem', 'Murat Güneş', 'Nihan Ateş', 'Okan Duman', 'Pelin Sarı', 'Rıza Kılıç', 'Seda Uysal',
        'Tolga Bilgin', 'Ufuk Ekinci', 'Volkan Yazıcı', 'Yasemin Tuna', 'Zafer Akın'];
    $araclar = [['Renault', 'Clio'], ['Fiat', 'Egea'], ['Toyota', 'Corolla'], ['Volkswagen', 'Golf'], ['Hyundai', 'i20'],
        ['Ford', 'Focus'], ['Opel', 'Corsa'], ['Peugeot', '3008'], ['Dacia', 'Sandero'], ['Honda', 'Civic']];
    $isler = [
        ['Periyodik bakım.', [['p1', 1], ['p2', 1], ['p3', 1]], [['Periyodik bakım işçiliği', 1]]],
        ['Frenlerden ses geliyor.', [['p5', 1]], [['Balata değişimi', 1.5]]],
        ['Araç sabahları zor çalışıyor.', [['p8', 1]], [['Akü değişimi', 0.5]]],
        ['Klima iyi soğutmuyor.', [['p4', 1]], [['Klima bakımı', 1]]],
        ['Triger değişim zamanı.', [['p7', 1]], [['Triger seti değişimi', 3]]],
        ['Motor tekliyor.', [['p10', 1]], [['Buji değişimi ve ateşleme kontrolü', 1]]],
        ['Fren pedalı titriyor.', [['p6', 2], ['p5', 1]], [['Disk ve balata değişimi', 2]]],
    ];
    $teknisyenler = ['u2', 'u3', 'u6', 'u7', 'u8', 'u9'];
    $personeller = ['u4', 'u11', 'u12', 'u13'];

    $katalog = katalog();
    $liste = [];
    $no = 101;

    for ($ay = 5; $ay >= 1; $ay--) {
        $adet = mt_rand(4, 7);
        for ($j = 0; $j < $adet; $j++) {
            $gun = mt_rand(1, 26);
            $baslangic = mktime(9, 0, 0, (int)date('n') - $ay, $gun, (int)date('Y'));
            [$sikayet, $parcalar, $iscilik] = $isler[mt_rand(0, count($isler) - 1)];
            [$marka, $model] = $araclar[mt_rand(0, count($araclar) - 1)];
            $ad = $isimler[mt_rand(0, count($isimler) - 1)];

            $bilgi = [$ad, '05' . mt_rand(30, 55) . mt_rand(1000000, 9999999), '35 ' . chr(mt_rand(65, 90)) . chr(mt_rand(65, 90)) . ' ' . mt_rand(100, 999),
                $marka, $model, strtoupper(substr(md5((string)$no), 0, 17)), mt_rand(20, 220) * 1000, $sikayet,
                mt_rand(1, 10) === 1 ? 'iptal' : 'teslim_edildi', $teknisyenler[mt_rand(0, 5)], $personeller[mt_rand(0, 3)]];

            $k = ornek_kayit_olustur($no, $bilgi, $baslangic, $parcalar, $iscilik, $katalog);
            $k['takip_kodu'] = takip_kodu_uret($liste);
            $liste[] = $k;
            $no++;
        }
    }

    return $liste;
}

function ornek_randevular(): array
{
    $gun = function ($fark) {
        $t = strtotime("+$fark days");
        if (date('w', $t) == 0) $t = strtotime('+1 day', $t); // pazar kapalı
        return date('Y-m-d', $t);
    };

    $r = function ($id, $tarih, $saat, $ad, $telefon, $plaka, $arac, $not, $durum = 'bekliyor') {
        return ['id' => $id, 'musteri_adi' => $ad, 'telefon' => $telefon, 'plaka' => $plaka, 'arac' => $arac,
            'tarih' => $tarih, 'saat' => $saat, 'not' => $not, 'durum' => $durum, 'kayit_id' => null,
            'olusturan' => 'Elif Demir', 'olusturma_tarihi' => simdi()];
    };

    return [
        $r('r1', $gun(0), '09:30', 'Ozan Karaca', '05327778811', '35 OK 101', 'Renault Clio', 'Periyodik bakım'),
        $r('r2', $gun(0), '11:00', 'Ebru Şen', '05418889922', '35 ES 220', 'Fiat Egea', 'Fren kontrolü'),
        $r('r3', $gun(0), '14:00', 'Barış Yalçın', '05309990033', '35 BY 77', 'Toyota Corolla', 'Klima gazı'),
        $r('r4', $gun(0), '16:30', 'Gizem Er', '05051231234', '35 GE 404', 'Hyundai i20', 'Akü kontrolü'),
        $r('r5', $gun(1), '10:00', 'Tarık Önal', '05364445566', '35 TO 909', 'Ford Focus', 'Periyodik bakım'),
        $r('r6', $gun(1), '13:30', 'Melis Aktaş', '05437778899', '34 MA 1234', 'Volkswagen Polo', 'Triger değişimi'),
        $r('r7', $gun(2), '09:00', 'Kerem Işık', '05056667788', '35 KI 55', 'Opel Astra', 'Ön düzen ayarı'),
        $r('r8', $gun(3), '15:00', 'Aslı Demirci', '05322223344', '35 AD 300', 'Peugeot 208', 'Silecek ve filtre'),
        $r('r9', $gun(4), '11:30', 'Onur Çetin', '05419998877', '35 OC 808', 'Dacia Duster', 'Fren balatası'),
    ];
}
