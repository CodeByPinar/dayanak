<?php
declare(strict_types=1);

namespace Dayanak;

/** Süreçlerin bağımlı olduğu kaynaklar: sistem, tedarikçi, kilit kişi, yer. */
final class Resources
{
    public static function get(int $id): ?array
    {
        return Db::one('SELECT * FROM resources WHERE id = ?', [$id]);
    }

    public static function all(?string $kind = null): array
    {
        $where = $kind !== null && isset(Dayanak::RESOURCE_KINDS[$kind]) ? 'WHERE r.kind = ' . Db::pdo()->quote($kind) : '';
        return Db::all("SELECT r.*,
                               (SELECT COUNT(*) FROM process_resources pr JOIN processes p ON p.id = pr.process_id AND p.is_active = 1
                                 WHERE pr.resource_id = r.id) AS process_n,
                               (SELECT MIN(p.rto_hours) FROM process_resources pr JOIN processes p ON p.id = pr.process_id AND p.is_active = 1
                                 WHERE pr.resource_id = r.id) AS min_rto,
                               (SELECT MIN(p.rpo_hours) FROM process_resources pr JOIN processes p ON p.id = pr.process_id AND p.is_active = 1
                                 WHERE pr.resource_id = r.id) AS min_rpo
                          FROM resources r $where
                         ORDER BY r.is_active DESC, FIELD(r.kind, 'system', 'supplier', 'person', 'site', 'other'), r.name");
    }

    /** Bu kaynağa bağlı süreçler (en kısa RTO önce). */
    public static function processes(int $id): array
    {
        return Db::all('SELECT p.*, pr.note FROM process_resources pr JOIN processes p ON p.id = pr.process_id
                         WHERE pr.resource_id = ? ORDER BY p.is_active DESC, p.rto_hours IS NULL, p.rto_hours, p.name', [$id]);
    }

    public static function save(?int $id, array $in): int
    {
        $kind = (string) ($in['kind'] ?? '');
        if (!isset(Dayanak::RESOURCE_KINDS[$kind])) {
            throw new \DomainException('Kaynağın türünü seçin.');
        }
        $name = trim((string) ($in['name'] ?? ''));
        if ($name === '') {
            throw new \DomainException('Kaynağın adını yazın.');
        }
        $isSystem = $kind === 'system';
        $row = [
            'kind'              => $kind,
            'name'              => mb_substr($name, 0, 160),
            'description'       => str_or_null($in['description'] ?? null, 1000),
            'contact'           => str_or_null($in['contact'] ?? null, 300),
            'recovery_hours'    => in_array($kind, ['system', 'supplier', 'site'], true) ? Dayanak::hours($in['recovery_hours'] ?? '', 'Kurtarma süresi') : null,
            'backup_hours'      => $isSystem ? Dayanak::hours($in['backup_hours'] ?? '', 'Yedekleme aralığı') : null,
            'restore_tested_on' => $isSystem ? date_or_null($in['restore_tested_on'] ?? '', 'Son geri dönüş denemesi') : null,
            'alternative'       => str_or_null($in['alternative'] ?? null, 500),
            'is_active'         => ($in['is_active'] ?? '1') === '0' ? 0 : 1,
        ];
        if ($row['restore_tested_on'] !== null && $row['restore_tested_on'] > date('Y-m-d')) {
            throw new \DomainException('Geri dönüş denemesinin tarihi ileride olamaz.');
        }
        if ($id === null) {
            $id = Db::insert('INSERT INTO resources (' . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')', array_values($row));
            Audit::log('resource.create', 'resource', (string) $id, ['kind' => $kind, 'name' => $row['name']]);
        } else {
            $old = self::get($id) ?? throw new HttpError(404);
            $set = implode(', ', array_map(static fn ($k) => "$k = ?", array_keys($row)));
            Db::exec("UPDATE resources SET $set WHERE id = ?", [...array_values($row), $id]);
            $changed = array_keys(array_filter($row, static fn ($v, $k) => (string) $v !== (string) ($old[$k] ?? ''), ARRAY_FILTER_USE_BOTH));
            Audit::log('resource.update', 'resource', (string) $id, ['changed' => $changed]);
        }
        return $id;
    }

    /** Seçim kutusu için: [tür etiketi => [id => ad]]. */
    public static function grouped(): array
    {
        $out = [];
        foreach (Db::all('SELECT id, kind, name FROM resources WHERE is_active = 1 ORDER BY name') as $r) {
            $out[Dayanak::RESOURCE_KINDS[$r['kind']][0]][(int) $r['id']] = $r['name'];
        }
        return $out;
    }
}
