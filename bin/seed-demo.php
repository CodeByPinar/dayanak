<?php
declare(strict_types=1);

// Tanıtım verisi yükler (yalnızca boş kuruluma):
//   php bin/seed-demo.php [parola]
// Parola verilmezse rastgele üretilir ve ekrana yazılır.

require __DIR__ . '/../src/bootstrap.php';

use Dayanak\Demo;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$pass = $argv[1] ?? rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'Kx'), '=');
if (strlen($pass) < 12) {
    fwrite(STDERR, "Parola en az 12 karakter olmalı.\n");
    exit(2);
}
try {
    $r = Demo::run($pass);
} catch (\DomainException $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
echo "Tanıtım verisi yüklendi: {$r['processes']} süreç, {$r['resources']} kaynak, {$r['plans']} plan, {$r['contacts']} kişi, {$r['exercises']} tatbikat, {$r['incidents']} kesinti, {$r['findings']} bulgu.\n";
echo "Giriş (hepsinin parolası aynı):\n";
echo "  selin.celik@ornek.local    Yönetici\n";
echo "  zeynep.arslan@ornek.local  Süreklilik sorumlusu\n";
echo "  mehmet.kaya@ornek.local    Süreç sahibi (Satış)\n";
echo "  ayse.demir@ornek.local     Süreç sahibi (Muhasebe)\n";
echo "  can.yildiz@ornek.local     Süreç sahibi (Lojistik)\n";
echo "  ic.denetim@ornek.local     Denetçi (salt okunur)\n";
echo "Parola: $pass\n";
