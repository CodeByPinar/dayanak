<?php
declare(strict_types=1);

use Dayanak\Audit;
use Dayanak\Auth;
use Dayanak\Contacts;
use Dayanak\Db;
use Dayanak\Exercises;
use Dayanak\Findings;
use Dayanak\Gaps;
use Dayanak\Incidents;
use Dayanak\Ldap;
use Dayanak\Mailer;
use Dayanak\Plans;
use Dayanak\Processes;
use Dayanak\Stats;
use Dayanak\View;

return [
    // ---------------------------------------------------------------- Açıklar
    ['GET', '/gaps', static function () {
        Auth::require('view');
        $code = query('code');
        $all = Gaps::all();
        $rows = isset(Gaps::LABELS[$code]) ? array_values(array_filter($all, static fn ($g) => $g['code'] === $code)) : $all;
        $counts = [];
        foreach ($all as $g) {
            $counts[$g['code']] = ($counts[$g['code']] ?? 0) + 1;
        }
        return View::render('gaps', ['title' => 'Açıklar', 'rows' => $rows, 'code' => isset(Gaps::LABELS[$code]) ? $code : '', 'counts' => $counts, 'total' => count($all)]);
    }],

    // ---------------------------------------------------------------- Arama
    ['GET', '/search', static function () {
        Auth::require('view');
        $q = trim(mb_substr(query('q'), 0, 100));
        $r = ['processes' => [], 'resources' => [], 'plans' => [], 'contacts' => []];
        if (mb_strlen($q) >= 2) {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $r['processes'] = Db::all('SELECT id, name, department, rto_hours FROM processes WHERE is_active = 1 AND (name LIKE ? OR department LIKE ? OR description LIKE ?) ORDER BY name LIMIT 30', [$like, $like, $like]);
            $r['resources'] = Db::all('SELECT id, name, kind FROM resources WHERE is_active = 1 AND (name LIKE ? OR description LIKE ? OR contact LIKE ?) ORDER BY name LIMIT 30', [$like, $like, $like]);
            $r['plans']     = Db::all('SELECT code, title, status FROM plans WHERE code LIKE ? OR title LIKE ? ORDER BY code LIMIT 30', [$like, $like]);
            $r['contacts']  = Db::all('SELECT name, role, phone FROM contacts WHERE name LIKE ? OR role LIKE ? OR phone LIKE ? ORDER BY name LIMIT 30', [$like, $like, $like]);
        }
        return View::render('search', ['title' => 'Arama', 'q' => $q, 'r' => $r]);
    }],

    // ---------------------------------------------------------------- Denetim raporu (yazdırılabilir)
    ['GET', '/report', static function () {
        Auth::require('view');
        $since = date('Y-m-d', strtotime('-12 months'));
        return View::render('report', [
            'title'     => 'İş sürekliliği raporu',
            's'         => Stats::summary(),
            'processes' => Processes::all(),
            'plans'     => array_values(array_filter(Plans::all(), static fn ($p) => $p['status'] !== 'retired')),
            'exercises' => array_values(array_filter(Exercises::all(), static fn ($x) => $x['status'] === 'done' && $x['held_on'] >= $since)),
            'incidents' => array_values(array_filter(Incidents::all(), static fn ($i) => $i['started_at'] >= $since)),
            'findings'  => Findings::all('open'),
            'gaps'      => Gaps::all(),
            'contacts'  => Contacts::all(),
            'since'     => $since,
        ], 'layout_print');
    }],

    // ---------------------------------------------------------------- Bağlantılar (dizin, e-posta)
    ['GET', '/integrations', static function () {
        Auth::require('admin');
        return View::render('integrations', [
            'title' => 'Bağlantılar',
            'ldap'  => Ldap::status(), 'mail' => Mailer::transport(),
            'mails' => Db::all('SELECT * FROM mail_log ORDER BY id DESC LIMIT 15'),
        ]);
    }],

    ['POST', '/integrations/ldap/test', static function () {
        Auth::require('admin');
        guard(static function () {
            try {
                $r = Ldap::directory()->probe();
                flash('ok', "Dizine bağlanıldı ({$r['ms']} ms).");
            } catch (\RuntimeException $e) {
                throw new \DomainException('Dizine bağlanılamadı: ' . $e->getMessage());
            }
        }, '/integrations');
    }],

    ['POST', '/integrations/mail/test', static function () {
        $u = Auth::require('admin');
        guard(static function () use ($u) {
            try {
                Mailer::send($u['email'], 'Dayanak deneme e-postası', "Bu ileti Dayanak'ın e-posta ayarını denemek için gönderildi.\n");
            } catch (\RuntimeException $e) {
                throw new \DomainException('Gönderilemedi: ' . $e->getMessage());
            }
            Audit::log('mail.test', 'settings', null, ['to' => $u['email']]);
            flash('ok', "Deneme e-postası {$u['email']} adresine gönderildi.");
        }, '/integrations');
    }],
];
