<?php
declare(strict_types=1);

const DAYANAK_VERSION = '0.1.0';
const DAYANAK_ROOT = __DIR__ . '/..';

spl_autoload_register(static function (string $class): void {
    // Aynı dosyada duran yardımcı sınıflar.
    static $shared = ['Directory' => 'Ldap', 'LdapDirectory' => 'Ldap', 'FakeDirectory' => 'Ldap', 'Smtp' => 'Mailer'];
    if (str_starts_with($class, 'Dayanak\\')) {
        $name = substr($class, strlen('Dayanak\\'));
        $file = __DIR__ . '/' . str_replace('\\', '/', $shared[$name] ?? $name) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require __DIR__ . '/helpers.php';

date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');

\Dayanak\Config::load();
