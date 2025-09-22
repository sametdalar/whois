# Domain Whois Sorgu Aracı

PHP kullanarak geliştirilmiş, modern ve kullanıcı dostu bir domain whois sorgu aracı.

## Özellikler

- 🌐 **Çoklu TLD Desteği**: .com, .net, .org, .tr, .de, .uk ve daha fazlası
- ⚡ **AJAX Tabanlı**: Sayfa yenilenmeden hızlı sorgular
- 📱 **Responsive Tasarım**: Mobil ve masaüstü uyumlu
- 🎨 **Modern UI**: Güzel ve kullanıcı dostu arayüz
- 🔍 **Detaylı Bilgiler**: Domain, registrar, tarihler, name server'lar
- 📊 **Ham Veri Görüntüleme**: Tam whois verisini inceleme
- ⚠️ **Hata Yönetimi**: Kapsamlı hata mesajları ve validasyon

## Desteklenen Uzantılar

- .com, .net, .org
- .info, .biz
- .us, .uk, .de, .fr
- .tr (Türkçe domain'ler)
- .edu, .gov, .mil, .int

## Kurulum

1. Dosyaları web sunucunuzun root dizinine kopyalayın
2. PHP 7.0+ gereklidir
3. `fsockopen()` fonksiyonunun aktif olduğundan emin olun
4. Tarayıcınızda `index.php` dosyasını açın

## Kullanım

1. Ana sayfada domain adını girin (örn: google.com)
2. "Sorgula" butonuna tıklayın veya Enter tuşuna basın
3. Sonuçları görüntüleyin
4. Ham veriyi görmek için "Ham Veriyi Göster/Gizle" butonunu kullanın

## Dosya Yapısı

```
whois/
├── index.php          # Ana web arayüzü
├── WhoisLookup.php    # Whois sorgu sınıfı
├── api.php            # AJAX API endpoint'i
├── style.css          # CSS stilleri
└── README.md          # Bu dosya
```

## API Kullanımı

AJAX ile programatik kullanım için:

```javascript
fetch('api.php', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({ domain: 'example.com' })
})
.then(response => response.json())
.then(data => {
    if (data.success) {
        console.log(data.data);
    } else {
        console.error(data.error);
    }
});
```

## Özellikler

### WhoisLookup Sınıfı
- Domain validasyonu
- TLD bazlı whois sunucu seçimi
- Timeout ve hata yönetimi
- Çoklu tarih formatı desteği
- TLD'ye özel parsing

### Web Arayüzü
- Modern ve responsive tasarım
- AJAX ile dinamik sorgular
- Loading animasyonları
- Hata mesajları
- Ham veri görüntüleme

## Gereksinimler

- PHP 7.0 veya üzeri
- `fsockopen()` fonksiyonu aktif
- Modern web tarayıcısı
- İnternet bağlantısı

## Lisans

Bu proje açık kaynak kodludur ve özgürce kullanılabilir.

## Katkıda Bulunma

Hata bildirimi veya özellik önerisi için issue açabilirsiniz.

## Notlar

- Bazı whois sunucuları rate limiting uygulayabilir
- Tüm domain'ler için bilgi bulunamayabilir
- Whois verileri gerçek zamanlı olmayabilir
