<?php
declare(strict_types=1);

use Dayanak\Auth;
use Dayanak\Db;
use Dayanak\Dayanak;
use Dayanak\Exercises;
use Dayanak\Gaps;
use Dayanak\HttpError;
use Dayanak\Processes;
use Dayanak\Resources;
use Dayanak\View;

$proc = static fn (string $id): array => Processes::get((int) $id) ?? throw new HttpError(404, 'Süreç bulunamadı.');

return [
    // ---------------------------------------------------------------- Süreçler
    ['GET', '/processes', static function () {
        Auth::require('view');
        $show = query('show', 'active');
        $rows = Processes::all($show !== 'all');
        if (in_array($show, ['draft', 'submitted', 'approved'], true)) {
            $rows = array_values(array_filter($rows, static fn ($r) => $r['status'] === $show));
        }
        return View::render('processes', ['title' => 'Süreçler', 'rows' => $rows, 'show' => $show, 'gapCount' => Gaps::countByProcess(Gaps::all())]);
    }],

    ['GET', '/processes/new', static function () {
        Auth::require('edit');
        return View::render('process_form', ['title' => 'Süreç ekle', 'p' => null, 'impacts' => []]);
    }],

    ['POST', '/processes', static function () {
        Auth::require('edit');
        guard(static function () {
            $id = Processes::save(null, $_POST);
            flash('ok', 'Süreç eklendi. Şimdi bağlı olduğu sistemleri, tedarikçileri ve kişileri ekleyin.');
            return "/processes/$id";
        }, '/processes/new');
    }],

    ['GET', '/processes/(?<id>\d+)', static function (string $id) use ($proc) {
        Auth::require('view');
        $p = $proc($id);
        return View::render('process', [
            'title'     => $p['name'],
            'p'         => $p,
            'impacts'   => Processes::impacts((int) $p['id']),
            'resources' => Processes::resources((int) $p['id']),
            'gaps'      => Gaps::all((int) $p['id']),
            'plans'     => Db::all('SELECT pl.* FROM plan_processes pp JOIN plans pl ON pl.id = pp.plan_id WHERE pp.process_id = ? ORDER BY pl.status = \'retired\', pl.code', [$p['id']]),
            'results'   => Db::all('SELECT r.*, e.code, e.title, e.held_on FROM exercise_results r JOIN exercises e ON e.id = r.exercise_id
                                     WHERE r.process_id = ? ORDER BY e.held_on DESC', [$p['id']]),
            'incidents' => Db::all('SELECT ip.*, i.code, i.title FROM incident_processes ip JOIN incidents i ON i.id = ip.incident_id
                                     WHERE ip.process_id = ? ORDER BY ip.down_at DESC', [$p['id']]),
            'options'   => Resources::grouped(),
        ]);
    }],

    ['GET', '/processes/(?<id>\d+)/edit', static function (string $id) use ($proc) {
        Auth::require('view');
        $p = $proc($id);
        if (!can_manage($p['owner_user_id'])) {
            throw new HttpError(403);
        }
        if ($p['status'] === 'approved') {
            flash('error', 'Onaylı analiz değiştirilemez. Değiştirmek için önce "Yeniden aç" deyin.');
            redirect("/processes/$id");
        }
        return View::render('process_form', ['title' => 'Analizi düzenle', 'p' => $p, 'impacts' => Processes::impacts((int) $id)]);
    }],

    ['POST', '/processes/(?<id>\d+)', static function (string $id) use ($proc) {
        Auth::require('view');
        $p = $proc($id);
        if (!can_manage($p['owner_user_id'])) {
            throw new HttpError(403);
        }
        guard(static function () use ($id) {
            Processes::save((int) $id, $_POST);
            flash('ok', 'Kaydedildi.');
            return "/processes/$id";
        }, "/processes/$id/edit");
    }],

    ['POST', '/processes/(?<id>\d+)/submit', static function (string $id) use ($proc) {
        Auth::require('view');
        if (!can_manage($proc($id)['owner_user_id'])) {
            throw new HttpError(403);
        }
        guard(static function () use ($id) {
            Processes::submit((int) $id);
            flash('ok', 'Analiz onaya gönderildi. Süreklilik sorumlusu onaylayınca kesinleşir.');
        }, "/processes/$id");
    }],

    ['POST', '/processes/(?<id>\d+)/approve', static function (string $id) {
        $me = Auth::require('edit');
        guard(static function () use ($id, $me) {
            Processes::approve((int) $id, (int) $me['id']);
            flash('ok', 'Analiz onaylandı. Gözden geçirme tarihi ' . setting('review_months', '12') . ' ay sonrasına ayarlandı.');
        }, "/processes/$id");
    }],

    ['POST', '/processes/(?<id>\d+)/reopen', static function (string $id) use ($proc) {
        Auth::require('view');
        if (!can_manage($proc($id)['owner_user_id'])) {
            throw new HttpError(403);
        }
        guard(static function () use ($id) {
            Processes::reopen((int) $id, post('reason'));
            flash('ok', 'Analiz taslağa döndü. Değişiklikten sonra yeniden onaya gönderin.');
            return "/processes/$id/edit";
        }, "/processes/$id");
    }],

    ['POST', '/processes/(?<id>\d+)/active', static function (string $id) use ($proc) {
        Auth::require('edit');
        $proc($id);
        guard(static function () use ($id) {
            $on = post('active') === '1';
            Processes::setActive((int) $id, $on);
            flash('ok', $on ? 'Süreç yeniden etkin.' : 'Süreç pasife alındı; açıklarda ve raporlarda görünmez.');
        }, "/processes/$id");
    }],

    ['POST', '/processes/(?<id>\d+)/resources', static function (string $id) use ($proc) {
        Auth::require('view');
        if (!can_manage($proc($id)['owner_user_id'])) {
            throw new HttpError(403);
        }
        guard(static function () use ($id) {
            Processes::link((int) $id, (int) post('resource_id'), post('note'));
            flash('ok', 'Bağımlılık eklendi.');
        }, "/processes/$id#bagimliliklar");
    }],

    ['POST', '/processes/(?<id>\d+)/resources/(?<rid>\d+)/delete', static function (string $id, string $rid) use ($proc) {
        Auth::require('view');
        if (!can_manage($proc($id)['owner_user_id'])) {
            throw new HttpError(403);
        }
        guard(static function () use ($id, $rid) {
            Processes::unlink((int) $id, (int) $rid);
            flash('ok', 'Bağımlılık kaldırıldı.');
        }, "/processes/$id#bagimliliklar");
    }],

    // ---------------------------------------------------------------- Kaynaklar
    ['GET', '/resources', static function () {
        Auth::require('view');
        $kind = query('kind');
        $kind = isset(Dayanak::RESOURCE_KINDS[$kind]) ? $kind : null;
        $rows = Resources::all($kind);
        $gaps = Gaps::all();
        $byRes = [];
        foreach ($gaps as $g) {
            if ($g['resource_id'] !== null) {
                $byRes[$g['resource_id']][$g['level']] = ($byRes[$g['resource_id']][$g['level']] ?? 0) + 1;
            }
        }
        return View::render('resources', ['title' => 'Kaynaklar', 'rows' => $rows, 'kind' => $kind, 'gapCount' => $byRes,
            'counts' => array_column(Db::all('SELECT kind, COUNT(*) n FROM resources WHERE is_active = 1 GROUP BY kind'), 'n', 'kind')]);
    }],

    ['GET', '/resources/new', static function () {
        Auth::require('act');
        $kind = query('kind', 'system');
        return View::render('resource_form', ['title' => 'Kaynak ekle', 'r' => null,
            'kind' => isset(Dayanak::RESOURCE_KINDS[$kind]) ? $kind : 'system', 'process' => id_or_null(query('process'))]);
    }],

    ['POST', '/resources', static function () {
        Auth::require('act');
        $process = id_or_null(post('process'));
        guard(static function () use ($process) {
            $id = Resources::save(null, array_merge($_POST, ['is_active' => '1']));
            if ($process !== null && can_manage(Processes::get($process)['owner_user_id'] ?? null)) {
                Processes::link($process, $id, post('link_note'));
                flash('ok', 'Kaynak eklendi ve sürece bağlandı.');
                return "/processes/$process#bagimliliklar";
            }
            flash('ok', 'Kaynak eklendi.');
            return "/resources/$id";
        }, '/resources/new?kind=' . rawurlencode(post('kind')) . ($process ? "&process=$process" : ''));
    }],

    ['GET', '/resources/(?<id>\d+)', static function (string $id) {
        Auth::require('view');
        $r = Resources::get((int) $id) ?? throw new HttpError(404, 'Kaynak bulunamadı.');
        return View::render('resource', ['title' => $r['name'], 'r' => $r, 'processes' => Resources::processes((int) $id), 'gaps' => Gaps::all(null, (int) $id)]);
    }],

    ['GET', '/resources/(?<id>\d+)/edit', static function (string $id) {
        Auth::require('edit');
        $r = Resources::get((int) $id) ?? throw new HttpError(404, 'Kaynak bulunamadı.');
        return View::render('resource_form', ['title' => 'Kaynağı düzenle', 'r' => $r, 'kind' => $r['kind'], 'process' => null]);
    }],

    ['POST', '/resources/(?<id>\d+)', static function (string $id) {
        Auth::require('edit');
        guard(static function () use ($id) {
            Resources::save((int) $id, $_POST);
            flash('ok', 'Kaydedildi.');
            return "/resources/$id";
        }, "/resources/$id/edit");
    }],
];
