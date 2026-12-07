<?php
declare(strict_types=1);

namespace Dayanak;

/**
 * Active Directory / LDAP ile oturum açma.
 *
 *   'ldap' => [
 *       'enabled'       => true,                          // dizinle oturum açma
 *       'uri'           => 'ldaps://dc1.kurum.local',     // birden çok: boşlukla ayır
 *       'starttls'      => false,                         // ldap:// + StartTLS için true
 *       'ca_file'       => '/etc/ssl/certs/kurum-ca.pem', // boşsa sistem deposu
 *       'base_dn'       => 'DC=kurum,DC=local',
 *       'bind_dn'       => 'CN=svc-dayanak,OU=Servis,DC=kurum,DC=local',
 *       'bind_password' => '...',
 *       'user_filter'   => '(&(objectClass=user)(|(sAMAccountName={u})(userPrincipalName={u})(mail={u})))',
 *       'role_map'      => [                              // grup DN → rol; en yetkili kazanır
 *           'CN=Dayanak-Yonetici,OU=Gruplar,DC=kurum,DC=local' => 'admin',
 *           'CN=Dayanak-Sorumlu,OU=Gruplar,DC=kurum,DC=local'  => 'editor',
 *           'CN=Dayanak-Denetci,OU=Gruplar,DC=kurum,DC=local'  => 'viewer',
 *       ],
 *   ],
 *
 * Kurallar:
 *  - Boş parola ile bağlanma reddedilir (LDAP'ta anonim bağlanma "başarılı" sayılır).
 *  - Filtreye giren kullanıcı adı ldap_escape ile kaçırılır.
 *  - Parolalar düz metin gitmez: ldaps:// ya da StartTLS zorunlu.
 *  - Grubu role eşlenmeyen kullanıcı, hesabı daha önce açılmışsa "süreç sahibi"
 *    rolüyle girer; hesabı yoksa giremez.
 *  - Yerel hesaplar her zaman yerel parola ile girer: dizin erişilemezse yönetici hesabı çalışır.
 *  - Grup üyelikleri doğrudan üyeliktir (memberOf); iç içe gruplar açılmaz.
 */
interface Directory
{
    /** Kimlik doğrular. Başarılıysa ['dn','email','name','groups'=>string[]], değilse null. */
    public function authenticate(string $username, string $password): ?array;

    /** Servis hesabıyla bağlanıp bağlanamadığını sınar. */
    public function probe(): array;

}

final class Ldap
{
    private const RANK = ['owner' => 1, 'viewer' => 2, 'editor' => 3, 'admin' => 4];

    private static ?Directory $directory = null;

    public static function enabled(): bool
    {
        return (bool) Config::get('ldap.enabled', false);
    }

    /** Testler sahte dizin verebilir. */
    public static function use(?Directory $d): void
    {
        self::$directory = $d;
    }

    public static function directory(): Directory
    {
        return self::$directory ??= new LdapDirectory((array) Config::get('ldap', []));
    }

    public static function roleFor(array $groups): ?string
    {
        $map = [];
        foreach ((array) Config::get('ldap.role_map', []) as $dn => $role) {
            if (isset(self::RANK[$role])) {
                $map[self::normDn((string) $dn)] = $role;
            }
        }
        $best = null;
        foreach ($groups as $g) {
            $role = $map[self::normDn((string) $g)] ?? null;
            if ($role !== null && ($best === null || self::RANK[$role] > self::RANK[$best])) {
                $best = $role;
            }
        }
        return $best;
    }

    public static function normDn(string $dn): string
    {
        return mb_strtolower(preg_replace('/\s*,\s*/', ',', trim($dn)));
    }

    /** DN'den ilk CN: "CN=Muhasebe-Okuma,OU=Gruplar,..." → "Muhasebe-Okuma". */
    public static function cn(string $dn): string
    {
        return preg_match('/^\s*CN=((?:\\\\,|[^,])+)/i', $dn, $m) ? str_replace('\\,', ',', $m[1]) : $dn;
    }

