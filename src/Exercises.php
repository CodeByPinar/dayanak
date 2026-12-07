<?php
declare(strict_types=1);

namespace Dayanak;

/**
 * Tatbikatlar. Önce planlanır; yapıldıktan sonra sonuç, özet ve süreç başına
 * ölçülen kurtarma süresi girilerek tamamlanır. Tamamlanan tatbikat değişmez.
 */
final class Exercises
{
    public static function byCode(string $code): ?array
    {
        return Db::one('SELECT e.*, p.code AS plan_code, p.title AS plan_title, u.name AS creator_name
                          FROM exercises e LEFT JOIN plans p ON p.id = e.plan_id LEFT JOIN users u ON u.id = e.created_by
                         WHERE e.code = ?', [$code]);
    }

    public static function all(?string $status = null): array
    {
        $where = $status !== null && isset(Dayanak::EXERCISE_STATUSES[$status]) ? 'WHERE e.status = ' . Db::pdo()->quote($status) : '';
        return Db::all("SELECT e.*, p.code AS plan_code, p.title AS plan_title,
                               (SELECT COUNT(*) FROM findings f WHERE f.exercise_id = e.id) AS finding_n,
                               (SELECT COUNT(*) FROM findings f WHERE f.exercise_id = e.id AND f.status = 'open') AS open_n
                          FROM exercises e LEFT JOIN plans p ON p.id = e.plan_id $where
                         ORDER BY e.status = 'planned' DESC, COALESCE(e.held_on, e.planned_on) DESC");
    }

    /** Sonuçlar: süreç, hedef RTO ve ölçülen süre. */
    public static function results(int $id): array
    {
        return Db::all('SELECT r.*, p.name, p.rto_hours FROM exercise_results r JOIN processes p ON p.id = r.process_id
                         WHERE r.exercise_id = ? ORDER BY p.rto_hours IS NULL, p.rto_hours, p.name', [$id]);
    }

    public static function save(?int $id, array $in): string
    {
        $title = trim((string) ($in['title'] ?? ''));
        $kind = (string) ($in['kind'] ?? '');
        if ($title === '' || !isset(Dayanak::EXERCISE_KINDS[$kind])) {
            throw new \DomainException('Tatbikatın adını ve türünü girin.');
        }
        $planned = date_or_null($in['planned_on'] ?? '', 'Planlanan tarih') ?? throw new \DomainException('Planlanan tarihi girin.');
        $row = [
            'title' => mb_substr($title, 0, 200), 'kind' => $kind, 'plan_id' => id_or_null($in['plan_id'] ?? null),
            'planned_on' => $planned, 'facilitator' => str_or_null($in['facilitator'] ?? null, 160),
            'scenario' => str_or_null($in['scenario'] ?? null, 3000), 'objectives' => str_or_null($in['objectives'] ?? null, 2000),
        ];
        if ($id === null) {
            $row['code'] = Seq::next('TTB');
            $row['created_by'] = Auth::id();
            Db::insert('INSERT INTO exercises (' . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')', array_values($row));
            Audit::log('exercise.create', 'exercise', $row['code'], ['title' => $row['title'], 'planned_on' => $planned]);
            return $row['code'];
        }
        $old = Db::one('SELECT * FROM exercises WHERE id = ?', [$id]) ?? throw new HttpError(404);
        $set = implode(', ', array_map(static fn ($k) => "$k = ?", array_keys($row)));
        Db::exec("UPDATE exercises SET $set WHERE id = ?", [...array_values($row), $id]);
        Audit::log('exercise.update', 'exercise', $old['code']);
        return $old['code'];
    }

    /**
     * Tamamlar. $results: [süreç id => ölçülen saat (boş olabilir)], $notes: [süreç id => not].
     */
    public static function complete(int $id, array $in, array $results, array $notes = []): void
    {
        $ex = Db::one('SELECT * FROM exercises WHERE id = ?', [$id]) ?? throw new HttpError(404);
        $held = date_or_null($in['held_on'] ?? '', 'Tatbikat tarihi');
        $result = (string) ($in['result'] ?? '');
        Db::tx(static function () use ($ex, $held, $result, $in, $results, $notes) {
            foreach ($results as $pid => $h) {
                $hours = Dayanak::hours((string) $h, 'Ölçülen süre');
                if ($hours === null || !ctype_digit((string) $pid)) {
                    continue;
                }
                Db::exec('INSERT INTO exercise_results (exercise_id, process_id, achieved_hours, note) VALUES (?, ?, ?, ?)
                          ON DUPLICATE KEY UPDATE achieved_hours = VALUES(achieved_hours), note = VALUES(note)',
                    [$ex['id'], (int) $pid, $hours, str_or_null($notes[$pid] ?? null, 500)]);
            }
            Db::exec("UPDATE exercises SET status = 'done', held_on = ?, result = ?, summary = ?, participants = ? WHERE id = ?",
                [$held, isset(Dayanak::RESULTS[$result]) ? $result : null, str_or_null($in['summary'] ?? null, 4000),
                 str_or_null($in['participants'] ?? null, 1000), $ex['id']]);
            Audit::log('exercise.complete', 'exercise', $ex['code'], ['result' => $result, 'held_on' => $held]);
        });
    }

    public static function cancel(int $id, string $reason): void
    {
        $ex = Db::one('SELECT * FROM exercises WHERE id = ?', [$id]) ?? throw new HttpError(404);
        if (trim($reason) === '') {
            throw new \DomainException('İptal nedenini yazın.');
        }
        Db::exec("UPDATE exercises SET status = 'cancelled', summary = ? WHERE id = ?", ['İptal: ' . mb_substr(trim($reason), 0, 3900), $id]);
        Audit::log('exercise.cancel', 'exercise', $ex['code'], ['reason' => mb_substr($reason, 0, 500)]);
    }
}
