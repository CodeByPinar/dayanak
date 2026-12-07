<?php
declare(strict_types=1);

use Dayanak\Auth;
use Dayanak\Contacts;
use Dayanak\Db;
use Dayanak\Gaps;
use Dayanak\HttpError;
use Dayanak\Plans;
use Dayanak\Processes;
use Dayanak\View;

$C = '(?<code>PLN-\d{4}-\d{3,})';
$plan = static fn (string $code): array => Plans::byCode($code) ?? throw new HttpError(404, 'Plan bulunamadı.');
$mustManage = static function (array $p): void {
    if (!can_manage($p['owner_user_id'])) {
        throw new HttpError(403);
    }
};

return [
    ['GET', '/plans', static function () {
        Auth::require('view');
        return View::render('plans', ['title' => 'Planlar', 'rows' => Plans::all(), 'gaps' => Gaps::plans(),
            'uncovered' => Db::all("SELECT p.id, p.name, p.rto_hours FROM processes p WHERE p.is_active = 1
                                     AND NOT EXISTS (SELECT 1 FROM plan_processes pp JOIN plans pl ON pl.id = pp.plan_id AND pl.status <> 'retired' WHERE pp.process_id = p.id)
                                   ORDER BY p.rto_hours IS NULL, p.rto_hours, p.name")]);
    }],

    ['GET', '/plans/new', static function () {
        Auth::require('edit');
        return View::render('plan_form', ['title' => 'Plan ekle', 'p' => null, 'selected' => id_list(explode(',', query('process'))),
            'processes' => Processes::all()]);
    }],

    ['POST', '/plans', static function () {
        Auth::require('edit');
        guard(static function () {
            $id = Plans::save(null, $_POST);
            flash('ok', 'Plan açıldı. Şimdi adımları ekleyin.');
            return '/plans/' . Plans::get($id)['code'] . '#adimlar';
        }, '/plans/new');
    }],

    ['GET', "/plans/$C", static function (string $code) use ($plan) {
        Auth::require('view');
        $p = $plan($code);
        return View::render('plan', ['title' => $p['code'] . ' ' . $p['title'], 'p' => $p, 'steps' => Plans::steps((int) $p['id']),
            'processes' => Plans::processes((int) $p['id']), 'versions' => Plans::versions((int) $p['id']), 'gaps' => Gaps::plans((int) $p['id']),
            'exercises' => Db::all('SELECT * FROM exercises WHERE plan_id = ? ORDER BY COALESCE(held_on, planned_on) DESC', [$p['id']]),
            'incidents' => Db::all('SELECT i.*, ip.activated_at FROM incident_plans ip JOIN incidents i ON i.id = ip.incident_id WHERE ip.plan_id = ? ORDER BY ip.activated_at DESC', [$p['id']]),
            'editStep' => id_or_null(query('step'))]);
    }],

    ['GET', "/plans/$C/edit", static function (string $code) use ($plan, $mustManage) {
        Auth::require('view');
        $p = $plan($code);
        $mustManage($p);
        if (in_array($p['status'], ['approved', 'retired'], true)) {
            flash('error', 'Onaylı plan değiştirilemez; yeni sürüm başlatın.');
            redirect("/plans/$code");
        }
        return View::render('plan_form', ['title' => 'Planı düzenle', 'p' => $p, 'processes' => Processes::all(),
            'selected' => array_map('intval', array_column(Plans::processes((int) $p['id']), 'id'))]);
    }],

    ['POST', "/plans/$C", static function (string $code) use ($plan, $mustManage) {
        Auth::require('view');
        $p = $plan($code);
        $mustManage($p);
        guard(static function () use ($p, $code) {
            Plans::save((int) $p['id'], $_POST);
            flash('ok', 'Kaydedildi.');
            return "/plans/$code";
        }, "/plans/$code/edit");
    }],

    ['POST', "/plans/$C/steps(?:/(?<sid>\d+))?", static function (string $code, string $sid = '') use ($plan, $mustManage) {
        Auth::require('view');
        $p = $plan($code);
        $mustManage($p);
        guard(static function () use ($p, $sid) {
            Plans::saveStep((int) $p['id'], $sid !== '' ? (int) $sid : null, $_POST);
            flash('ok', $sid !== '' ? 'Adım güncellendi.' : 'Adım eklendi.');
        }, "/plans/$code#adimlar");
    }],

    ['POST', "/plans/$C/steps/(?<sid>\d+)/(?<op>delete|up|down)", static function (string $code, string $sid, string $op) use ($plan, $mustManage) {
        Auth::require('view');
        $p = $plan($code);
        $mustManage($p);
        guard(static function () use ($p, $sid, $op) {
            if ($op === 'delete') {
                Plans::deleteStep((int) $p['id'], (int) $sid);
                flash('ok', 'Adım silindi.');
            } else {
                Plans::moveStep((int) $p['id'], (int) $sid, $op === 'up' ? -1 : 1);
            }
        }, "/plans/$code#adimlar");
    }],

    ['POST', "/plans/$C/submit", static function (string $code) use ($plan, $mustManage) {
        Auth::require('view');
        $p = $plan($code);
        $mustManage($p);
        guard(static function () use ($p) {
            Plans::submit((int) $p['id']);
            flash('ok', 'Plan onaya gönderildi.');
        }, "/plans/$code");
    }],

    ['POST', "/plans/$C/approve", static function (string $code) use ($plan) {
        $me = Auth::require('edit');
        $p = $plan($code);
        guard(static function () use ($p, $me) {
            Plans::approve((int) $p['id'], (int) $me['id']);
            flash('ok', "Plan onaylandı (sürüm {$p['version']}). Basılı kopyasını kriz ekibine dağıtın.");
        }, "/plans/$code");
    }],

    ['POST', "/plans/$C/reopen", static function (string $code) use ($plan, $mustManage) {
        Auth::require('view');
        $p = $plan($code);
        $mustManage($p);
        guard(static function () use ($p, $code) {
            Plans::reopen((int) $p['id'], post('reason'));
            flash('ok', $p['status'] === 'approved' ? 'Yeni sürüm taslağı açıldı. Onaylı sürüm kopyası saklandı.' : 'Plan taslağa döndü.');
            return "/plans/$code";
        }, "/plans/$code");
    }],

    ['POST', "/plans/$C/retire", static function (string $code) use ($plan) {
        Auth::require('edit');
        $p = $plan($code);
        guard(static function () use ($p) {
            Plans::retire((int) $p['id'], post('reason'));
            flash('ok', 'Plan yürürlükten kaldırıldı.');
        }, "/plans/$code");
    }],

    // Basılı plan: kesintide sistemler yokken elde olacak kopya.
    ['GET', "/plans/$C/print", static function (string $code) use ($plan) {
        Auth::require('view');
        $p = $plan($code);
        return View::render('plan_print', ['title' => $p['code'], 'data' => Plans::snapshot((int) $p['id']), 'status' => $p['status'],
            'contacts' => Contacts::tree(), 'back' => "/plans/$code"], 'layout_print');
    }],

    ['GET', "/plans/$C/v/(?<v>\d+)", static function (string $code, string $v) use ($plan) {
        Auth::require('view');
        $p = $plan($code);
        $ver = Plans::version((int) $p['id'], (int) $v) ?? throw new HttpError(404, 'Bu sürüm yok.');
        return View::render('plan_print', ['title' => "{$p['code']} sürüm $v", 'data' => $ver['data'], 'status' => 'approved',
            'contacts' => null, 'archived' => (int) $v !== (int) $p['version'] || $p['status'] !== 'approved', 'back' => "/plans/$code"], 'layout_print');
    }],
];
