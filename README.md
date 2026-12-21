# Kurum ve Topluluk Başvuru Merkezi

Kurum ve topluluklar için vatandaşların talep/şikâyet oluşturabildiği, başvuruların durumlarının yönetici tarafından takip edildiği PHP ve MySQL tabanlı CMS.

## Özellikler

- PDO ile MySQL bağlantısı ve ilişkili `users`, `categories`, `requests`, `request_updates` tabloları.
- Yönetici ve vatandaş rolleri; oturum açma/kapama ve `password_hash()` ile parola saklama.
- İlk kullanımda güvenli yönetici hesabı oluşturma ekranı (`setup.php`).
- Başvuru oluşturma, listeleme, metin/kategori/durum filtreleme, güncelleme ve silme.
- Yönetici tüm başvuruları görüntüler ve durumlarını değiştirir. Vatandaş yalnızca kendi başvurularını görebilir/yönetebilir.
- İşlem geçmişi, form doğrulaması, PDO prepared statements, çıktı kaçışlama (`htmlspecialchars`) ve CSRF token koruması.
- Mobil uyumlu arayüz; başvuru oluşturma ekranında konu ve öncelik kartları, süreç adımları, açıklama ipuçları ve karakter sayacı.
- Uygulamayla birlikte sunulan yerel SVG çizimi; sayfa görselleri için harici görsel servisi gerektirmez.

## Gereksinimler

- PHP 8.1+ (`pdo_mysql`, `mbstring` eklentileri etkin)
- MySQL 8+ veya uyumlu MariaDB

## Kurulum

1. Depoyu bilgisayarınıza alın.
2. `database.sql` dosyasını MySQL'e aktarın. Örnek:

   ```sh
   mysql -u root -p < database.sql
   ```

3. Bağlantı bilgilerini ortam değişkenleri olarak tanımlayın:

   ```text
   DB_HOST=127.0.0.1
   DB_NAME=kurum_talep
   DB_USER=root
   DB_PASS=veritabani_parolaniz
   ```

   Yerel hızlı deneme için uygulama varsayılan olarak `127.0.0.1`, `kurum_talep`, `root` ve boş parola kullanır. Üretimde mutlaka ortam değişkenleriyle güçlü parolalar kullanın.

4. Proje kök dizininde geliştirme sunucusunu başlatın:

   ```sh
   php -S 127.0.0.1:8000 -t public
   ```

5. `http://127.0.0.1:8000/setup.php` adresini açıp ilk yönetici hesabını oluşturun. Kurulum ekranı ilk kullanıcıdan sonra devre dışı kalır.
6. Yönetici girişi sonrası vatandaş hesabı oluşturmak için giriş ekranındaki kayıt bağlantısını kullanın.

## Ekran görüntüleri

Arayüz yerel PHP sunucusunda açıldığında aşağıdaki ekranların görüntülerini alıp `docs/screenshots/` klasörüne ekleyin. Gerçek uygulama verisine bağlı ekran görüntüsü çalışma ortamında üretilemediğinden bu klasör depoda yer almaz.

| Ekran | Dosya |
|---|---|
| Giriş ve hesap oluşturma | `docs/screenshots/giris.png` |
| Başvuru listesi ve filtreler | `docs/screenshots/basvurular.png` |
| Başvuru detay ve işlem geçmişi | `docs/screenshots/basvuru-detay.png` |
| Yeni başvuru formu ve konu kartları | `docs/screenshots/yeni-basvuru.png` |

Görüntüleri ekledikten sonra bu tabloya görsel bağlantıları ekleyin; örnek: `![Başvuru listesi](docs/screenshots/basvurular.png)`.

## GitHub'da yayınlama

GitHub'da boş bir depo oluşturup proje kökünde şu komutları çalıştırın:

```sh
git init
git add .
git commit -m "Kurum ve topluluk başvuru yönetim sistemini ekle"
git branch -M main
git remote add origin https://github.com/KULLANICI/DEPO.git
git push -u origin main
```

Uygulamayı GitHub Pages üzerinde çalıştırmak mümkün değildir; Pages PHP/MySQL çalıştırmaz. PHP destekli bir sunucuya dağıtın, veritabanı bağlantısını sunucu ortamında tanımlayın ve HTTPS kullanın. Canlıya alırken hata ayrıntılarını ziyaretçilere gösteren PHP ayarlarını kapatın.

## Güvenlik notları

- `public/` web sunucusunun document root'u olmalıdır; `app/` ve `database.sql` doğrudan web üzerinden sunulmamalıdır.
- Varsayılan yerel veritabanı ayarlarını canlı ortamda kullanmayın.
- İlk yönetici hesabını oluşturduktan sonra kurulum bağlantısı otomatik olarak kapanır.
- Canlı dağıtımda HTTPS, güncel PHP/MySQL ve düzenli veritabanı yedeği kullanın.
