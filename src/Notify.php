<?php
declare(strict_types=1);

namespace Dayanak;

/**
 * E-posta bildirimleri.
 *
 * Günlük iş (bin/daily.php) her kullanıcıya en çok bir özet gönderir. Bir kayıt
 * özete şu günlerde girer: son tarihine "reminder_days" ayarındaki gün sayısı
 * kaldığında (ör. 14, 7, 1) ve tarihi geçmişse her pazartesi.
 */
final class Notify
{
    public static function invite(array $user, string $token): string
    {
        $body = "Merhaba {$user['name']},\n\nDayanak'ta sizin için bir hesap açıldı. Parolanızı belirlemek için aşağıdaki bağlantıyı açın ("
            . Users::INVITE_DAYS . " gün geçerli, tek kullanımlık):\n\n" . self::url('/set-password/' . $token) . "\n\n"
            . "Bu e-postayı beklemiyorsanız bilgi işlem birimine haber verin.\n";
        return self::send('invite', $user, 'Dayanak hesabınız', $body);
    }

    /** Bugün hatırlatılacak mı? */
    public static function due(?string $date, ?string $today = null): bool
    {
        if (!$date) {
            return false;
        }
        $today ??= date('Y-m-d');
        $left = (int) (new \DateTimeImmutable($today))->diff(new \DateTimeImmutable($date))->format('%r%a');
        if ($left < 0) {
            return date('N', strtotime($today)) === '1';
        }
        $days = array_map('intval', array_filter(explode(',', setting('reminder_days', '14,7,1')), 'strlen'));
        return in_array($left, $days, true);
    }

    /** Kullanıcı başına hatırlatma satırları: [user id => [satır, ...]]. */
    public static function digestLines(?string $today = null): array
    {
        $lines = [];
        $add = static function (?int $uid, string $line) use (&$lines): void {
            if ($uid) {
                $lines[$uid][] = $line;
            }
        };
        $left = static function (string $date) use ($today): string {
            $n = (int) (new \DateTimeImmutable($today ?? date('Y-m-d')))->diff(new \DateTimeImmutable($date))->format('%r%a');
            return $n < 0 ? (-$n) . ' gün gecikti' : ($n === 0 ? 'bugün' : "$n gün kaldı");
        };
        foreach (Db::all("SELECT id, name, owner_user_id, review_due FROM processes WHERE status = 'approved' AND is_active = 1") as $p) {
            if (self::due($p['review_due'], $today)) {
                $add((int) $p['owner_user_id'], "İş etki analizini gözden geçirin: {$p['name']} (" . fmt_date($p['review_due']) . ', ' . $left($p['review_due']) . ")\n  " . self::url('/processes/' . $p['id']));
            }
        }
        foreach (Db::all("SELECT id, code, title, owner_user_id, review_due FROM plans WHERE status = 'approved'") as $p) {
            if (self::due($p['review_due'], $today)) {
                $add((int) $p['owner_user_id'], "Planı gözden geçirin: {$p['code']} {$p['title']} (" . fmt_date($p['review_due']) . ', ' . $left($p['review_due']) . ")\n  " . self::url('/plans/' . $p['code']));
            }
        }
        foreach (Db::all("SELECT code, title, owner_user_id, due_on FROM findings WHERE status = 'open' AND due_on IS NOT NULL") as $f) {
            if (self::due($f['due_on'], $today)) {
                $add((int) $f['owner_user_id'], "Bulgu: {$f['code']} {$f['title']} (son tarih " . fmt_date($f['due_on']) . ', ' . $left($f['due_on']) . ")\n  " . self::url('/findings/' . $f['code']));
            }
        }
        $editors = array_map('intval', array_column(Db::all("SELECT id FROM users WHERE role IN ('admin', 'editor') AND is_active = 1"), 'id'));
        foreach (Db::all("SELECT e.code, e.title, e.planned_on, p.owner_user_id FROM exercises e LEFT JOIN plans p ON p.id = e.plan_id WHERE e.status = 'planned'") as $e) {
            if (self::due($e['planned_on'], $today)) {
                $line = "Tatbikat: {$e['code']} {$e['title']} (" . fmt_date($e['planned_on']) . ', ' . $left($e['planned_on']) . ")\n  " . self::url('/exercises/' . $e['code']);
                foreach (array_unique(array_filter([...$editors, (int) $e['owner_user_id']])) as $uid) {
                    $add($uid, $line);
                }
            }
        }
        return $lines;
    }

    /** Günlük özetleri gönderir. Dönüş: ['sent','failed','skipped']. */
    public static function reminders(): array
    {
        $out = ['sent' => 0, 'failed' => 0, 'skipped' => 0];
        foreach (self::digestLines() as $uid => $lines) {
            $u = Db::one('SELECT id, name, email FROM users WHERE id = ? AND is_active = 1', [$uid]);
            if ($u === null || Db::value("SELECT 1 FROM mail_log WHERE kind = 'digest' AND user_id = ? AND sent_on = CURDATE()", [$uid])) {
                continue;
            }
            $body = "Merhaba {$u['name']},\n\nİş sürekliliği tarafında sizi bekleyenler:\n\n- " . implode("\n- ", $lines) . "\n";
            $out[self::send('digest', $u, 'Dayanak: ' . count($lines) . ' hatırlatma', $body)]++;
        }
        return $out;
    }

    /** Gönderir ve kaydeder. Dönüş: sent | failed | skipped. */
    private static function send(string $kind, array $user, string $subject, string $body): string
    {
        $body .= "\n--\nDayanak · " . setting('org_name') . "\nBu ileti otomatik gönderildi.\n";
        $status = 'sent';
        $err = null;
        if (Mailer::transport() === 'off') {
            $status = 'skipped';
        } else {
            try {
                Mailer::send($user['email'], $subject, $body);
            } catch (\Throwable $e) {
                $status = 'failed';
                $err = mb_substr($e->getMessage(), 0, 500);
                error_log('[dayanak] e-posta gönderilemedi: ' . $e->getMessage());
            }
        }
        Db::insert('INSERT INTO mail_log (kind, recipient, user_id, subject, status, error, sent_on) VALUES (?, ?, ?, ?, ?, ?, CURDATE())',
            [$kind, $user['email'], $user['id'] ?? null, mb_substr($subject, 0, 255), $status, $err]);
        return $status;
    }

    public static function url(string $path): string
    {
        $base = rtrim((string) Config::get('base_url', ''), '/');
        return ($base !== '' ? $base : 'https://' . (gethostname() ?: 'localhost')) . $path;
    }
}
