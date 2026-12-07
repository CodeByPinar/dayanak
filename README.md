<div align="center">

# Dayanak

**İş sürekliliği aracı**

Etki analizi · bağımlılıklar · süreklilik planları · çağrı listesi · tatbikat · kesinti kaydı

[![CI](https://github.com/CodeByPinar/dayanak/actions/workflows/ci.yml/badge.svg)](https://github.com/CodeByPinar/dayanak/actions/workflows/ci.yml)
![PHP 8.3](https://img.shields.io/badge/PHP-8.3-777bb4)
![MariaDB](https://img.shields.io/badge/MariaDB-10.11%2B-003545)
![Lisans: MIT](https://img.shields.io/badge/lisans-MIT-green)

</div>

Bir kesintide hangi işin önce döneceğini, ne kadar sürede dönmesi gerektiğini ve bunun için kimin ne yapacağını kayıt altında tutmak için. Süreç sahipleri etki analizini doldurur. Süreklilik sorumlusu planları yazar, tatbikatları yürütür ve gerçek kesintileri kaydeder. Dayanak hedeflerle eldeki imkânı karşılaştırır ve aradaki farkı "açık" olarak gösterir.

ISO 22301 (madde 8.2 etki analizi, 8.4 planlar, 8.5 tatbikat), ISO 27001 A.5.29 / A.5.30 ve BDDK, SPK, EPDK gibi düzenleyicilerin iş sürekliliği beklentileri için kanıt üretir.

> **Kullanım kılavuzu:** [Dayanak-Kullanim-Kilavuzu.pdf](docs/kilavuz/Dayanak-Kullanim-Kilavuzu.pdf) (36 sayfa, A4). Kavramlar, roller, iş etki analizi, kaynaklar ve açıklar, planlar ve sürümler, çağrı listesi, tatbikat, kesinti anında yapılacaklar, bulgular, rapor, yönetim, önerilen çalışma düzeni ve sık sorulan sorular.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/panel-dark.png">
  <img src="docs/screenshots/panel-light.png" alt="Dayanak paneli: onay bekleyen analiz ve plan, açık sayısı, onaylı analiz ve plan oranı, son 12 ayın tatbikatı, açık bulgular, öncelikli açıklar ve yaklaşan tatbikatlar">
</picture>

<sub>Panel. Görüntüler demo verisinden alındı; GitHub koyu temadaysanız koyu tema görünür.</sub>

## İçindekiler

- [Ne yapar](#ne-yapar)
- [Ekranlar](#ekranlar)
- [Nasıl çalışır](#nasıl-çalışır)
- [Roller](#roller)
- [Kurulum](#kurulum)
- [Bağlantılar: Active Directory, e-posta](#bağlantılar-active-directory-e-posta)
- [Testler](#testler)
- [Güvenlik](#güvenlik)
- [Sınırlar](#sınırlar)

## Ne yapar

| | |
|---|---|
| **Etki analizi (İEA)** | Her süreç için 4 saat, 1 gün, 3 gün ve 1 hafta sonundaki mali, müşteri, yasal, itibar ve operasyonel etki (0–4). Buradan önerilen en uzun kabul edilebilir kesinti (MTPD), kurtarma süresi hedefi (RTO) ve kabul edilebilir veri kaybı (RPO). Süreç sahibi doldurur, süreklilik sorumlusu onaylar. |
| **Bağımlılıklar** | Sistemler, tedarikçiler, kilit kişiler ve yerler. Sistem için kurtarma süresi, yedekleme aralığı ve son geri dönüş denemesi; kişi, tedarikçi ve yer için yedeği. |
| **Açıklar** | Kendiliğinden hesaplanır: kurtarma süresi hedefe yetmiyor, yedekleme aralığı veri kaybı hedefini tutmuyor, kurtarma süresi bilinmiyor, yedeği yok, geri dönüş denenmedi, planı yok, tatbikatta hedef aşıldı, gözden geçirme gecikti. |
| **Planlar** | Senaryoya göre (BT kesintisi, bina kaybı, personel kaybı, tedarikçi kaybı, siber saldırı). Ne zaman ve kim devreye alır, toplanma yeri, kurtarılacak süreçler ve dört aşamada adımlar. Onaylanan her sürüm kopyalanır; basılı çıktısı alınır. |
| **Çağrı listesi** | Kim kimi arar, yedeği kim. Numaraların en son ne zaman doğrulandığı; eskiyenler işaretlenir. Cepte taşınacak basılı çıktı. |
| **Tatbikat** | Masa başı, adım adım gözden geçirme, canlandırma ya da gerçek kurtarma testi. Süreç başına ölçülen süre hedefle karşılaştırılır. Çıkan eksikler bulgu olarak açılır. |
| **Kesinti kaydı** | Gerçek kesintide etkilenen süreçler, devreye alınan plan ve değiştirilemez zaman çizelgesi. Her süreç için durma ve dönme zamanı; RTO aşıldıysa görünür. Kapanışta sonradan değerlendirme zorunlu. |
| **Bulgular** | Tatbikat, kesinti ya da denetimden. Sorumlu, son tarih ve kapatırken ne yapıldığı. |
| **Rapor** | Süreçler ve hedefler, planlar, son 12 ayın tatbikat ve kesintileri, açık bulgular ve açıklar. Yazdırılır ya da PDF olarak kaydedilir. |
| **E-posta** | Kişi başına günde bir özet: onay bekleyen analiz ve planlar, yaklaşan tatbikat, son tarihi yaklaşan bulgular, gözden geçirme tarihi gelenler. |

## Ekranlar

### Süreç ve etki analizi

Hedefler, zamana göre etki tablosu, bu sürece ait açıklar ve bağımlılıklar tek sayfada. Onaylı analiz kilitlidir.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/surec-dark.png">
  <img src="docs/screenshots/surec-light.png" alt="Süreç sayfası: MTPD, RTO, RPO, zamana göre etki tablosu, açıklar ve bağımlılıklar">
</picture>

### Açıklar

Hedefle eldeki imkân arasındaki farklar, türe göre süzülür. Kaynak ya da süreç düzeltilince kendiliğinden kaybolur.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/aciklar-dark.png">
  <img src="docs/screenshots/aciklar-light.png" alt="Açıklar sayfası: kurtarma süresi yetmiyor, veri kaybı hedefi tutmuyor, yedeği yok, planı yok gibi sekmeler ve tablo">
</picture>

### Kesinti kaydı

Etkilenen süreçler hedefle karşılaştırılır; RTO'yu aşan süre turuncu görünür. Zaman çizelgesi değiştirilemez.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/kesinti-dark.png">
  <img src="docs/screenshots/kesinti-light.png" alt="Kesinti sayfası: etkilenen süreçler, hedef ve kesinti süresi, devreye alınan plan, zaman çizelgesi">
</picture>

<details>
<summary><b>Süreç listesi</b></summary>
<br>

Önceliğe göre sıralı (en kısa RTO önce). Her satırda hedefler, bağımlılık sayısı, onaylı plan ve açık sayısı.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/surecler-dark.png">
  <img src="docs/screenshots/surecler-light.png" alt="Süreç listesi: sahip, öncelik, MTPD, RTO, RPO, bağımlılık, plan, açık ve durum sütunları">
</picture>
</details>

<details>
<summary><b>Süreklilik planı</b></summary>
<br>

Ne zaman ve kim devreye alır, toplanma yeri, kapsadığı süreçler ve dört aşamada adımlar. Onaylı plan değişmez; yeni sürüm başlatılır.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/plan-dark.png">
  <img src="docs/screenshots/plan-light.png" alt="Plan sayfası: devreye alma koşulu, toplanma yeri, kapsadığı süreçler, aşamalara göre adımlar">
</picture>
</details>

<details>
<summary><b>Planın basılı kopyası</b></summary>
<br>

Kesintide elde olacak çıktı: süreçler, sistemler yokken nasıl çalışılacağı, adımlar ve "yapıldı" sütunu. Onaysız plan "TASLAK" filigranıyla basılır.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/plan-basili-dark.png">
  <img src="docs/screenshots/plan-basili-light.png" alt="Planın yazdırılabilir kopyası: kurtarılacak süreçler tablosu ve adımlar">
</picture>
</details>

<details>
<summary><b>Çağrı listesi</b></summary>
<br>

Girintili kişiyi bir üstündeki arar. Doğrulama tarihi eskiyen numara turuncu görünür.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/cagri-listesi-dark.png">
  <img src="docs/screenshots/cagri-listesi-light.png" alt="Çağrı listesi: kişi, ekip, telefon, yedeği ve doğrulama tarihi">
</picture>
</details>

<details>
<summary><b>Tatbikat</b></summary>
<br>

Senaryo, hedefler, katılanlar, süreç başına ölçülen süre ve tatbikattan çıkan bulgular.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/tatbikat-dark.png">
  <img src="docs/screenshots/tatbikat-light.png" alt="Tatbikat sayfası: senaryo, sonuç, hedef ve ölçülen süre, bulgular">
</picture>
</details>

<details>
<summary><b>Rapor</b></summary>
<br>

Denetçiye verilecek özet: süreçler ve hedefler, planlar, son 12 ayın tatbikat ve kesintileri, açık bulgular ve açıklar.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/screenshots/rapor-dark.png">
  <img src="docs/screenshots/rapor-light.png" alt="İş sürekliliği raporu: özet sayılar ve süreçler tablosu">
</picture>
</details>


## Nasıl çalışır

1. **Süreçleri ve sahiplerini girin.** Süreç sahibi etki tablosunu, hedefleri ve sistemler yokken nasıl çalışılacağını doldurur, onaya gönderir.
2. **Bağımlılıkları bağlayın.** Her sürecin hangi sisteme, tedarikçiye, kişiye ve yere dayandığı. Açıklar sayfası farkları gösterir.
3. **Analizi onaylayın.** Süreç sahibi kendi analizini onaylayamaz. Onaylı analiz ve etki tablosu değiştirilemez; değişiklik için yeniden açılır ve tekrar onaydan geçer.
4. **Planı yazın ve onaylayın.** Plan sorumlusu kendi planını onaylayamaz. Onaylı plan değişmez; yeni sürüm başlatılır, eski sürüm saklanır.
5. **Tatbik edin.** Ölçülen süreler girilir, bulgular açılır.
6. **Gerçek kesintide** kaydı açın, planı devreye alın, zaman çizelgesine not düşün, süreçler döndükçe işaretleyin, kapatırken ne öğrenildiğini yazın.

Bu kuralların hepsi veritabanı tetikleyicilerindedir; uygulamada bir hata olsa da çiğnenemez.

## Roller

| Rol | Yetki |
|---|---|
| Denetçi | Her şeyi görür, hiçbir şeyi değiştiremez. Rapor ve denetim izi dahil. |
| Süreç sahibi | Kendi süreçlerinin analizini ve bağımlılıklarını düzenler, onaya gönderir. Kaynak ekleyebilir, kesintiye not düşebilir, kendisine atanan bulguyu kapatır. |
| Süreklilik sorumlusu | Analiz ve planları onaylar; plan, çağrı listesi, tatbikat, kesinti ve bulguları yönetir. |
| Yönetici | Hepsi + kullanıcılar, ayarlar, bağlantı testleri. |

## Kurulum

Dayanak tek bir Ubuntu Server 24.04 LTS sunucusuna tek betikle kurulur.

### Gereksinimler

| | En az | Önerilen |
|---|---|---|
| İşletim sistemi | Ubuntu Server 24.04 LTS (64 bit) | Aynı, güncel |
| İşlemci / bellek | 1 vCPU / 1 GB | 2 vCPU / 2 GB |
| Disk | 10 GB | 20 GB |
| Ağ | İnternet (yalnızca paket kurulumu için) | Sabit IP ya da DNS kaydı |
| Erişim | `sudo` yetkili kullanıcı | SSH anahtarıyla giriş |

Nginx, PHP-FPM 8.3 ve MariaDB Ubuntu'nun resmî depolarından kurulur.

> Kesintide çağrı listesine ve planlara ulaşabilmek için basılı çıktıları güncel tutun ya da Dayanak'ı korunan sistemlerden ayrı bir yerde çalıştırın. Planı tutan sunucu, planın kurtaracağı veri merkezinde durmamalı.

### 1. Sunucuyu hazırlayın

```bash
sudo apt-get update && sudo apt-get -y upgrade && sudo reboot
```

VirtualBox'ta NAT kullanıyorsanız makine kapalıyken port yönlendirmesi ekleyin; Dayanak `https://localhost:8443` adresinden açılır:

```powershell
VBoxManage modifyvm "Dayanak-Server" --natpf1 "https,tcp,127.0.0.1,8443,,443"
```

### 2. Dayanak'ı kurun

```bash
sudo apt-get install -y git
git clone https://github.com/CodeByPinar/dayanak.git
cd dayanak
sudo ./deploy/install.sh --domain dayanak.kurum.local --admin-email ben@kurum.local --admin-name "Ad Soyad"
```

| Seçenek | Açıklama |
|---|---|
| `--domain AD` | Kullanıcıların tarayıcıya yazacağı ad. DNS kaydı yoksa IP adresi de olur |
| `--admin-email E` | İlk yöneticinin e-postası (yalnızca ilk kurulumda) |
| `--admin-name "AD"` | İlk yöneticinin adı |
| `--demo` | Yönetici yerine hayali "Örnek Gıda Dağıtım A.Ş." verisini yükler ([aşağıda](#demo)) |
| `--no-tls` | Sertifika üretmez, yalnızca HTTP. Önünde TLS sonlandıran bir yük dengeleyici varsa |
| `--no-firewall` | UFW'ye dokunmaz |

Betik şunları yapar:

1. Paketleri kurar, `dayanak` sistem kullanıcısını açar, kodu `root` sahipliğinde `/opt/dayanak`'a kopyalar.
2. Biri migration, biri uygulama için iki veritabanı hesabı açar; parolaları `/etc/dayanak/config.php` dosyasına (`root:dayanak`, 640) yazar. Uygulama hesabının `TRIGGER`, `DROP`, `ALTER` yetkisi yoktur.
3. Tabloları ve koruma tetikleyicilerini kurar.
4. Ayrı bir PHP-FPM havuzu ve Nginx sitesi açar; yalnızca `public/` yayınlanır. Kendinden imzalı sertifika üretir.
5. İki zamanlayıcı kurar: gece yedeği (03:15) ve günlük hatırlatma e-postası (06:30).
6. İlk yöneticiyi açar ve geçici parolasını ekrana **bir kez** yazar.

Betik tekrar çalıştırılabilir: verilere ve `config.php` dosyasına dokunmaz, kodu günceller ve bekleyen migration'ları uygular.

### 3. İlk giriş

1. DNS kaydı yoksa kendi bilgisayarınızın `hosts` dosyasına `192.168.1.50  dayanak.kurum.local` satırını ekleyin.
2. `https://dayanak.kurum.local` adresini açın. Sertifika kendinden imzalı olduğu için tarayıcı uyarı verir.
3. Yönetici ilk girişte kurulum sihirbazına gider: kurum adı, hatırlatma günleri (varsayılan 14, 7, 1) ve iki aşamalı doğrulamanın zorunlu olup olmayacağı. Gözden geçirme, tatbikat ve geri dönüş denemesi aralıkları (varsayılan 12 ay) ile çağrı listesinin doğrulama aralığı (180 gün) **Ayarlar**'dadır.
4. Sağ üstten geçici parolanızı değiştirin ve iki aşamalı doğrulamayı (TOTP) açın.
5. **Kullanıcılar**'dan süreç sahiplerini ekleyin, sonra **Süreçler → Süreç ekle**.

Gerçek sertifika için `/etc/ssl/dayanak/dayanak.crt` ve `dayanak.key` dosyalarını kurumunuzun sertifikasıyla değiştirip `sudo systemctl reload nginx` çalıştırın.

### Demo

```bash
sudo ./deploy/install.sh --domain dayanak.local --demo
```

Hayali "Örnek Gıda Dağıtım A.Ş." yüklenir: 10 süreç (sekizinin analizi onaylı), 14 kaynak, 4 plan (ikisi onaylı), 12 kişilik çağrı listesi, biri tamamlanmış üç tatbikat, kapanmış bir internet kesintisi ve 6 bulgu. Kurtarma süresi yetmeyen sistem, yedeği olmayan tedarikçi ve tatbik edilmemiş plan gibi açıklar bilerek bırakıldı.

| Demo kullanıcısı | Rol |
|---|---|
| `selin.celik@ornek.local` | Yönetici |
| `zeynep.arslan@ornek.local` | Süreklilik sorumlusu |
| `mehmet.kaya@ornek.local` | Süreç sahibi (Satış) |
| `ayse.demir@ornek.local` | Süreç sahibi (Muhasebe) |
| `can.yildiz@ornek.local` | Süreç sahibi (Lojistik) |
| `ic.denetim@ornek.local` | Denetçi |

Parola kurulumda rastgele üretilir ve ekrana yazılır. Demo verisi boş olmayan veritabanına yüklenmez.

### Güncelleme

```bash
sudo systemctl start dayanak-backup.service      # önce yedek
cd ~/dayanak && git pull
sudo ./deploy/install.sh --domain dayanak.kurum.local
```

### Dizinler

| Yol | İçerik | Sahip / izin |
|---|---|---|
| `/opt/dayanak` | Kod | `root`, uygulama yazamaz |
| `/etc/dayanak/config.php` | Veritabanı parolaları, bağlantı ayarları | `root:dayanak` 640 |
| `/var/lib/dayanak` | Oturumlar | `dayanak` 750 |
| `/var/backups/dayanak` | Gece yedekleri (14 gün) | `root` 700 |

### Yedek ve geri dönüş

Her gece veritabanı tetikleyicileriyle birlikte yedeklenir ve `SHA256SUMS` üretilir.

```bash
cd /var/backups/dayanak/YYYYMMDD-HHMMSS
sha256sum -c SHA256SUMS
gunzip -c dayanak.sql.gz | sudo mariadb dayanak
```

Yedekler kişi adları ve telefon numaraları içerir; sunucu dışına şifreli olarak kopyalayın.

### Sorun giderme

| Belirti | Çözüm |
|---|---|
| Betik `Could not get lock` diyor | Ubuntu arka planda güncelleme yapıyor; birkaç dakika sonra yeniden çalıştırın |
| `502 Bad Gateway` | `sudo systemctl status php8.3-fpm` |
| Girişten sonra yine giriş sayfası | HTTPS ile açın; `--no-tls` kurulumda `secure_cookies` değerini `false` yapın |
| Dizin kullanıcısı giremiyor | **Bağlantılar → Bağlantıyı dene**; `journalctl -u php8.3-fpm` |
| E-posta gitmiyor | **Bağlantılar → Kendime deneme e-postası gönder**; hata metni "Son e-postalar" tablosunda görünür |
| Yönetici parolası unutuldu | `sudo -u dayanak php /opt/dayanak/bin/create-user.php yeni@kurum.local "Ad Soyad" admin` ile yeni yönetici açıp eskisini sıfırlayın |

## Bağlantılar: Active Directory, e-posta

Ayarlar `/etc/dayanak/config.php` dosyasındadır; parolalar veritabanına yazılmaz. Durumu **Bağlantılar** sayfasında görürsünüz.

### Active Directory / LDAP

Kurum parolasıyla giriş için. Rol, kullanıcının gruplarından verilir.

```php
'ldap' => [
    'enabled'       => true,
    'uri'           => 'ldaps://dc1.kurum.local',   // ldaps:// ya da starttls => true zorunlu
    'base_dn'       => 'DC=kurum,DC=local',
    'bind_dn'       => 'CN=svc-dayanak,OU=Servis,DC=kurum,DC=local',
    'bind_password' => '...',
    'role_map'      => [
        'CN=Dayanak-Yonetici,OU=Gruplar,DC=kurum,DC=local' => 'admin',
        'CN=Dayanak-Sorumlu,OU=Gruplar,DC=kurum,DC=local'  => 'editor',
        'CN=Dayanak-Denetci,OU=Gruplar,DC=kurum,DC=local'  => 'viewer',
    ],
],
```

- Servis hesabının yalnızca okuma yetkisi olması yeterlidir.
- Birden çok gruba üye olana en yüksek rol verilir.
- Hiçbir role eşlenmeyen dizin kullanıcısı, hesabı daha önce açılmışsa süreç sahibi olarak girer; hesabı yoksa giremez.
- Yerel hesaplar her zaman yerel parolayla girer; dizine ulaşılamazsa yönetici hesabı çalışır.

### E-posta (SMTP)

```php
'mail' => [
    'transport'  => 'smtp',          // smtp | log (yalnızca kayda yazar) | off
    'host'       => 'smtp.kurum.local',
    'port'       => 587,
    'encryption' => 'starttls',      // starttls | tls (465) | none
    'username'   => 'dayanak@kurum.local',
    'password'   => '...',
    'from'       => 'dayanak@kurum.local',
    'from_name'  => 'Dayanak',
],
'base_url' => 'https://dayanak.kurum.local',   // e-postadaki bağlantılar için
```

Giden e-postalar: günlük hatırlatma özeti ve yeni kullanıcıya parola belirleme bağlantısı. Parola hiçbir zaman e-postayla gitmez.

## Testler

Testler gerçek bir MariaDB veritabanında çalışır:

```sql
CREATE DATABASE dayanak_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'dayanak_test_migrate'@'127.0.0.1' IDENTIFIED BY 'migrate-test-pass';
GRANT CREATE, ALTER, DROP, INDEX, REFERENCES, TRIGGER, SELECT, INSERT, UPDATE, DELETE ON dayanak_test.* TO 'dayanak_test_migrate'@'127.0.0.1';
CREATE USER 'dayanak_test_app'@'127.0.0.1' IDENTIFIED BY 'app-test-pass';
GRANT SELECT, INSERT, UPDATE, DELETE ON dayanak_test.* TO 'dayanak_test_app'@'127.0.0.1';
```

```bash
DAYANAK_CONFIG=tests/config.test.php php tests/run.php
```

125 test: etki analizi ve onay kuralları, açıkların hesaplanması ve düzeltilince kaybolması, plan sürümleri, çağrı ağacında döngü, tatbikat ve kesinti akışı, bulgular, veritabanı kuralları (kendi analizini ya da planını onaylayamama, onaylı kaydın değişmemesi, zaman çizelgesinin silinmemesi), sahte dizinle giriş, demo verisi, tüm sayfaların açılması ve rol yetkileri. GitHub Actions her push'ta testleri çalıştırır ve kurulum betiğini temiz bir Ubuntu 24.04'te dener.

<details>
<summary>Klasörler</summary>

```
bin/         migrate, create-user, seed-demo, daily
database/    migration'lar (tablolar, tetikleyiciler)
deploy/      install.sh, backup.sh, nginx, php-fpm, systemd
docs/        ekran görüntüleri ve kullanım kılavuzu (PDF)
public/      index.php ve statik dosyalar
src/         alan sınıfları, LDAP, SMTP ve route'lar
templates/   sayfa şablonları
tests/       entegrasyon testleri
```
</details>

## Güvenlik

- Uygulama hesabı veritabanında yalnızca SELECT/INSERT/UPDATE/DELETE yapabilir. İş kuralları tetikleyicilerdedir.
- LDAP bağlantısı yalnızca `ldaps://` ya da StartTLS ile kurulur; boş parolayla bağlanma reddedilir, kullanıcı adı filtreye kaçışlanarak girer.
- Davet bağlantıları tek kullanımlık ve sürelidir; veritabanında yalnızca özetleri tutulur.
- Sıkı CSP (satır içi script ve stil yok), CSRF koruması, HSTS, `X-Frame-Options: DENY`.
- Parolalar `password_hash` ile saklanır, giriş denemeleri sınırlanır, iki aşamalı doğrulama zorunlu tutulabilir.
- Denetim izi değiştirilemez ve silinemez.

## Sınırlar

- Kurtarmayı kendisi yapmaz; neyin, ne kadar sürede, kim tarafından yapılacağını tutar.
- Sistemlerin kurtarma süreleri ve yedek aralıkları elle girilir; yedekleme yazılımından okunmaz.
- Risk değerlendirmesi yoktur; risk kaydı için [Beyan](https://github.com/CodeByPinar/beyan) kullanılabilir.
- Tek kurum içindir; çok kiracılı değildir.

## Lisans

MIT. Bkz. [LICENSE](LICENSE).
