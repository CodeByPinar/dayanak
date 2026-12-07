<?php
declare(strict_types=1);

namespace Dayanak;

/**
 * Açıklar: hedefle eldeki imkân arasındaki farklar. Her biri bir satır:
 *   ['level' => crit|warn, 'code', 'text', 'process_id', 'process', 'resource_id', 'resource', 'plan_id', 'plan']
 *
 * Süreç ve kaynaktan:
 *  rto_gap          Kaynak, sürecin kurtarma hedefinden geç ayağa kalkıyor.
 *  rpo_gap          Sistem, sürecin kaldırabileceğinden seyrek yedekleniyor.
 *  rto_unknown      Sistem, tedarikçi ya da yer için kurtarma süresi girilmemiş.
 *  single_point     Kilit kişi, tedarikçi ya da yerin yedeği yok (yalnız önemli süreçlerde).
 *  restore_untested Sistemin yedekten geri dönüşü denenmemiş (yalnız önemli süreçlerde).
 *  no_plan          Onaylı süreç hiçbir onaylı planda yok.
 *  exercise_miss    Son tatbikatta ölçülen süre hedefi aştı.
 *  review_overdue   Analizin gözden geçirme tarihi geçti.
 * Plandan:
 *  plan_not_exercised  Onaylı plan ayarlanan aralıkta tatbik edilmedi.
 *  plan_review_overdue Planın gözden geçirme tarihi geçti.
 */
final class Gaps
{
    /** Önemli süreç: RTO bu değere eşit ya da küçükse yedeksizlik ve deneme eksikliği uyarılır. */
    public const IMPORTANT_RTO = 24;

    public const LABELS = [
        'rto_gap'             => 'Kurtarma süresi yetmiyor',
        'rpo_gap'             => 'Veri kaybı hedefi tutmuyor',
        'rto_unknown'         => 'Kurtarma süresi bilinmiyor',
        'single_point'        => 'Yedeği yok',
        'restore_untested'    => 'Geri dönüş denenmedi',
        'no_plan'             => 'Planı yok',
        'exercise_miss'       => 'Tatbikatta hedef aşıldı',
        'review_overdue'      => 'Gözden geçirme gecikti',
        'plan_not_exercised'  => 'Tatbik edilmedi',
        'plan_review_overdue' => 'Gözden geçirme gecikti',
    ];

