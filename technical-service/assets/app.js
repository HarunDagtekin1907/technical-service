// tarayıcıya özel bilgiler localStorage'da tutuluyor:
// tema, sıralama, son arama, kayıtlı filtreler, yıldızlı kayıtlar, son takip kodu
// (şifre veya giriş bilgisi burada tutulmaz, giriş php session ile kontrol ediliyor)

var kullaniciId = document.body.dataset.kullanici || 'misafir';
var ingilizce = document.documentElement.lang === 'en';

// javascript'in yazdığı metinler
var metin = ingilizce
    ? { koyu: 'Dark mode', acik: 'Light mode', sonArama: '↺ Go back to last search', filtre: 'Filter ', yildizla: '☆ Star', yildizli: '★ Starred' }
    : { koyu: 'Koyu tema', acik: 'Açık tema', sonArama: '↺ Son aramaya dön', filtre: 'Filtre ', yildizla: '☆ Yıldızla', yildizli: '★ Yıldızlı' };

function oku(anahtar, varsayilan) {
    try {
        var deger = localStorage.getItem('ts_' + kullaniciId + '_' + anahtar);
        return deger === null ? varsayilan : JSON.parse(deger);
    } catch (e) {
        return varsayilan;
    }
}

function yaz(anahtar, deger) {
    try {
        localStorage.setItem('ts_' + kullaniciId + '_' + anahtar, JSON.stringify(deger));
    } catch (e) {}
}


// ----- tema -----
// kayıtlı tema ust.php içinde sayfa açılırken uygulanıyor
var temaBtn = document.getElementById('temaBtn');

function temaButonunuYaz() {
    if (temaBtn) {
        temaBtn.querySelector('span').textContent = document.body.classList.contains('koyu') ? metin.acik : metin.koyu;
    }
}

if (temaBtn) {
    temaBtn.addEventListener('click', function () {
        document.body.classList.toggle('koyu');
        try {
            localStorage.setItem('ts_tema', document.body.classList.contains('koyu') ? 'koyu' : 'acik');
        } catch (e) {}
        temaButonunuYaz();
    });
    temaButonunuYaz();
}


// ----- mobilde yan menü -----
var menuAc = document.getElementById('menuAc');
var menuPerde = document.getElementById('menuPerde');

if (menuAc) {
    menuAc.addEventListener('click', function () {
        document.body.classList.add('menu-acik');
    });
    menuPerde.addEventListener('click', function () {
        document.body.classList.remove('menu-acik');
    });
}


// ----- liste sayfası: filtreler -----
var filtreFormu = document.getElementById('filtreFormu');
var sorgu = location.search.substring(1);

if (filtreFormu) {
    // son aramayı hatırla
    if (sorgu) {
        yaz('son_arama', sorgu);
    } else {
        var son = oku('son_arama', '');
        if (son) {
            var link = document.createElement('a');
            link.href = '?' + son;
            link.className = 'cip';
            link.textContent = metin.sonArama;
            document.getElementById('sonArama').appendChild(link);
        }
    }

    kayitliFiltreleriGoster();

    var kaydetBtn = document.getElementById('filtreKaydetBtn');
    if (kaydetBtn) {
        kaydetBtn.addEventListener('click', function () {
            var adKutusu = document.getElementById('filtreAdi');
            var liste = oku('kayitli_filtreler', []);
            var ad = adKutusu.value.trim() || metin.filtre + (liste.length + 1);

            // aynı filtreyi iki kere kaydetme
            liste = liste.filter(function (f) { return f.sorgu !== sorgu; });
            liste.push({ ad: ad, sorgu: sorgu });
            yaz('kayitli_filtreler', liste.slice(-10));

            adKutusu.value = '';
            kayitliFiltreleriGoster();
        });
    }
}

function kayitliFiltreleriGoster() {
    var kutu = document.getElementById('kayitliFiltreler');
    kutu.innerHTML = '';

    oku('kayitli_filtreler', []).forEach(function (f, i) {
        var cip = document.createElement('span');
        cip.className = 'cip' + (f.sorgu === sorgu ? ' secili' : '');

        var a = document.createElement('a');
        a.href = '?' + f.sorgu;
        a.textContent = '★ ' + f.ad;

        var sil = document.createElement('button');
        sil.type = 'button';
        sil.className = 'cip-x';
        sil.textContent = '×';
        sil.onclick = function () {
            var liste = oku('kayitli_filtreler', []);
            liste.splice(i, 1);
            yaz('kayitli_filtreler', liste);
            kayitliFiltreleriGoster();
        };

        cip.appendChild(a);
        cip.appendChild(sil);
        kutu.appendChild(cip);
    });
}


