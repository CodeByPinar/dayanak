<?php
declare(strict_types=1);

namespace Dayanak;

/** Tatbikat ve kesintilerden çıkan bulgular ve yapılacaklar. */
final class Findings
{
    public static function byCode(string $code): ?array
    {
        return Db::one('SELECT f.*, u.name AS owner_name, c.name AS closer_name, e.code AS exercise_code, e.title AS exercise_title,
                               i.code AS incident_code, i.title AS incident_title
                          FROM findings f LEFT JOIN users u ON u.id = f.owner_user_id LEFT JOIN users c ON c.id = f.closed_by
                          LEFT JOIN exercises e ON e.id = f.exercise_id LEFT JOIN incidents i ON i.id = f.incident_id
                         WHERE f.code = ?', [$code]);
    }

    /** $filter: open | overdue | done | mine | all */
    public static function all(string $filter = 'open', ?int $userId = null, ?string $sourceCol = null, ?int $sourceId = null): array
    {
        $where = match ($filter) {
            'overdue' => "f.status = 'open' AND f.due_on < CURDATE()",
            'done'    => "f.status = 'done'",
            'mine'    => "f.status = 'open' AND f.owner_user_id = " . (int) $userId,
            'all'     => '1',
            default   => "f.status = 'open'",
        };
        if ($sourceCol !== null && in_array($sourceCol, ['exercise_id', 'incident_id'], true)) {
            $where = "f.$sourceCol = " . (int) $sourceId;
        }
        return Db::all("SELECT f.*, u.name AS owner_name, e.code AS exercise_code, i.code AS incident_code
                          FROM findings f LEFT JOIN users u ON u.id = f.owner_user_id
                          LEFT JOIN exercises e ON e.id = f.exercise_id LEFT JOIN incidents i ON i.id = f.incident_id
                         WHERE $where
                         ORDER BY f.status = 'open' DESC, FIELD(f.severity, 'high', 'medium', 'low'), f.due_on IS NULL, f.due_on, f.id");
    }

    public static function create(array $in): string
    {
        $title = trim((string) ($in['title'] ?? ''));
        if ($title === '') {
            throw new \DomainException('Bulguyu kısaca yazın.');
        }
        $exercise = id_or_null($in['exercise_id'] ?? null);
        $incident = id_or_null($in['incident_id'] ?? null);
        $source = $exercise ? 'exercise' : ($incident ? 'incident' : 'other');
        $severity = (string) ($in['severity'] ?? 'medium');
        $code = Seq::next('BLG');
        Db::insert('INSERT INTO findings (code, source, exercise_id, incident_id, title, detail, severity, owner_user_id, due_on, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$code, $source, $exercise, $incident, mb_substr($title, 0, 300), str_or_null($in['detail'] ?? null, 3000),
             isset(Dayanak::FINDING_SEVERITIES[$severity]) ? $severity : 'medium', id_or_null($in['owner_user_id'] ?? null),
             date_or_null($in['due_on'] ?? '', 'Son tarih'), Auth::id()]);
        Audit::log('finding.create', 'finding', $code, ['title' => $title, 'source' => $source]);
        return $code;
    }

    public static function update(int $id, array $in): void
    {
        $f = Db::one('SELECT * FROM findings WHERE id = ?', [$id]) ?? throw new HttpError(404);
        $severity = (string) ($in['severity'] ?? $f['severity']);
        Db::exec('UPDATE findings SET title = ?, detail = ?, severity = ?, owner_user_id = ?, due_on = ? WHERE id = ?',
            [mb_substr(trim((string) ($in['title'] ?? '')) ?: $f['title'], 0, 300), str_or_null($in['detail'] ?? null, 3000),
             isset(Dayanak::FINDING_SEVERITIES[$severity]) ? $severity : $f['severity'], id_or_null($in['owner_user_id'] ?? null),
             date_or_null($in['due_on'] ?? '', 'Son tarih'), $id]);
        Audit::log('finding.update', 'finding', $f['code']);
    }

    public static function close(int $id, string $note): void
    {
        $f = Db::one('SELECT * FROM findings WHERE id = ?', [$id]) ?? throw new HttpError(404);
        Db::exec("UPDATE findings SET status = 'done', closure_note = ?, closed_by = ? WHERE id = ?", [str_or_null($note, 2000), Auth::id(), $id]);
        Audit::log('finding.close', 'finding', $f['code']);
    }
}