    /** @param int|null $processId yalnızca bu süreç; $resourceId yalnızca bu kaynak */
    public static function all(?int $processId = null, ?int $resourceId = null): array
    {
        $out = [];
        $today = date('Y-m-d');
        $restoreLimit = date('Y-m-d', strtotime('-' . max(1, (int) setting('restore_test_months', '12')) . ' months'));

        $where = 'p.is_active = 1 AND r.is_active = 1' . ($processId ? ' AND p.id = ' . $processId : '') . ($resourceId ? ' AND r.id = ' . $resourceId : '');
        $rows = Db::all("SELECT p.id AS pid, p.name AS pname, p.rto_hours, p.rpo_hours, r.id AS rid, r.name AS rname, r.kind,
                                r.recovery_hours, r.backup_hours, r.restore_tested_on, r.alternative
                           FROM process_resources pr JOIN processes p ON p.id = pr.process_id JOIN resources r ON r.id = pr.resource_id
                          WHERE $where AND p.rto_hours IS NOT NULL
                          ORDER BY p.rto_hours, p.name, r.name");
        foreach ($rows as $r) {
            $base = ['process_id' => (int) $r['pid'], 'process' => $r['pname'], 'resource_id' => (int) $r['rid'], 'resource' => $r['rname'],
                'kind' => $r['kind'], 'plan_id' => null, 'plan' => null];
            $rto = (float) $r['rto_hours'];
            $important = $rto <= self::IMPORTANT_RTO;
            if (in_array($r['kind'], ['system', 'supplier', 'site'], true)) {
                if ($r['recovery_hours'] === null) {
                    $out[] = $base + ['level' => 'warn', 'code' => 'rto_unknown',
                        'text' => "{$r['rname']} için kurtarma süresi girilmemiş; {$r['pname']} " . fmt_hours($rto) . ' içinde dönmeli.'];
                } elseif ((float) $r['recovery_hours'] > $rto) {
                    $out[] = $base + ['level' => 'crit', 'code' => 'rto_gap',
                        'text' => "{$r['rname']} " . fmt_hours($r['recovery_hours']) . " içinde ayağa kalkıyor; {$r['pname']} " . fmt_hours($rto) . ' içinde dönmeli.'];
                }
            }
            if ($r['kind'] === 'system' && $r['rpo_hours'] !== null && $r['backup_hours'] !== null && (float) $r['backup_hours'] > (float) $r['rpo_hours']) {
                $out[] = $base + ['level' => 'crit', 'code' => 'rpo_gap',
                    'text' => "{$r['rname']} " . fmt_hours($r['backup_hours']) . " arayla yedekleniyor; {$r['pname']} en çok " . fmt_hours($r['rpo_hours']) . ' veri kaybını kaldırabilir.'];
            }
            if ($important && in_array($r['kind'], ['person', 'supplier', 'site'], true) && trim((string) $r['alternative']) === '') {
                $what = ['person' => 'yerine geçecek kişi', 'supplier' => 'yedek tedarikçi', 'site' => 'alternatif yer'][$r['kind']];
                $out[] = $base + ['level' => 'warn', 'code' => 'single_point',
                    'text' => "{$r['rname']} için $what tanımlı değil; {$r['pname']} buna bağlı."];
            }
            if ($important && $r['kind'] === 'system' && ($r['restore_tested_on'] === null || $r['restore_tested_on'] < $restoreLimit)) {
                $out[] = $base + ['level' => 'warn', 'code' => 'restore_untested',
                    'text' => "{$r['rname']} yedekten geri dönüşü " . ($r['restore_tested_on'] ? fmt_date($r['restore_tested_on']) . ' tarihinden beri' : 'hiç') . ' denenmedi.'];
            }
        }

        if ($resourceId === null) {
            $pWhere = 'p.is_active = 1' . ($processId ? ' AND p.id = ' . $processId : '');
            foreach (Db::all("SELECT p.* FROM processes p WHERE $pWhere AND p.status = 'approved'
                                 AND NOT EXISTS (SELECT 1 FROM plan_processes pp JOIN plans pl ON pl.id = pp.plan_id AND pl.status = 'approved' WHERE pp.process_id = p.id)
                               ORDER BY p.rto_hours, p.name") as $p) {
                $out[] = self::proc($p) + ['level' => 'crit', 'code' => 'no_plan', 'text' => "{$p['name']} hiçbir onaylı planda yok: kesintide ne yapılacağı yazılı değil."];
            }
            foreach (Db::all("SELECT p.*, r.achieved_hours, e.held_on, e.code AS ex_code FROM processes p
                                JOIN exercise_results r ON r.process_id = p.id
                                JOIN exercises e ON e.id = r.exercise_id AND e.status = 'done'
                               WHERE $pWhere AND p.rto_hours IS NOT NULL AND r.achieved_hours > p.rto_hours
                                 AND e.held_on = (SELECT MAX(e2.held_on) FROM exercise_results r2 JOIN exercises e2 ON e2.id = r2.exercise_id AND e2.status = 'done' WHERE r2.process_id = p.id)
                               ORDER BY p.rto_hours, p.name") as $p) {
                $out[] = self::proc($p) + ['level' => 'crit', 'code' => 'exercise_miss',
                    'text' => "{$p['name']}: {$p['ex_code']} tatbikatında " . fmt_hours($p['achieved_hours']) . ' sürdü; hedef ' . fmt_hours($p['rto_hours']) . '.'];
            }
            foreach (Db::all("SELECT p.* FROM processes p WHERE $pWhere AND p.status = 'approved' AND p.review_due < ? ORDER BY p.review_due", [$today]) as $p) {
                $out[] = self::proc($p) + ['level' => 'warn', 'code' => 'review_overdue',
                    'text' => "{$p['name']} analizinin gözden geçirme tarihi " . fmt_date($p['review_due']) . ' idi.'];
            }
        }

        if ($processId === null && $resourceId === null) {
            $out = array_merge($out, self::plans());
        }
        usort($out, static fn ($a, $b) => [$a['level'] !== 'crit'] <=> [$b['level'] !== 'crit']);
        return $out;
    }

    /** Plan açıkları. */
    public static function plans(?int $planId = null): array
    {
        $out = [];
        $limit = date('Y-m-d', strtotime('-' . max(1, (int) setting('exercise_months', '12')) . ' months'));
        $w = $planId ? ' AND p.id = ' . $planId : '';
        foreach (Db::all("SELECT p.*, (SELECT MAX(e.held_on) FROM exercises e WHERE e.plan_id = p.id AND e.status = 'done') AS last_ex
                            FROM plans p WHERE p.status = 'approved' $w ORDER BY p.code") as $p) {
            $base = ['process_id' => null, 'process' => null, 'resource_id' => null, 'resource' => null, 'kind' => null, 'plan_id' => (int) $p['id'], 'plan' => "{$p['code']} {$p['title']}"];
            if ($p['last_ex'] === null || $p['last_ex'] < $limit) {
                $out[] = $base + ['level' => 'warn', 'code' => 'plan_not_exercised',
                    'text' => "{$p['code']} {$p['title']} " . ($p['last_ex'] ? fmt_date($p['last_ex']) . ' tarihinden beri' : 'hiç') . ' tatbik edilmedi.'];
            }
            if ($p['review_due'] !== null && $p['review_due'] < date('Y-m-d')) {
                $out[] = $base + ['level' => 'warn', 'code' => 'plan_review_overdue',
                    'text' => "{$p['code']} {$p['title']} planının gözden geçirme tarihi " . fmt_date($p['review_due']) . ' idi.'];
            }
        }
        return $out;
    }

    /** Süreç başına açık sayısı: [süreç id => ['crit' => n, 'warn' => n]]. */
    public static function countByProcess(array $gaps): array
    {
        $out = [];
        foreach ($gaps as $g) {
            if ($g['process_id'] !== null) {
                $out[$g['process_id']][$g['level']] = ($out[$g['process_id']][$g['level']] ?? 0) + 1;
            }
        }
        return $out;
    }

    private static function proc(array $p): array
    {
        return ['process_id' => (int) $p['id'], 'process' => $p['name'], 'resource_id' => null, 'resource' => null, 'kind' => null, 'plan_id' => null, 'plan' => null];
    }
}