    /** Dizinden doğrula, kullanıcıyı oluştur ya da eşitle. Dönüş: users satırı ya da null. */
    public static function login(string $username, string $password): ?array
    {
        if (!self::enabled() || $password === '' || trim($username) === '') {
            return null;
        }
        $entry = self::directory()->authenticate(trim($username), $password);
        if ($entry === null) {
            return null;
        }
        $email = Dayanak::norm((string) ($entry['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Audit::log('ldap.denied', 'user', $username, 'Dizin kaydında geçerli e-posta yok');
            return null;
        }
        $role = self::roleFor((array) ($entry['groups'] ?? []));
        $name = mb_substr(trim((string) ($entry['name'] ?? '')) ?: $email, 0, 120);
        $dn = mb_substr((string) ($entry['dn'] ?? ''), 0, 500);
        $user = Db::one('SELECT * FROM users WHERE email = ?', [$email]);
        if ($user !== null && $user['auth_source'] !== 'ldap') {
            Audit::log('ldap.denied', 'user', (string) $user['id'], 'Aynı e-postalı yerel hesap var');
            return null;
        }
        if ($user === null) {
            if ($role === null) {
                Audit::log('ldap.denied', 'user', $email, 'Hiçbir grup role eşlenmedi ve hesabı yok');
                return null;
            }
            $id = Db::insert("INSERT INTO users (email, name, password_hash, role, auth_source, ldap_dn) VALUES (?, ?, ?, ?, 'ldap', ?)",
                [$email, $name, password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), $role, $dn]);
            Audit::log('ldap.provision', 'user', (string) $id, "$email → $role");
        } else {
            if ((int) $user['is_active'] !== 1) {
                return null;
            }
            $id = (int) $user['id'];
            // Grubu yoksa rol "süreç sahibi"ne iner (elle açılmış hesap).
            $role ??= 'owner';
            if ($user['role'] !== $role || $user['name'] !== $name || (string) $user['ldap_dn'] !== $dn) {
                Db::exec('UPDATE users SET role = ?, name = ?, ldap_dn = ? WHERE id = ?', [$role, $name, $dn, $id]);
                if ($user['role'] !== $role) {
                    Audit::log('ldap.role_sync', 'user', (string) $id, "{$user['role']} → $role");
                }
            }
        }
        return Db::one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function status(): array
    {
        return [
            'enabled'   => self::enabled(),
            'extension' => extension_loaded('ldap'),
            'uri'       => (string) Config::get('ldap.uri', ''),
            'base_dn'   => (string) Config::get('ldap.base_dn', ''),
            'role_map'  => (array) Config::get('ldap.role_map', []),
            'users'     => (int) Db::value("SELECT COUNT(*) FROM users WHERE auth_source = 'ldap'"),
        ];
    }
}

/** ext-ldap ile gerçek dizin. */
final class LdapDirectory implements Directory
{
    public function __construct(private array $cfg)
    {
    }

    /** @return \LDAP\Connection */
    private function connect()
    {
        if (!extension_loaded('ldap')) {
            throw new \RuntimeException('PHP ldap eklentisi kurulu değil (php8.3-ldap).');
        }
        $uri = trim((string) ($this->cfg['uri'] ?? ''));
        if ($uri === '') {
            throw new \RuntimeException('ldap.uri tanımlı değil.');
        }
        $starttls = (bool) ($this->cfg['starttls'] ?? false);
        if (!str_starts_with($uri, 'ldaps://') && !$starttls) {
            throw new \RuntimeException('Parolalar düz metin gönderilmez: ldaps:// kullanın ya da starttls açın.');
        }
        if (!empty($this->cfg['ca_file'])) {
            ldap_set_option(null, LDAP_OPT_X_TLS_CACERTFILE, (string) $this->cfg['ca_file']);
        }
        ldap_set_option(null, LDAP_OPT_X_TLS_REQUIRE_CERT, LDAP_OPT_X_TLS_DEMAND);
        $c = @ldap_connect($uri);
        if ($c === false) {
            throw new \RuntimeException('Geçersiz LDAP adresi.');
        }
        ldap_set_option($c, LDAP_OPT_PROTOCOL_VERSION, 3);
        ldap_set_option($c, LDAP_OPT_REFERRALS, 0);
        ldap_set_option($c, LDAP_OPT_NETWORK_TIMEOUT, (int) ($this->cfg['timeout'] ?? 5));
        if ($starttls && !str_starts_with($uri, 'ldaps://') && !@ldap_start_tls($c)) {
            throw new \RuntimeException('StartTLS başarısız: ' . ldap_error($c));
        }
        return $c;
    }

    private function serviceBind($c): void
    {
        $dn = (string) ($this->cfg['bind_dn'] ?? '');
        $pw = (string) ($this->cfg['bind_password'] ?? '');
        if ($dn === '' || $pw === '') {
            throw new \RuntimeException('Servis hesabı (bind_dn / bind_password) tanımlı değil.');
        }
        if (!@ldap_bind($c, $dn, $pw)) {
            throw new \RuntimeException('Servis hesabı bağlanamadı: ' . ldap_error($c));
        }
    }

    public function authenticate(string $username, string $password): ?array
    {
        if ($password === '') {
            return null;
        }
        $c = $this->connect();
        try {
            $this->serviceBind($c);
            $base = (string) ($this->cfg['base_dn'] ?? '');
            $tpl = (string) ($this->cfg['user_filter'] ?? '(&(objectClass=user)(|(sAMAccountName={u})(userPrincipalName={u})(mail={u})))');
            $filter = str_replace('{u}', ldap_escape($username, '', LDAP_ESCAPE_FILTER), $tpl);
            $sr = @ldap_search($c, $base, $filter, ['mail', 'displayName', 'memberOf'], 0, 2);
            if ($sr === false) {
                throw new \RuntimeException('Dizin araması başarısız: ' . ldap_error($c));
            }
            $entries = ldap_get_entries($c, $sr);
            if (($entries['count'] ?? 0) !== 1) {
                return null;
            }
            $e = $entries[0];
            $dn = (string) $e['dn'];
            if (!@ldap_bind($c, $dn, $password)) {
                return null;
            }
            $groups = [];
            for ($i = 0; $i < ($e['memberof']['count'] ?? 0); $i++) {
                $groups[] = (string) $e['memberof'][$i];
            }
            return ['dn' => $dn, 'email' => (string) ($e['mail'][0] ?? ''), 'name' => (string) ($e['displayname'][0] ?? ''), 'groups' => $groups];
        } finally {
            @ldap_unbind($c);
        }
    }

    public function probe(): array
    {
        $t = microtime(true);
        $c = $this->connect();
        try {
            $this->serviceBind($c);
            return ['ok' => true, 'ms' => (int) round((microtime(true) - $t) * 1000)];
        } finally {
            @ldap_unbind($c);
        }
    }

}

/** Testler ve demo için bellekte dizin. */
final class FakeDirectory implements Directory
{
    /** @param array<string, array> $users kullanıcı adı → ['password','dn','email','name','groups'] */
    public function __construct(private array $users, private bool $down = false)
    {
    }

    public function authenticate(string $username, string $password): ?array
    {
        if ($this->down) {
            throw new \RuntimeException('Dizine ulaşılamadı.');
        }
        $u = $this->users[mb_strtolower($username)] ?? null;
        if ($password === '' || $u === null || !hash_equals($u['password'], $password)) {
            return null;
        }
        unset($u['password']);
        return $u;
    }

    public function probe(): array
    {
        if ($this->down) {
            throw new \RuntimeException('Dizine ulaşılamadı.');
        }
        return ['ok' => true, 'ms' => 0];
    }
}
