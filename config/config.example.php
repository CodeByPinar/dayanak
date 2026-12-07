<?php
// Dayanak yapılandırması.
// Sunucuda bu dosya /etc/dayanak/config.php olarak durur (depoda DEĞİL),
// sahibi root:dayanak, izinleri 640. Farklı bir yol için DAYANAK_CONFIG
// ortam değişkenini kullanın. install.sh bu dosyayı kendisi üretir.

return [
    // Uygulamanın kullandığı hesap: yalnızca SELECT/INSERT/UPDATE/DELETE.
    'db' => [
        'dsn'  => 'mysql:host=localhost;dbname=dayanak;charset=utf8mb4',
        'user' => 'dayanak_app',
        'pass' => 'DEGISTIR',
    ],

    // Yalnızca bin/migrate.php kullanır: tablo ve tetikleyici oluşturabilir.
    'db_migrate' => [
        'dsn'  => 'mysql:host=localhost;dbname=dayanak;charset=utf8mb4',
        'user' => 'dayanak_migrate',
        'pass' => 'DEGISTIR',
    ],

    // HTTPS arkasında true olmalı (oturum çerezi yalnızca HTTPS ile gider).
    'secure_cookies' => true,

    // Uygulamanın yazabildiği dizin: geçici dosyalar.
    'data_dir' => '/var/lib/dayanak',

    // E-postalardaki bağlantılar için uygulamanın adresi.
    'base_url' => 'https://dayanak.kurum.local',

    // E-posta (onay, tatbikat ve bulgu hatırlatmaları, parola belirleme bağlantısı).
    // transport: smtp | log (yalnızca günlüğe yazar) | off
    'mail' => [
        'transport'  => 'off',
        'host'       => 'smtp.kurum.local',
        'port'       => 587,
        'encryption' => 'starttls',      // starttls | tls (465) | none
        'username'   => '',
        'password'   => '',
        'from'       => 'dayanak@kurum.local',
        'from_name'  => 'Dayanak',
        'verify_peer'=> true,
    ],

    // Active Directory / LDAP. Ayrıntı: src/Ldap.php başındaki açıklama.
    'ldap' => [
        'enabled'       => false,
        'uri'           => 'ldaps://dc1.kurum.local',
        'base_dn'       => 'DC=kurum,DC=local',
        'bind_dn'       => 'CN=svc-dayanak,OU=Servis,DC=kurum,DC=local',
        'bind_password' => '',
        'role_map'      => [
            // 'CN=Dayanak-Yonetici,OU=Gruplar,DC=kurum,DC=local' => 'admin',
            // 'CN=Dayanak-Sorumlu,OU=Gruplar,DC=kurum,DC=local'  => 'editor',
            // 'CN=Dayanak-Denetci,OU=Gruplar,DC=kurum,DC=local'  => 'viewer',
        ],
    ],

    // Hata ayrıntılarını ekrana bas. Üretimde false.
    'debug' => false,
];
