# Performans Projesi

Bu proje, çalışan performansı yönetimi için tasarlanmış bir web uygulamasıdır. Yöneticilerin hedefler belirlemesine, çalışanların kendi hedeflerini takip etmesine ve performansı değerlendirmesine olanak tanır.

## Özellikler

- **Kullanıcı Yönetimi:** Yöneticiler ve çalışanlar için rol tabanlı erişim kontrolü.
- **Hedef Belirleme:** Yöneticiler çalışanlara hedefler atayabilir.
- **Performans Değerlendirme:** Yöneticiler çalışan performansını değerlendirebilir ve geri bildirim sağlayabilir.
- **Bildirim Sistemi:** Kullanıcılara önemli olaylar hakkında bildirim gönderilir.

## Kurulum

1.  Veritabanı şemasını `sql/schema.sql` dosyasından içe aktarın.
2.  `config/db.php.example` dosyasını `config/db.php` olarak yeniden adlandırın ve veritabanı bağlantı bilgilerinizi güncelleyin.
3.  Web sunucunuzda projeyi barındırın (örneğin Apache veya Nginx).

## Kullanım

Giriş yapmak için `login.php` adresine gidin.
Varsayılan yönetici kullanıcı adı: `admin`, şifre: `admin` (üretim ortamında değiştirmeyi unutmayın).

## Teknolojiler

- PHP
- MySQL
- HTML
- CSS
- JavaScript