// ----- sıralama tercihi -----
// değiştirilince kaydediliyor, liste bir dahaki açılışta aynı sırayla geliyor
var siralamaSec = document.getElementById('siralamaSec');

if (siralamaSec) {
    var parametreler = new URLSearchParams(location.search);
    var kayitliSiralama = oku('siralama', 'yeni');

    if (!parametreler.has('sirala') && kayitliSiralama !== 'yeni' && siralamaSec.querySelector('option[value="' + kayitliSiralama + '"]')) {
        parametreler.set('sirala', kayitliSiralama);
        location.replace('?' + parametreler.toString());
    }

    siralamaSec.addEventListener('change', function () {
        yaz('siralama', siralamaSec.value);
        filtreFormu.submit();
    });
}


// ----- tabloda satıra tıklayınca kayda git -----
document.querySelectorAll('tr.tiklanir').forEach(function (satir) {
    satir.addEventListener('click', function (olay) {
        if (olay.target.closest('a, button, input')) return;
        location.href = satir.dataset.link;
    });
});


// ----- yıldızlı kayıtlar -----
function yildizlariGuncelle() {
    var yildizlilar = oku('yildizli', []);
    document.querySelectorAll('.yildiz').forEach(function (btn) {
        var secili = yildizlilar.indexOf(btn.dataset.id) !== -1;
        btn.classList.toggle('secili', secili);
        if (btn.classList.contains('yildiz-buyuk')) {
            btn.textContent = secili ? metin.yildizli : metin.yildizla;
        } else {
            btn.textContent = secili ? '★' : '☆';
        }
    });
}

document.querySelectorAll('.yildiz').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var yildizlilar = oku('yildizli', []);
        var sira = yildizlilar.indexOf(btn.dataset.id);
        if (sira === -1) {
            yildizlilar.push(btn.dataset.id);
        } else {
            yildizlilar.splice(sira, 1);
        }
        yaz('yildizli', yildizlilar);
        yildizlariGuncelle();
        yildizliFiltresi();
    });
});

var sadeceYildizli = document.getElementById('sadeceYildizli');

function yildizliFiltresi() {
    if (!sadeceYildizli) return;
    yaz('sadece_yildizli', sadeceYildizli.checked);

    var yildizlilar = oku('yildizli', []);
    var gorunen = 0;
    var satirlar = document.querySelectorAll('#kayitTablosu tbody tr[data-id]');
    satirlar.forEach(function (satir) {
        var gizle = sadeceYildizli.checked && yildizlilar.indexOf(satir.dataset.id) === -1;
        satir.style.display = gizle ? 'none' : '';
        if (!gizle) gorunen++;
    });

    var mesaj = document.getElementById('yildizYok');
    if (mesaj) mesaj.classList.toggle('gizli', !(satirlar.length && gorunen === 0));
}

if (sadeceYildizli) {
    sadeceYildizli.checked = oku('sadece_yildizli', false);
    sadeceYildizli.addEventListener('change', yildizliFiltresi);
}

yildizlariGuncelle();
yildizliFiltresi();


// ----- kayıt sayfası: katalog dışı parça kutuları -----
var parcaSec = document.getElementById('parcaSec');

if (parcaSec) {
    parcaSec.addEventListener('change', function () {
        var diger = parcaSec.value === 'diger';
        ['digerAd', 'digerFiyat'].forEach(function (id) {
            var kutu = document.getElementById(id);
            kutu.classList.toggle('gizli', !diger);
            kutu.required = diger;
        });
    });
}


// ----- müşteri takip sayfası -----
var takipFormu = document.getElementById('takipFormu');

if (takipFormu) {
    var kodKutusu = document.getElementById('takipKodu');
    if (!kodKutusu.value) {
        kodKutusu.value = oku('son_takip_kodu', '');
    }
    kodKutusu.addEventListener('input', function () {
        kodKutusu.value = kodKutusu.value.toUpperCase();
    });
    takipFormu.addEventListener('submit', function () {
        yaz('son_takip_kodu', kodKutusu.value.trim());
    });
}
