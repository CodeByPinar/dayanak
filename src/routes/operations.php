<?php
declare(strict_types=1);

// Çağrı listesi, tatbikatlar, kesintiler ve bulgular.

use Dayanak\Auth;
use Dayanak\Contacts;
use Dayanak\Db;
use Dayanak\Exercises;
use Dayanak\Findings;
use Dayanak\HttpError;
use Dayanak\Incidents;
use Dayanak\Plans;
use Dayanak\Processes;
use Dayanak\View;

$ex = static fn (string $code): array => Exercises::byCode($code) ?? throw new HttpError(404, 'Tatbikat bulunamadı.');
$inc = static fn (string $code): array => Incidents::byCode($code) ?? throw new HttpError(404, 'Kesinti kaydı bulunamadı.');
$fd = static fn (string $code): array => Findings::byCode($code) ?? throw new HttpError(404, 'Bulgu bulunamadı.');

return [
    // ---------------------------------------------------------------- Çağrı listesi
    ['GET', '/contacts', static function () {
        Auth::require('view');
        $all = Contacts::all();
        return View::render('contacts', ['title' => 'Çağrı listesi', 'rows' => $all, 'tree' => Contacts::tree($all)]);
    }],

    ['GET', '/contacts/print', static function () {
        Auth::require('view');
        return View::render('contacts_print', ['title' => 'Çağrı listesi', 'tree' => Contacts::tree(), 'back' => '/contacts'], 'layout_print');
    }],

    ['GET', '/contacts/new', static function () {
        Auth::require('edit');
        return View::render('contact_form', ['title' => 'Kişi ekle', 'c' => null, 'all' => Contacts::all()]);
    }],

    ['POST', '/contacts', static function () {
        Auth::require('edit');
        guard(static function () {
            Contacts::save(null, $_POST);
            flash('ok', 'Kişi eklendi.');
            return '/contacts';
        }, '/contacts/new');
    }],

    ['POST', '/contacts/verify', static function () {
        Auth::require('edit');
        guard(static function () {
            $n = Contacts::verify($_POST['ids'] ?? []);
            flash('ok', "$n kişinin numarası bugün doğrulandı olarak işaretlendi.");
        }, '/contacts');
    }],

    ['GET', '/contacts/(?<id>\d+)/edit', static function (string $id) {
        Auth::require('edit');
        $c = Contacts::get((int) $id) ?? throw new HttpError(404, 'Kişi bulunamadı.');
        return View::render('contact_form', ['title' => 'Kişiyi düzenle', 'c' => $c, 'all' => Contacts::all()]);
    }],

    ['POST', '/contacts/(?<id>\d+)', static function (string $id) {
        Auth::require('edit');
        guard(static function () use ($id) {
            Contacts::save((int) $id, $_POST);
            flash('ok', 'Kaydedildi.');
            return '/contacts';
        }, "/contacts/$id/edit");
    }],

    ['POST', '/contacts/(?<id>\d+)/delete', static function (string $id) {
        Auth::require('edit');
        guard(static function () use ($id) {
            Contacts::delete((int) $id);
            flash('ok', 'Kişi silindi. Onu arayan kişilerin üstü boşaldı; çağrı ağacını kontrol edin.');
        }, '/contacts');
    }],

    // ---------------------------------------------------------------- Tatbikatlar
    ['GET', '/exercises', static function () {
        Auth::require('view');
        return View::render('exercises', ['title' => 'Tatbikatlar', 'rows' => Exercises::all()]);
    }],

    ['GET', '/exercises/new', static function () {
        Auth::require('edit');
        return View::render('exercise_form', ['title' => 'Tatbikat planla', 'x' => null, 'plans' => Plans::all(), 'plan' => id_or_null(query('plan'))]);
    }],

    ['POST', '/exercises', static function () {
        Auth::require('edit');
        guard(static function () {
            $code = Exercises::save(null, $_POST);
            flash('ok', 'Tatbikat planlandı. Yapıldıktan sonra bu sayfadan sonuçlarını girin.');
            return "/exercises/$code";
        }, '/exercises/new');
    }],

    ['GET', '/exercises/(?<code>TTB-\d{4}-\d+)', static function (string $code) use ($ex) {
        Auth::require('view');
        $x = $ex($code);
        return View::render('exercise', ['title' => "$code {$x['title']}", 'x' => $x, 'results' => Exercises::results((int) $x['id']),
            'processes' => $x['plan_id'] ? Plans::processes((int) $x['plan_id']) : Processes::all(),
            'findings' => Findings::all('all', null, 'exercise_id', (int) $x['id'])]);
    }],

    ['GET', '/exercises/(?<code>TTB-\d{4}-\d+)/edit', static function (string $code) use ($ex) {
        Auth::require('edit');
        $x = $ex($code);
        if ($x['status'] !== 'planned') {
            throw new HttpError(409, 'Tamamlanan ya da iptal edilen tatbikat değiştirilemez.');
        }
        return View::render('exercise_form', ['title' => 'Tatbikatı düzenle', 'x' => $x, 'plans' => Plans::all(), 'plan' => null]);
    }],

    ['POST', '/exercises/(?<code>TTB-\d{4}-\d+)', static function (string $code) use ($ex) {
        Auth::require('edit');
        $x = $ex($code);
        guard(static function () use ($x, $code) {
            Exercises::save((int) $x['id'], $_POST);
            flash('ok', 'Kaydedildi.');
            return "/exercises/$code";
        }, "/exercises/$code/edit");
    }],

    ['POST', '/exercises/(?<code>TTB-\d{4}-\d+)/complete', static function (string $code) use ($ex) {
        Auth::require('edit');
        $x = $ex($code);
        guard(static function () use ($x) {
            Exercises::complete((int) $x['id'], $_POST, (array) ($_POST['achieved'] ?? []), (array) ($_POST['note'] ?? []));
            flash('ok', 'Tatbikat tamamlandı. Çıkan bulguları aşağıdan ekleyin.');
        }, "/exercises/$code");
    }],

    ['POST', '/exercises/(?<code>TTB-\d{4}-\d+)/cancel', static function (string $code) use ($ex) {
        Auth::require('edit');
        $x = $ex($code);
        guard(static function () use ($x) {
            Exercises::cancel((int) $x['id'], post('reason'));
            flash('ok', 'Tatbikat iptal edildi.');
        }, "/exercises/$code");
    }],

    // ---------------------------------------------------------------- Kesintiler
    ['GET', '/incidents', static function () {
        Auth::require('view');
        return View::render('incidents', ['title' => 'Kesintiler', 'rows' => Incidents::all()]);
    }],

    ['GET', '/incidents/new', static function () {
        Auth::require('act');
        return View::render('incident_form', ['title' => 'Kesinti kaydı aç', 'processes' => Processes::all()]);
    }],

    ['POST', '/incidents', static function () {
        Auth::require('act');
        guard(static function () {
            $code = Incidents::declare($_POST);
            flash('ok', 'Kesinti kaydı açıldı. İlgili planı devreye alın ve gelişmeleri zaman çizelgesine yazın.');
            return "/incidents/$code";
        }, '/incidents/new');
    }],

    ['GET', '/incidents/(?<code>KSN-\d{4}-\d+)', static function (string $code) use ($inc) {
        Auth::require('view');
        $i = $inc($code);
        $procs = Incidents::processes((int) $i['id']);
        $plans = Incidents::plans((int) $i['id']);
        $in = array_column($procs, 'process_id');
        return View::render('incident', ['title' => "$code {$i['title']}", 'i' => $i, 'procs' => $procs, 'plans' => $plans,
            'events' => Incidents::events((int) $i['id']), 'findings' => Findings::all('all', null, 'incident_id', (int) $i['id']),
            'addable' => array_values(array_filter(Processes::all(), static fn ($p) => !in_array($p['id'], $in, true))),
            'planOptions' => array_values(array_filter(Plans::all(), static fn ($p) => $p['status'] !== 'retired' && !in_array($p['id'], array_column($plans, 'id'), true)))]);
    }],

    ['POST', '/incidents/(?<code>KSN-\d{4}-\d+)/(?<op>events|processes|plans)', static function (string $code, string $op) use ($inc) {
        Auth::require('act');
        $i = $inc($code);
        guard(static function () use ($i, $op) {
            $at = datetime_or_null(post('at'));
            match ($op) {
                'events'    => Incidents::event((int) $i['id'], post('note'), $at),
                'processes' => Incidents::addProcess((int) $i['id'], (int) post('process_id'), $at),
                'plans'     => Incidents::activatePlan((int) $i['id'], (int) post('plan_id'), $at),
            };
            flash('ok', ['events' => 'Not eklendi.', 'processes' => 'Süreç eklendi.', 'plans' => 'Plan devreye alındı.'][$op]);
        }, "/incidents/$code");
    }],

    ['POST', '/incidents/(?<code>KSN-\d{4}-\d+)/processes/(?<pid>\d+)/restore', static function (string $code, string $pid) use ($inc) {
        Auth::require('act');
        $i = $inc($code);
        guard(static function () use ($i, $pid) {
            Incidents::restore((int) $i['id'], (int) $pid, datetime_or_null(post('at')));
            flash('ok', 'Süreç yeniden çalışıyor olarak işaretlendi.');
        }, "/incidents/$code");
    }],

    ['POST', '/incidents/(?<code>KSN-\d{4}-\d+)/close', static function (string $code) use ($inc) {
        Auth::require('edit');
        $i = $inc($code);
        guard(static function () use ($i) {
            Incidents::close((int) $i['id'], $_POST);
            flash('ok', 'Kesinti kaydı kapatıldı. Alınacak aksiyonları bulgu olarak ekleyin.');
        }, "/incidents/$code");
    }],

    // ---------------------------------------------------------------- Bulgular
    ['GET', '/findings', static function () {
        $u = Auth::require('view');
        $show = query('show', 'open');
        $show = in_array($show, ['open', 'overdue', 'done', 'mine', 'all'], true) ? $show : 'open';
        return View::render('findings', ['title' => 'Bulgular', 'rows' => Findings::all($show, (int) $u['id']), 'show' => $show,
            'counts' => Db::one("SELECT SUM(status = 'open') AS open, SUM(status = 'open' AND due_on < CURDATE()) AS overdue,
                                        SUM(status = 'open' AND owner_user_id = ?) AS mine, SUM(status = 'done') AS done, COUNT(*) AS `all` FROM findings", [$u['id']])]);
    }],

    ['POST', '/findings', static function () {
        Auth::require('edit');
        $back = match (true) {
            id_or_null(post('exercise_id')) !== null => '/exercises/' . Db::value('SELECT code FROM exercises WHERE id = ?', [(int) post('exercise_id')]),
            id_or_null(post('incident_id')) !== null => '/incidents/' . Db::value('SELECT code FROM incidents WHERE id = ?', [(int) post('incident_id')]),
            default => '/findings',
        };
        guard(static function () use ($back) {
            $code = Findings::create($_POST);
            flash('ok', "$code eklendi.");
            return $back . '#bulgular';
        }, $back . '#bulgular');
    }],

    ['GET', '/findings/(?<code>BLG-\d{4}-\d+)', static function (string $code) use ($fd) {
        Auth::require('view');
        $f = $fd($code);
        return View::render('finding', ['title' => "$code {$f['title']}", 'f' => $f]);
    }],

    ['POST', '/findings/(?<code>BLG-\d{4}-\d+)', static function (string $code) use ($fd) {
        Auth::require('edit');
        $f = $fd($code);
        guard(static function () use ($f) {
            Findings::update((int) $f['id'], $_POST);
            flash('ok', 'Kaydedildi.');
        }, "/findings/$code");
    }],

    ['POST', '/findings/(?<code>BLG-\d{4}-\d+)/close', static function (string $code) use ($fd) {
        Auth::require('view');
        $f = $fd($code);
        if (!can_manage($f['owner_user_id'])) {
            throw new HttpError(403);
        }
        guard(static function () use ($f) {
            Findings::close((int) $f['id'], post('closure_note'));
            flash('ok', 'Bulgu kapatıldı.');
        }, "/findings/$code");
    }],
];
