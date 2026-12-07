<?php
declare(strict_types=1);

namespace Dayanak;

/**
 * Süreçler ve iş etki analizi (İEA).
 *
 * Akış: taslak → onay bekliyor → onaylı. Süreç sahibi kendi analizini doldurur
 * ve onaya gönderir; süreklilik sorumlusu onaylar. Sahibi kendi analizini
 * onaylayamaz (tetikleyici). Onaylı analiz değişmez; değiştirmek için yeniden
 * açılır ve onay tekrar alınır.
 */
final class Processes
{
    public static function get(int $id): ?array
    {
        return Db::one('SELECT p.*, u.name AS owner_name, a.name AS approver_name
                          FROM processes p LEFT JOIN users u ON u.id = p.owner_user_id LEFT JOIN users a ON a.id = p.approved_by
                         WHERE p.id = ?', [$id]);
    }

    /** Süreçler ve özet sütunları. */
    public static function all(bool $activeOnly = true): array
    {
        return Db::all('SELECT p.*, u.name AS owner_name,
                               (SELECT COUNT(*) FROM process_resources r WHERE r.process_id = p.id) AS resource_n,
                               (SELECT COUNT(*) FROM plan_processes pp JOIN plans pl ON pl.id = pp.plan_id AND pl.status = \'approved\'
                                 WHERE pp.process_id = p.id) AS plan_n
                          FROM processes p LEFT JOIN users u ON u.id = p.owner_user_id'
            . ($activeOnly ? ' WHERE p.is_active = 1' : '') . '
                         ORDER BY p.is_active DESC, p.rto_hours IS NULL, p.rto_hours, p.name');
    }

    /** Etki tablosu: [kategori][saat] => puan. */
    public static function impacts(int $id): array
    {
        $out = [];
        foreach (Db::all('SELECT category, horizon, score FROM process_impacts WHERE process_id = ?', [$id]) as $r) {
            $out[$r['category']][(int) $r['horizon']] = (int) $r['score'];
        }
        return $out;
    }

    /**
     * Kaydeder. $in: formdan gelen alanlar ve 'impact' => [kategori => [saat => puan]].
     * Dönüş: süreç kimliği.
     */
    public static function save(?int $id, array $in): int
    {
        $name = trim((string) ($in['name'] ?? ''));
        if ($name === '') {
            throw new \DomainException('Sürecin adını yazın.');
        }
        $old = $id ? (self::get($id) ?? throw new HttpError(404)) : null;
        if ($old && $old['status'] === 'approved') {
            throw new \DomainException('Onaylı analiz değiştirilemez. Önce yeniden açın; değişiklik yeniden onaydan geçer.');
        }
        $impact = self::cleanImpacts((array) ($in['impact'] ?? []));
        $row = [
            'name'          => mb_substr($name, 0, 160),
            'department'    => str_or_null($in['department'] ?? null, 120),
            'description'   => str_or_null($in['description'] ?? null, 2000),
            'owner_user_id' => id_or_null($in['owner_user_id'] ?? null),
            'mtpd_hours'    => Dayanak::hours($in['mtpd_hours'] ?? '', 'En uzun kabul edilebilir kesinti (MTPD)'),
            'rto_hours'     => Dayanak::hours($in['rto_hours'] ?? '', 'Kurtarma süresi hedefi (RTO)'),
            'rpo_hours'     => Dayanak::hours($in['rpo_hours'] ?? '', 'Kabul edilebilir veri kaybı (RPO)'),
            'mbco'          => str_or_null($in['mbco'] ?? null, 500),
            'min_staff'     => ctype_digit((string) ($in['min_staff'] ?? '')) ? min(9999, (int) $in['min_staff']) : null,
            'peak'          => str_or_null($in['peak'] ?? null, 300),
            'workaround'    => str_or_null($in['workaround'] ?? null, 2000),
        ];
        if ($old && !Auth::can('edit')) {
            $row['owner_user_id'] = $old['owner_user_id']; // süreç sahibi sahipliği devredemez
        }
        return Db::tx(static function () use ($id, $row, $impact, $old) {
            if ($id === null) {
                $id = Db::insert('INSERT INTO processes (' . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')', array_values($row));
                Audit::log('process.create', 'process', (string) $id, ['name' => $row['name']]);
            } else {
                $set = implode(', ', array_map(static fn ($k) => "$k = ?", array_keys($row)));
                Db::exec("UPDATE processes SET $set WHERE id = ?", [...array_values($row), $id]);
                $changed = array_keys(array_filter($row, static fn ($v, $k) => (string) $v !== (string) ($old[$k] ?? ''), ARRAY_FILTER_USE_BOTH));
                Audit::log('process.update', 'process', (string) $id, ['changed' => $changed]);
            }
            Db::exec('DELETE FROM process_impacts WHERE process_id = ?', [$id]);
            foreach ($impact as $cat => $byH) {
                foreach ($byH as $h => $score) {
                    Db::exec('INSERT INTO process_impacts (process_id, category, horizon, score) VALUES (?, ?, ?, ?)', [$id, $cat, $h, $score]);
                }
            }
            return $id;
        });
    }

    /** Etki puanlarını doğrular: 0–4 arası ve zamanla azalmaz. */
    public static function cleanImpacts(array $in): array
    {
        $out = [];
        foreach (Dayanak::IMPACTS as $cat => [$label]) {
            $prev = 0;
            foreach (array_keys(Dayanak::HORIZONS) as $h) {
                $v = (string) ($in[$cat][$h] ?? '');
                if ($v === '') {
                    continue;
                }
                if (!ctype_digit($v) || (int) $v > 4) {
                    throw new \DomainException("$label etkisi için geçersiz puan.");
                }
                if ((int) $v < $prev) {
                    throw new \DomainException("$label etkisi zaman geçtikçe azalamaz: " . Dayanak::HORIZONS[$h] . ' sonundaki puan öncekinden düşük.');
                }
                $prev = (int) $v;
                $out[$cat][$h] = (int) $v;
            }
        }
        return $out;
    }

    public static function submit(int $id): void
    {
        $p = self::get($id) ?? throw new HttpError(404);
        if ($p['status'] !== 'draft') {
            throw new \DomainException('Yalnızca taslak analiz onaya gönderilir.');
        }
        if (!self::impacts($id)) {
            throw new \DomainException('Onaya göndermeden önce etki tablosunu doldurun.');
        }
        Db::exec("UPDATE processes SET status = 'submitted' WHERE id = ?", [$id]);
        Audit::log('process.submit', 'process', (string) $id);
    }

    public static function approve(int $id, int $by): void
    {
        $p = self::get($id) ?? throw new HttpError(404);
        $months = max(1, (int) setting('review_months', '12'));
        Db::exec("UPDATE processes SET status = 'approved', approved_by = ?, review_due = CURDATE() + INTERVAL $months MONTH WHERE id = ?", [$by, $id]);
        Audit::log('process.approve', 'process', (string) $id, ['rto' => $p['rto_hours'], 'rpo' => $p['rpo_hours'], 'mtpd' => $p['mtpd_hours']]);
    }

    /** Taslağa döndürür (onay bekleyeni geri çekmek ya da onaylıyı değiştirmek için). */
    public static function reopen(int $id, string $reason): void
    {
        $p = self::get($id) ?? throw new HttpError(404);
        if ($p['status'] === 'draft') {
            return;
        }
        if ($p['status'] === 'approved' && trim($reason) === '') {
            throw new \DomainException('Onaylı analizi neden yeniden açtığınızı yazın.');
        }
        Db::exec("UPDATE processes SET status = 'draft' WHERE id = ?", [$id]);
        Audit::log('process.reopen', 'process', (string) $id, ['from' => $p['status'], 'reason' => mb_substr($reason, 0, 500)]);
    }

    public static function setActive(int $id, bool $active): void
    {
        Db::exec('UPDATE processes SET is_active = ? WHERE id = ?', [(int) $active, $id]);
        Audit::log($active ? 'process.activate' : 'process.deactivate', 'process', (string) $id);
    }

    // ------------------------------------------------------------ Bağımlılıklar
    public static function resources(int $id): array
    {
        return Db::all('SELECT r.*, pr.note FROM process_resources pr JOIN resources r ON r.id = pr.resource_id
                         WHERE pr.process_id = ? ORDER BY FIELD(r.kind, \'system\', \'supplier\', \'person\', \'site\', \'other\'), r.name', [$id]);
    }

    public static function link(int $processId, int $resourceId, ?string $note): void
    {
        if (!Db::value('SELECT 1 FROM resources WHERE id = ? AND is_active = 1', [$resourceId])) {
            throw new \DomainException('Kaynak seçin.');
        }
        Db::exec('INSERT INTO process_resources (process_id, resource_id, note) VALUES (?, ?, ?)
                  ON DUPLICATE KEY UPDATE note = VALUES(note)', [$processId, $resourceId, str_or_null($note, 300)]);
        Audit::log('process.link', 'process', (string) $processId, ['resource' => $resourceId]);
    }

    public static function unlink(int $processId, int $resourceId): void
    {
        Db::exec('DELETE FROM process_resources WHERE process_id = ? AND resource_id = ?', [$processId, $resourceId]);
        Audit::log('process.unlink', 'process', (string) $processId, ['resource' => $resourceId]);
    }
}
