<?php
declare(strict_types=1);

namespace Dayanak;

/**
 * Süreklilik ve kurtarma planları.
 *
 * Akış: taslak → onay bekliyor → onaylı. Onaylanan her sürümün değişmez bir
 * kopyası plan_versions tablosuna yazılır. Onaylı planı değiştirmek için
 * "yeni sürüm" başlatılır: plan taslağa döner, sürüm numarası artar, eski
 * onaylı sürüm kopyada kalır.
 */
final class Plans
{
    public static function get(int $id): ?array
    {
        return Db::one('SELECT p.*, u.name AS owner_name, a.name AS approver_name,
                               (SELECT MAX(e.held_on) FROM exercises e WHERE e.plan_id = p.id AND e.status = \'done\') AS last_exercise
                          FROM plans p LEFT JOIN users u ON u.id = p.owner_user_id LEFT JOIN users a ON a.id = p.approved_by
                         WHERE p.id = ?', [$id]);
    }

    public static function byCode(string $code): ?array
    {
        $id = Db::value('SELECT id FROM plans WHERE code = ?', [$code]);
        return $id ? self::get((int) $id) : null;
    }

    public static function all(): array
    {
        return Db::all("SELECT p.*, u.name AS owner_name,
                               (SELECT COUNT(*) FROM plan_steps s WHERE s.plan_id = p.id) AS step_n,
                               (SELECT GROUP_CONCAT(pr.name ORDER BY pr.rto_hours IS NULL, pr.rto_hours, pr.name SEPARATOR ', ')
                                  FROM plan_processes pp JOIN processes pr ON pr.id = pp.process_id WHERE pp.plan_id = p.id) AS process_names,
                               (SELECT MIN(pr.rto_hours) FROM plan_processes pp JOIN processes pr ON pr.id = pp.process_id WHERE pp.plan_id = p.id) AS min_rto,
                               (SELECT MAX(e.held_on) FROM exercises e WHERE e.plan_id = p.id AND e.status = 'done') AS last_exercise
                          FROM plans p LEFT JOIN users u ON u.id = p.owner_user_id
                         ORDER BY p.status = 'retired', p.code");
    }

    public static function steps(int $id): array
    {
        $out = array_fill_keys(array_keys(Dayanak::PHASES), []);
        foreach (Db::all('SELECT * FROM plan_steps WHERE plan_id = ? ORDER BY FIELD(phase, \'activate\', \'respond\', \'recover\', \'resume\'), seq, id', [$id]) as $s) {
            $out[$s['phase']][] = $s;
        }
        return $out;
    }

    public static function processes(int $id): array
    {
        return Db::all('SELECT pr.* FROM plan_processes pp JOIN processes pr ON pr.id = pp.process_id
                         WHERE pp.plan_id = ? ORDER BY pr.rto_hours IS NULL, pr.rto_hours, pr.name', [$id]);
    }

    public static function versions(int $id): array
    {
        return Db::all('SELECT v.id, v.version, v.approved_at, u.name AS approver_name FROM plan_versions v
                          LEFT JOIN users u ON u.id = v.approved_by WHERE v.plan_id = ? ORDER BY v.version DESC', [$id]);
    }

    /** Planın üst bilgilerini ve kapsadığı süreçleri kaydeder. */
    public static function save(?int $id, array $in): int
    {
        $title = trim((string) ($in['title'] ?? ''));
        if ($title === '') {
            throw new \DomainException('Planın adını yazın.');
        }
        $scenario = (string) ($in['scenario'] ?? '');
        if (!isset(Dayanak::SCENARIOS[$scenario])) {
            throw new \DomainException('Senaryoyu seçin.');
        }
        $old = $id ? (self::get($id) ?? throw new HttpError(404)) : null;
        if ($old && in_array($old['status'], ['approved', 'retired'], true)) {
            throw new \DomainException('Onaylı plan değiştirilemez; yeni sürüm başlatın.');
        }
        $row = [
            'title'         => mb_substr($title, 0, 200),
            'scenario'      => $scenario,
            'scope'         => str_or_null($in['scope'] ?? null, 2000),
            'activation'    => str_or_null($in['activation'] ?? null, 2000),
            'assembly'      => str_or_null($in['assembly'] ?? null, 300),
            'owner_user_id' => id_or_null($in['owner_user_id'] ?? null),
        ];
        if ($old && !Auth::can('edit')) {
            $row['owner_user_id'] = $old['owner_user_id'];
        }
        $procs = id_list($in['processes'] ?? []);
        return Db::tx(static function () use ($id, $row, $procs) {
            if ($id === null) {
                $row['code'] = Seq::next('PLN', 3);
                $id = Db::insert('INSERT INTO plans (' . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')', array_values($row));
                Audit::log('plan.create', 'plan', (string) $id, ['code' => $row['code'], 'title' => $row['title']]);
            } else {
                $set = implode(', ', array_map(static fn ($k) => "$k = ?", array_keys($row)));
                Db::exec("UPDATE plans SET $set WHERE id = ?", [...array_values($row), $id]);
                Audit::log('plan.update', 'plan', (string) $id);
            }
            Db::exec('DELETE FROM plan_processes WHERE plan_id = ?', [$id]);
            foreach ($procs as $p) {
                if (Db::value('SELECT 1 FROM processes WHERE id = ?', [$p])) {
                    Db::exec('INSERT INTO plan_processes (plan_id, process_id) VALUES (?, ?)', [$id, $p]);
                }
            }
            return $id;
        });
    }

    // ------------------------------------------------------------ Adımlar
    public static function saveStep(int $planId, ?int $stepId, array $in): void
    {
        $phase = (string) ($in['phase'] ?? '');
        if (!isset(Dayanak::PHASES[$phase])) {
            throw new \DomainException('Aşamayı seçin.');
        }
        $action = trim((string) ($in['action'] ?? ''));
        if ($action === '') {
            throw new \DomainException('Adımda ne yapılacağını yazın.');
        }
        $row = [$phase, mb_substr($action, 0, 1000), str_or_null($in['responsible'] ?? null, 160), Dayanak::hours($in['within_hours'] ?? '', 'Hedef süre')];
        if ($stepId === null) {
            $seq = (int) Db::value('SELECT COALESCE(MAX(seq), 0) + 1 FROM plan_steps WHERE plan_id = ? AND phase = ?', [$planId, $phase]);
            Db::insert('INSERT INTO plan_steps (plan_id, phase, action, responsible, within_hours, seq) VALUES (?, ?, ?, ?, ?, ?)', [$planId, ...$row, $seq]);
        } else {
            $old = Db::one('SELECT * FROM plan_steps WHERE id = ? AND plan_id = ?', [$stepId, $planId]) ?? throw new HttpError(404);
            $seq = $old['phase'] === $phase ? (int) $old['seq'] : (int) Db::value('SELECT COALESCE(MAX(seq), 0) + 1 FROM plan_steps WHERE plan_id = ? AND phase = ?', [$planId, $phase]);
            Db::exec('UPDATE plan_steps SET phase = ?, action = ?, responsible = ?, within_hours = ?, seq = ? WHERE id = ?', [...$row, $seq, $stepId]);
        }
        Audit::log('plan.step', 'plan', (string) $planId, ['step' => $stepId, 'phase' => $phase]);
    }

    public static function deleteStep(int $planId, int $stepId): void
    {
        Db::exec('DELETE FROM plan_steps WHERE id = ? AND plan_id = ?', [$stepId, $planId]);
        Audit::log('plan.step_delete', 'plan', (string) $planId, ['step' => $stepId]);
    }

    /** Adımı aşaması içinde bir yukarı ya da aşağı taşır. */
    public static function moveStep(int $planId, int $stepId, int $dir): void
    {
        $s = Db::one('SELECT * FROM plan_steps WHERE id = ? AND plan_id = ?', [$stepId, $planId]) ?? throw new HttpError(404);
        $other = Db::one('SELECT * FROM plan_steps WHERE plan_id = ? AND phase = ? AND (seq, id) ' . ($dir < 0 ? '<' : '>') . ' (?, ?)
                           ORDER BY seq ' . ($dir < 0 ? 'DESC' : 'ASC') . ', id ' . ($dir < 0 ? 'DESC' : 'ASC') . ' LIMIT 1',
            [$planId, $s['phase'], $s['seq'], $s['id']]);
        if ($other === null) {
            return;
        }
        Db::tx(static function () use ($s, $other) {
            $a = (int) $s['seq'];
            $b = (int) $other['seq'];
            if ($a === $b) {
                $b = $a + ($other['id'] > $s['id'] ? 1 : -1);
            }
            Db::exec('UPDATE plan_steps SET seq = ? WHERE id = ?', [$b, $s['id']]);
            Db::exec('UPDATE plan_steps SET seq = ? WHERE id = ?', [$a, $other['id']]);
        });
    }

    // ------------------------------------------------------------ Onay
    public static function submit(int $id): void
    {
        $p = self::get($id) ?? throw new HttpError(404);
        if ($p['status'] !== 'draft') {
            throw new \DomainException('Yalnızca taslak plan onaya gönderilir.');
        }
        Db::exec("UPDATE plans SET status = 'submitted' WHERE id = ?", [$id]);
        Audit::log('plan.submit', 'plan', (string) $id, ['version' => $p['version']]);
    }

    public static function approve(int $id, int $by): void
    {
        Db::tx(static function () use ($id, $by) {
            $months = max(1, (int) setting('review_months', '12'));
            Db::exec("UPDATE plans SET status = 'approved', approved_by = ?, review_due = CURDATE() + INTERVAL $months MONTH WHERE id = ?", [$by, $id]);
            $p = self::get($id);
            Db::insert('INSERT INTO plan_versions (plan_id, version, snapshot, approved_by, approved_at) VALUES (?, ?, ?, ?, ?)',
                [$id, $p['version'], json_encode(self::snapshot($id), JSON_UNESCAPED_UNICODE), $by, $p['approved_at']]);
            Audit::log('plan.approve', 'plan', (string) $id, ['version' => $p['version']]);
        });
    }

    /** Onay bekleyeni geri çeker ya da onaylı plandan yeni sürüm başlatır. */
    public static function reopen(int $id, string $reason): void
    {
        $p = self::get($id) ?? throw new HttpError(404);
        if (!in_array($p['status'], ['submitted', 'approved'], true)) {
            throw new \DomainException('Plan zaten taslak.');
        }
        if ($p['status'] === 'approved' && trim($reason) === '') {
            throw new \DomainException('Yeni sürümde neyin değişeceğini kısaca yazın.');
        }
        Db::exec("UPDATE plans SET status = 'draft' WHERE id = ?", [$id]);
        Audit::log($p['status'] === 'approved' ? 'plan.new_version' : 'plan.withdraw', 'plan', (string) $id,
            ['from_version' => $p['version'], 'reason' => mb_substr($reason, 0, 500)]);
    }

    public static function retire(int $id, string $reason): void
    {
        if (trim($reason) === '') {
            throw new \DomainException('Planı neden yürürlükten kaldırdığınızı yazın.');
        }
        Db::exec("UPDATE plans SET status = 'retired' WHERE id = ?", [$id]);
        Audit::log('plan.retire', 'plan', (string) $id, ['reason' => mb_substr($reason, 0, 500)]);
    }

    /** Onay anındaki planın tamamı (sürüm kopyası ve basılı çıktı için). */
    public static function snapshot(int $id): array
    {
        $p = self::get($id);
        return [
            'code' => $p['code'], 'title' => $p['title'], 'version' => (int) $p['version'], 'scenario' => $p['scenario'],
            'scope' => $p['scope'], 'activation' => $p['activation'], 'assembly' => $p['assembly'],
            'owner' => $p['owner_name'], 'approved_by' => $p['approver_name'], 'approved_at' => $p['approved_at'],
            'processes' => array_map(static fn ($r) => ['name' => $r['name'], 'rto' => $r['rto_hours'], 'rpo' => $r['rpo_hours'],
                'mbco' => $r['mbco'], 'workaround' => $r['workaround']], self::processes($id)),
            'steps' => array_map(static fn ($list) => array_map(static fn ($s) => ['action' => $s['action'], 'responsible' => $s['responsible'],
                'within' => $s['within_hours']], $list), self::steps($id)),
        ];
    }

    public static function version(int $planId, int $version): ?array
    {
        $v = Db::one('SELECT v.*, u.name AS approver_name FROM plan_versions v LEFT JOIN users u ON u.id = v.approved_by
                       WHERE v.plan_id = ? AND v.version = ?', [$planId, $version]);
        if ($v === null) {
            return null;
        }
        $v['data'] = json_decode($v['snapshot'], true);
        return $v;
    }
}
