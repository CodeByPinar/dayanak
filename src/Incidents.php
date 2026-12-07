<?php
declare(strict_types=1);

namespace Dayanak;

/**
 * Gerçek kesintiler. Kesinti açılır, etkilenen süreçler ve devreye alınan
 * planlar eklenir, zaman çizelgesine not düşülür. Kapatmak için bitiş zamanı,
 * tüm süreçlerin geri geldiği zaman ve sonradan değerlendirme gerekir.
 * Kapanan kayıt ve zaman çizelgesi değişmez.
 */
final class Incidents
{
    public static function byCode(string $code): ?array
    {
        return Db::one('SELECT i.*, u.name AS creator_name FROM incidents i LEFT JOIN users u ON u.id = i.created_by WHERE i.code = ?', [$code]);
    }

    public static function all(): array
    {
        return Db::all("SELECT i.*,
                               (SELECT COUNT(*) FROM incident_processes ip WHERE ip.incident_id = i.id) AS process_n,
                               (SELECT COUNT(*) FROM incident_processes ip JOIN processes p ON p.id = ip.process_id
                                 WHERE ip.incident_id = i.id AND p.rto_hours IS NOT NULL
                                   AND TIMESTAMPDIFF(MINUTE, ip.down_at, COALESCE(ip.restored_at, NOW())) > p.rto_hours * 60) AS rto_miss_n,
                               (SELECT COUNT(*) FROM findings f WHERE f.incident_id = i.id) AS finding_n
                          FROM incidents i ORDER BY i.status = 'open' DESC, i.started_at DESC");
    }

    public static function open(): array
    {
        return Db::all("SELECT * FROM incidents WHERE status = 'open' ORDER BY started_at");
    }

    /** Etkilenen süreçler, hedefleri ve gerçekleşen kesinti süresi. */
    public static function processes(int $id): array
    {
        return Db::all('SELECT ip.*, p.name, p.rto_hours, p.mtpd_hours, p.workaround FROM incident_processes ip JOIN processes p ON p.id = ip.process_id
                         WHERE ip.incident_id = ? ORDER BY p.rto_hours IS NULL, p.rto_hours, p.name', [$id]);
    }

    public static function plans(int $id): array
    {
        return Db::all('SELECT ip.activated_at, p.* FROM incident_plans ip JOIN plans p ON p.id = ip.plan_id WHERE ip.incident_id = ? ORDER BY ip.activated_at', [$id]);
    }

    public static function events(int $id): array
    {
        return Db::all('SELECT e.*, u.name AS user_name FROM incident_events e LEFT JOIN users u ON u.id = e.user_id
                         WHERE e.incident_id = ? ORDER BY e.at, e.id', [$id]);
    }

    public static function declare(array $in): string
    {
        $title = trim((string) ($in['title'] ?? ''));
        $scenario = (string) ($in['scenario'] ?? '');
        if ($title === '' || !isset(Dayanak::SCENARIOS[$scenario])) {
            throw new \DomainException('Kesintiye bir ad verin ve türünü seçin.');
        }
        $started = datetime_or_null($in['started_at'] ?? '') ?? date('Y-m-d H:i:s');
        $severity = (string) ($in['severity'] ?? 'major');
        $code = Seq::next('KSN');
        Db::tx(static function () use ($code, $title, $scenario, $severity, $started, $in) {
            $id = Db::insert('INSERT INTO incidents (code, title, scenario, severity, started_at, description, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$code, mb_substr($title, 0, 200), $scenario, isset(Dayanak::SEVERITIES[$severity]) ? $severity : 'major', $started,
                 str_or_null($in['description'] ?? null, 4000), Auth::id()]);
            self::event($id, 'Kesinti kaydı açıldı: ' . mb_substr($title, 0, 200), $started);
            foreach (id_list($in['processes'] ?? []) as $pid) {
                self::addProcess($id, $pid, $started);
            }
            Audit::log('incident.open', 'incident', $code, ['title' => $title, 'severity' => $severity]);
        });
        return $code;
    }

    public static function event(int $id, string $note, ?string $at = null): void
    {
        $note = trim($note);
        if ($note === '') {
            throw new \DomainException('Notu yazın.');
        }
        $at ??= date('Y-m-d H:i:s');
        if ($at > date('Y-m-d H:i:s', time() + 300)) {
            throw new \DomainException('Not zamanı ileride olamaz.');
        }
        Db::insert('INSERT INTO incident_events (incident_id, at, note, user_id) VALUES (?, ?, ?, ?)', [$id, $at, mb_substr($note, 0, 2000), Auth::id()]);
    }

    public static function addProcess(int $id, int $processId, ?string $downAt): void
    {
        $p = Db::one('SELECT name, rto_hours FROM processes WHERE id = ?', [$processId]) ?? throw new \DomainException('Süreç seçin.');
        $downAt ??= date('Y-m-d H:i:s');
        Db::exec('INSERT INTO incident_processes (incident_id, process_id, down_at) VALUES (?, ?, ?)', [$id, $processId, $downAt]);
        self::event($id, "Etkilenen süreç: {$p['name']} (hedef: " . fmt_hours($p['rto_hours']) . ' içinde geri gelmeli)', $downAt);
    }

    public static function restore(int $id, int $processId, ?string $at): void
    {
        $at ??= date('Y-m-d H:i:s');
        $row = Db::one('SELECT ip.*, p.name, p.rto_hours FROM incident_processes ip JOIN processes p ON p.id = ip.process_id
                         WHERE ip.incident_id = ? AND ip.process_id = ?', [$id, $processId]) ?? throw new HttpError(404);
        Db::tx(static function () use ($id, $processId, $at, $row) {
            Db::exec('UPDATE incident_processes SET restored_at = ? WHERE incident_id = ? AND process_id = ?', [$at, $id, $processId]);
            $h = hours_between($row['down_at'], $at);
            $miss = $row['rto_hours'] !== null && $h > (float) $row['rto_hours'];
            self::event($id, "{$row['name']} yeniden çalışıyor. Kesinti " . fmt_hours($h) . ' sürdü' . ($miss ? ', hedef (' . fmt_hours($row['rto_hours']) . ') aşıldı.' : '.'), $at);
        });
    }

    public static function activatePlan(int $id, int $planId, ?string $at): void
    {
        $p = Db::one("SELECT code, title, status FROM plans WHERE id = ?", [$planId]) ?? throw new \DomainException('Plan seçin.');
        $at ??= date('Y-m-d H:i:s');
        Db::tx(static function () use ($id, $planId, $at, $p) {
            Db::exec('INSERT INTO incident_plans (incident_id, plan_id, activated_at) VALUES (?, ?, ?)', [$id, $planId, $at]);
            self::event($id, "Plan devreye alındı: {$p['code']} {$p['title']}" . ($p['status'] !== 'approved' ? ' (onaylı sürümü yok)' : ''), $at);
        });
    }

    public static function close(int $id, array $in): void
    {
        $inc = Db::one('SELECT * FROM incidents WHERE id = ?', [$id]) ?? throw new HttpError(404);
        $resolved = datetime_or_null($in['resolved_at'] ?? '');
        Db::tx(static function () use ($inc, $resolved, $in) {
            if ($resolved !== null) {
                self::event((int) $inc['id'], 'Kesinti sona erdi. Toplam ' . fmt_hours(hours_between($inc['started_at'], $resolved)) . '.', $resolved);
            }
            Db::exec("UPDATE incidents SET status = 'closed', resolved_at = ?, lessons = ? WHERE id = ?",
                [$resolved, str_or_null($in['lessons'] ?? null, 4000), $inc['id']]);
            Audit::log('incident.close', 'incident', $inc['code']);
        });
    }
}
