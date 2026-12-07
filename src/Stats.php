<?php
declare(strict_types=1);

namespace Dayanak;

/** Panel ve rapor özetleri. */
final class Stats
{
    public static function summary(): array
    {
        $s = Db::one("SELECT
            (SELECT COUNT(*) FROM processes WHERE is_active = 1) AS processes,
            (SELECT COUNT(*) FROM processes WHERE is_active = 1 AND status = 'approved') AS approved,
            (SELECT COUNT(*) FROM processes WHERE is_active = 1 AND status = 'submitted') AS submitted,
            (SELECT COUNT(*) FROM processes WHERE is_active = 1 AND rto_hours <= 4) AS critical,
            (SELECT COUNT(*) FROM resources WHERE is_active = 1) AS resources,
            (SELECT COUNT(*) FROM plans WHERE status <> 'retired') AS plans,
            (SELECT COUNT(*) FROM plans WHERE status = 'approved') AS plans_approved,
            (SELECT COUNT(*) FROM plans WHERE status = 'submitted') AS plans_submitted,
            (SELECT COUNT(*) FROM exercises WHERE status = 'done' AND held_on >= CURDATE() - INTERVAL 12 MONTH) AS exercises_12m,
            (SELECT COUNT(*) FROM findings WHERE status = 'open') AS findings_open,
            (SELECT COUNT(*) FROM findings WHERE status = 'open' AND due_on < CURDATE()) AS findings_overdue,
            (SELECT COUNT(*) FROM incidents WHERE started_at >= NOW() - INTERVAL 12 MONTH) AS incidents_12m,
            (SELECT COUNT(*) FROM contacts) AS contacts");
        $s = array_map('intval', $s ?? []);
        $s['contacts_stale'] = count(array_filter(Db::all('SELECT verified_on FROM contacts'), static fn ($c) => Contacts::isStale($c['verified_on'])));
        return $s;
    }

    public static function upcomingExercises(int $limit = 5): array
    {
        return Db::all("SELECT e.*, p.code AS plan_code FROM exercises e LEFT JOIN plans p ON p.id = e.plan_id
                         WHERE e.status = 'planned' ORDER BY e.planned_on LIMIT $limit");
    }

    /** Kullanıcıya düşen işler: taslak analizler, sahibi olduğu taslak planlar, açık bulgular. */
    public static function mine(int $userId): array
    {
        return [
            'processes' => Db::all("SELECT id, name, status FROM processes WHERE owner_user_id = ? AND is_active = 1 AND status = 'draft' ORDER BY name", [$userId]),
            'plans'     => Db::all("SELECT id, code, title, status FROM plans WHERE owner_user_id = ? AND status = 'draft' ORDER BY code", [$userId]),
            'findings'  => Db::all("SELECT code, title, due_on, severity FROM findings WHERE owner_user_id = ? AND status = 'open' ORDER BY due_on IS NULL, due_on", [$userId]),
        ];
    }

    /** Onay bekleyenler (süreklilik sorumlusu için). */
    public static function awaitingApproval(): array
    {
        return [
            'processes' => Db::all("SELECT p.id, p.name, p.submitted_at, u.name AS owner_name FROM processes p LEFT JOIN users u ON u.id = p.owner_user_id
                                     WHERE p.status = 'submitted' ORDER BY p.submitted_at"),
            'plans'     => Db::all("SELECT p.id, p.code, p.title, p.version, u.name AS owner_name FROM plans p LEFT JOIN users u ON u.id = p.owner_user_id
                                     WHERE p.status = 'submitted' ORDER BY p.code"),
        ];
    }
}
