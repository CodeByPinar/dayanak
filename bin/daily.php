<?php
declare(strict_types=1);

// Günlük iş (dayanak-daily.timer, her gün 06:30): gözden geçirme, bulgu ve
// tatbikat tarihleri için kullanıcı başına en çok bir hatırlatma e-postası.

require __DIR__ . '/../src/bootstrap.php';

use Dayanak\Notify;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$m = Notify::reminders();
echo "Hatırlatma: {$m['sent']} gönderildi, {$m['failed']} başarısız, {$m['skipped']} atlandı (e-posta kapalı).\n";
exit($m['failed'] ? 1 : 0);
