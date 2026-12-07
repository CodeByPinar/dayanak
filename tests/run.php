<?php
declare(strict_types=1);

// Entegrasyon testleri — GERÇEK bir MariaDB'ye karşı çalışır ve test
// veritabanını SIFIRLAR. Asla üretim veritabanına yöneltmeyin.
//
//   DAYANAK_CONFIG=tests/config.test.php php tests/run.php
//
// Testler uygulama hesabıyla (dayanak_app) çalışır; böylece kuralların
// yalnızca uygulama kodunda değil, veritabanında da geçerli olduğu
// doğrulanır.

require __DIR__ . '/../src/bootstrap.php';

use Dayanak\Auth;
use Dayanak\Config;
use Dayanak\Contacts;
use Dayanak\Dayanak;
use Dayanak\Db;
use Dayanak\Demo;
use Dayanak\Exercises;
use Dayanak\FakeDirectory;
use Dayanak\Findings;
use Dayanak\Gaps;
use Dayanak\Incidents;
use Dayanak\Ldap;
use Dayanak\Notify;
use Dayanak\Plans;
use Dayanak\Processes;
use Dayanak\Resources;
use Dayanak\Seq;
use Dayanak\Stats;
use Dayanak\Users;
if (!str_contains((string) Config::get('db.dsn'), 'test')) {
    fwrite(STDERR, "Güvenlik: test veritabanı adında 'test' geçmeli.\n");
    exit(2);
}

$passed = 0;
$failed = 0;
function test(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "  \033[32m✓\033[0m $name\n";
    } catch (\Throwable $e) {
        $failed++;
        echo "  \033[31m✗\033[0m $name\n      " . get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")\n";
    }
}
function ok(bool $cond, string $msg = 'beklenen koşul sağlanmadı'): void
{
    if (!$cond) {
        throw new \RuntimeException($msg);
    }
}
function throws(callable $fn, string $contains = '', string $what = ''): void
{
    try {
        $fn();
    } catch (\Throwable $e) {
        if ($contains !== '' && !str_contains($e->getMessage(), $contains)) {
            throw new \RuntimeException("Hata bekleniyordu ama mesaj farklı: {$e->getMessage()}");
        }
        return;
    }
    throw new \RuntimeException('Hata bekleniyordu, oluşmadı.' . ($contains ? " ($contains)" : '') . ($what ? " [$what]" : ''));
}
function run_migrate(): int
{
    passthru(PHP_BINARY . ' ' . escapeshellarg(__DIR__ . '/../bin/migrate.php') . ' > ' . (PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null'), $code);
    return $code;
}
function reset_db(): void
{
    $mig = Db::connect('db_migrate');
    $mig->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($mig->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $mig->exec("DROP TABLE `$t`");
    }
    $mig->exec('SET FOREIGN_KEY_CHECKS = 1');
    ok(run_migrate() === 0, 'migration başarısız');
    settings_reset();
}

// ------------------------------------------------------------------ Sıfırla ve kur
echo "Test veritabanı sıfırlanıyor…\n";
reset_db();
$_SESSION = [];
// Şablonlardaki tanımsız dizin gibi uyarılar da test hatası sayılsın.
set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
    throw new \ErrorException($msg, 0, $no, $file, $line);
});
$mk = static function (string $email, string $role, string $name = ''): array {
    $name = $name ?: ucfirst((string) strtok($email, '@'));
    return ['id' => Db::insert('INSERT INTO users (email, name, role, password_hash) VALUES (?, ?, ?, ?)', [$email, $name, $role, password_hash('x', PASSWORD_DEFAULT)]),
        'email' => $email, 'name' => $name, 'role' => $role, 'totp_enabled' => 0];
};
$admin = $mk('admin@test.local', 'admin');
$editor = $mk('editor@test.local', 'editor');
$owner = $mk('sahip@test.local', 'owner', 'Süreç Sahibi');
$other = $mk('baska@test.local', 'owner', 'Başka Sahip');
Auth::actAs($editor);
$imp = static fn (int $a = 1, int $b = 2, int $c = 3, int $d = 4): array => array_fill_keys(array_keys(Dayanak::IMPACTS), [4 => (string) $a, 24 => (string) $b, 72 => (string) $c, 168 => (string) $d]);
$newProc = static function (string $name, string $rto = '4', string $rpo = '1', string $mtpd = '24', ?int $ownerId = null) use ($owner, $imp): int {
    return Processes::save(null, ['name' => $name, 'owner_user_id' => (string) ($ownerId ?? $owner['id']), 'mtpd_hours' => $mtpd, 'rto_hours' => $rto, 'rpo_hours' => $rpo, 'impact' => $imp()]);
};
$approve = static function (int $id) use ($editor): void {
    Processes::submit($id);
    Processes::approve($id, (int) $editor['id']);
};

// ------------------------------------------------------------------ Testler
echo "\nŞema\n";
test('migration tekrar çalıştırılabilir', fn () => ok(run_migrate() === 0));
test('kod üreteci PREFIX-YIL-NNNN ve kısa biçim', fn () => ok((bool) preg_match('/^TST-\d{4}-0001$/', Seq::next('TST')) && (bool) preg_match('/^TSK-\d{4}-001$/', Seq::next('TSK', 3))));
test('uygulama hesabı tetikleyici silemez', fn () => throws(fn () => Db::exec('DROP TRIGGER trg_proc_bu')));
test('varsayılan ayarlar yüklü', fn () => ok(setting('review_months') === '12' && setting('exercise_months') === '12' && setting('reminder_days') === '14,7,1'));
test('denetim izi değiştirilemez ve silinemez', function () {
    \Dayanak\Audit::log('test', 'test', '1');
    throws(fn () => Db::exec('UPDATE audit_log SET action = ?', ['x']));
    throws(fn () => Db::exec('DELETE FROM audit_log'));
});

echo "\nYardımcılar\n";
test('saat girişi: virgül, yarım saate yuvarlama, sınır', function () {
    ok(Dayanak::hours('0,5', 'x') === 0.5 && Dayanak::hours('2.3', 'x') === 2.5 && Dayanak::hours('', 'x') === null);
    throws(fn () => Dayanak::hours('-1', 'RTO'), 'RTO');
    throws(fn () => Dayanak::hours('abc', 'RTO'), 'RTO');
});
test('öncelik sınıfı RTO\'ya göre', fn () => ok(Dayanak::tier(4.0)[0] === 'Kritik' && Dayanak::tier(24.0)[0] === 'Yüksek' && Dayanak::tier(72.0)[0] === 'Orta' && Dayanak::tier(200.0)[0] === 'Düşük' && Dayanak::tier(null)[0] === 'Belirsiz'));
test('önerilen MTPD: dayanılmaz etkinin ilk görüldüğü ufuk', function () use ($imp) {
    ok(Dayanak::suggestedMtpd($imp(1, 2, 3, 4)) === 72 && Dayanak::suggestedMtpd($imp(0, 0, 1, 2)) === null);
});
test('saat biçimi', fn () => ok(fmt_hours(0.5) === '30 dk' && fmt_hours(48) === '2 gün' && fmt_hours(168) === '1 hafta' && fmt_hours(null) === '—'));

echo "\nEtki analizi\n";
test('süreç adı zorunlu, etki puanı zamanla azalamaz', function () use ($owner) {
    throws(fn () => Processes::save(null, ['name' => '']), 'adını');
    throws(fn () => Processes::save(null, ['name' => 'X', 'impact' => ['financial' => [4 => '3', 24 => '1']]]), 'azalamaz');
});
test('RTO, MTPD\'den uzun olamaz (veritabanı)', function () use ($newProc) {
    throws(fn () => $newProc('Ters', '48', '1', '24'), 'MTPD');
});
$pA = $newProc('Sipariş alma', '4', '1', '24');
test('yeni süreç taslak; veritabanı onaylı olarak eklemeye izin vermez', function () use ($pA) {
    ok(Processes::get($pA)['status'] === 'draft');
    throws(fn () => Db::exec("INSERT INTO processes (name, status) VALUES ('Hile', 'approved')"), 'taslak');
});
test('etki tablosu boşsa onaya gönderilemez; eksik alanla gönderilemez (veritabanı)', function () use ($owner) {
    $id = Processes::save(null, ['name' => 'Eksik', 'owner_user_id' => (string) $owner['id']]);
    throws(fn () => Processes::submit($id), 'etki');
    throws(fn () => Db::exec("UPDATE processes SET status = 'submitted' WHERE id = ?", [$id]), 'MTPD');
});
test('taslak doğrudan onaylanamaz; sahip kendi analizini onaylayamaz (veritabanı)', function () use ($pA, $owner) {
    throws(fn () => Processes::approve($pA, (int) $owner['id']), 'onaya gönderilmiş');
    Processes::submit($pA);
    throws(fn () => Processes::approve($pA, (int) $owner['id']), 'kendi');
});
test('onay: tarih ve gözden geçirme tarihi yazılır', function () use ($pA, $editor) {
    Processes::approve($pA, (int) $editor['id']);
    $p = Processes::get($pA);
    ok($p['status'] === 'approved' && $p['approved_at'] !== null && $p['review_due'] === date('Y-m-d', strtotime('+12 months')));
});
test('onaylı analiz ve etki tablosu değiştirilemez (uygulama ve veritabanı)', function () use ($pA) {
    throws(fn () => Processes::save($pA, ['name' => 'Yeni ad']), 'Onaylı');
    throws(fn () => Db::exec('UPDATE processes SET rto_hours = 8 WHERE id = ?', [$pA]), 'Onaylı');
    throws(fn () => Db::exec('UPDATE process_impacts SET score = 0 WHERE process_id = ?', [$pA]), 'etki');
    throws(fn () => Db::exec('DELETE FROM process_impacts WHERE process_id = ?', [$pA]), 'etki');
});
test('yeniden açma: gerekçe zorunlu, onay bilgisi silinir', function () use ($pA, $approve) {
    throws(fn () => Processes::reopen($pA, ' '), 'neden');
    Processes::reopen($pA, 'RTO değişti');
    $p = Processes::get($pA);
    ok($p['status'] === 'draft' && $p['approved_by'] === null && $p['approved_at'] === null);
    $approve($pA);
});

echo "\nKaynaklar ve açıklar\n";
$erp = Resources::save(null, ['kind' => 'system', 'name' => 'ERP', 'recovery_hours' => '6', 'backup_hours' => '4']);
$isp = Resources::save(null, ['kind' => 'supplier', 'name' => 'ISP', 'recovery_hours' => '2']);
$kisi = Resources::save(null, ['kind' => 'person', 'name' => 'Ali (tek uzman)']);
test('kaynak türü ve adı zorunlu; aynı türde aynı ad iki kez eklenemez', function () {
    throws(fn () => Resources::save(null, ['kind' => 'x', 'name' => 'A']), 'türünü');
    throws(fn () => Resources::save(null, ['kind' => 'system', 'name' => 'ERP']));
});
test('geri dönüş denemesi ileride olamaz; kişide sistem alanları tutulmaz', function () use ($kisi) {
    throws(fn () => Resources::save(null, ['kind' => 'system', 'name' => 'Z', 'restore_tested_on' => date('Y-m-d', strtotime('+3 days'))]), 'ileride');
    $r = Resources::save($kisi, ['kind' => 'person', 'name' => 'Ali (tek uzman)', 'recovery_hours' => '5', 'backup_hours' => '3']);
    $row = Resources::get($r);
    ok($row['recovery_hours'] === null && $row['backup_hours'] === null);
});
test('bağımlılık eklenir, aynısı ikinci kez eklenmez', function () use ($pA, $erp, $isp, $kisi) {
    Processes::link($pA, $erp, 'Sipariş');
    Processes::link($pA, $isp, null);
    Processes::link($pA, $kisi, null);
    Processes::link($pA, $erp, null);
    ok(count(Processes::resources($pA)) === 3);
});
$codes = static fn (array $gaps): array => array_values(array_unique(array_column($gaps, 'code')));
test('açıklar: kurtarma süresi, veri kaybı, yedeksiz kişi, denenmemiş geri dönüş, plansız süreç', function () use ($pA, $codes) {
    $c = $codes(Gaps::all($pA));
    foreach (['rto_gap', 'rpo_gap', 'single_point', 'restore_untested', 'no_plan'] as $k) {
        ok(in_array($k, $c, true), "$k yok: " . implode(',', $c));
    }
    ok(!in_array('rto_unknown', $c, true));
});
test('açıklar düzeltilince kaybolur', function () use ($pA, $erp, $isp, $kisi, $codes) {
    Resources::save($erp, ['kind' => 'system', 'name' => 'ERP', 'recovery_hours' => '3', 'backup_hours' => '1', 'restore_tested_on' => date('Y-m-d')]);
    Resources::save($kisi, ['kind' => 'person', 'name' => 'Ali (tek uzman)', 'alternative' => 'Veli']);
    Resources::save($isp, ['kind' => 'supplier', 'name' => 'ISP', 'recovery_hours' => '2', 'alternative' => '4.5G modem']);
    $c = $codes(Gaps::all($pA));
    ok(!array_intersect(['rto_gap', 'rpo_gap', 'single_point', 'restore_untested'], $c), implode(',', $c));
});
test('kurtarma süresi girilmemiş sistem uyarılır; önemsiz süreçte yedeksizlik uyarılmaz', function () use ($newProc, $codes) {
    $p = $newProc('Arşiv', '120', '24', '168');
    $s = Resources::save(null, ['kind' => 'system', 'name' => 'Arşiv sunucusu']);
    $k = Resources::save(null, ['kind' => 'person', 'name' => 'Arşivci']);
    Processes::link($p, $s, null);
    Processes::link($p, $k, null);
    $c = $codes(Gaps::all($p));
    ok(in_array('rto_unknown', $c, true) && !in_array('single_point', $c, true) && !in_array('restore_untested', $c, true), implode(',', $c));
});

echo "\nPlanlar\n";
$plan = Plans::save(null, ['title' => 'BT kesintisi', 'scenario' => 'it_outage', 'owner_user_id' => (string) $editor['id'], 'processes' => [$pA]]);
$planCode = Plans::get($plan)['code'];
test('plan kodu PLN-YIL-NNN, taslak açılır', fn () => ok((bool) preg_match('/^PLN-\d{4}-001$/', $planCode) && Plans::get($plan)['status'] === 'draft'));
test('adımsız plan onaya gönderilemez (veritabanı)', fn () => throws(fn () => Plans::submit($plan), 'Adım'));
test('adımlar aşama içinde sıralanır, yer değiştirir', function () use ($plan) {
    Plans::saveStep($plan, null, ['phase' => 'recover', 'action' => 'ERP\'yi geri yükle', 'within_hours' => '3']);
    Plans::saveStep($plan, null, ['phase' => 'activate', 'action' => 'Ekibi topla']);
    Plans::saveStep($plan, null, ['phase' => 'activate', 'action' => 'Durumu değerlendir']);
    throws(fn () => Plans::saveStep($plan, null, ['phase' => 'x', 'action' => 'a']), 'Aşama');
    $s = Plans::steps($plan);
    ok(count($s['activate']) === 2 && $s['activate'][0]['action'] === 'Ekibi topla');
    Plans::moveStep($plan, (int) $s['activate'][1]['id'], -1);
    ok(Plans::steps($plan)['activate'][0]['action'] === 'Durumu değerlendir');
});
test('plan sorumlusu kendi planını onaylayamaz; onayda sürüm kopyası alınır', function () use ($plan, $editor, $admin) {
    Plans::submit($plan);
    throws(fn () => Plans::approve($plan, (int) $editor['id']), 'kendi');
    Plans::approve($plan, (int) $admin['id']);
    $v = Plans::versions($plan);
    ok(Plans::get($plan)['status'] === 'approved' && count($v) === 1 && (int) $v[0]['version'] === 1);
    ok(Plans::version($plan, 1)['snapshot'] !== null);
});
test('onaylı plan, adımları ve süreçleri değiştirilemez; sürüm kopyası değiştirilemez (veritabanı)', function () use ($plan) {
    throws(fn () => Plans::save($plan, ['title' => 'Y', 'scenario' => 'it_outage']), 'Onaylı');
    throws(fn () => Db::exec('UPDATE plans SET title = ? WHERE id = ?', ['Y', $plan]), 'Onaylı');
    throws(fn () => Db::exec('UPDATE plan_steps SET action = ? WHERE plan_id = ?', ['Y', $plan]), 'Onaylı');
    throws(fn () => Db::exec('DELETE FROM plan_processes WHERE plan_id = ?', [$plan]), 'Onaylı');
    throws(fn () => Db::exec('UPDATE plan_versions SET version = 9 WHERE plan_id = ?', [$plan]), 'değiştirilemez');
    throws(fn () => Db::exec('DELETE FROM plan_versions WHERE plan_id = ?', [$plan]), 'silinemez');
});
test('onaylı süreç onaylı plandaysa "planı yok" açığı kalkar', fn () => ok(!in_array('no_plan', array_column(Gaps::all($pA), 'code'), true)));
test('yeni sürüm: gerekçe zorunlu, sürüm numarası artar, eski sürüm korunur', function () use ($plan, $admin) {
    throws(fn () => Plans::reopen($plan, ''), 'neyin');
    Plans::reopen($plan, 'Telefon numaraları değişti');
    ok(Plans::get($plan)['status'] === 'draft' && (int) Plans::get($plan)['version'] === 2);
    Plans::saveStep($plan, null, ['phase' => 'resume', 'action' => 'Kayıtları kapat']);
    Plans::submit($plan);
    Plans::approve($plan, (int) $admin['id']);
    ok(count(Plans::versions($plan)) === 2 && Plans::version($plan, 1) !== null);
});
test('onaylı ama tatbik edilmemiş plan açık sayılır', fn () => ok(in_array('plan_not_exercised', array_column(Gaps::plans($plan), 'code'), true)));

echo "\nÇağrı listesi\n";
$c1 = Contacts::save(null, ['name' => 'Lider', 'role' => 'Kriz ekibi lideri', 'team' => 'crisis', 'phone' => '0532 000 00 01']);
$c2 = Contacts::save(null, ['name' => 'BT', 'role' => 'BT müdürü', 'team' => 'it', 'phone' => '0532 000 00 02', 'caller_id' => (string) $c1]);
$c3 = Contacts::save(null, ['name' => 'Uzman', 'role' => 'Sistem', 'team' => 'it', 'phone' => '0532 000 00 03', 'caller_id' => (string) $c2]);
test('telefon biçimi ve zorunlu alanlar', function () {
    throws(fn () => Contacts::save(null, ['name' => 'A', 'role' => 'B', 'phone' => 'ara beni']), 'Telefon');
    throws(fn () => Contacts::save(null, ['name' => 'A', 'role' => '', 'phone' => '0532 000 00 00']), 'zorunlu');
});
test('çağrı ağacında döngü kurulamaz; kişi kendini arayamaz (veritabanı)', function () use ($c1, $c3) {
    throws(fn () => Contacts::save($c1, ['name' => 'Lider', 'role' => 'L', 'phone' => '0532 000 00 01', 'caller_id' => (string) $c3]), 'döngü');
    throws(fn () => Db::exec('UPDATE contacts SET caller_id = id WHERE id = ?', [$c1]), 'kendisini');
});
test('ağaç sırası ve derinlik', function () use ($c1, $c3) {
    $t = Contacts::tree();
    ok((int) $t[0][0]['id'] === $c1 && $t[0][1] === 0 && (int) $t[2][0]['id'] === $c3 && $t[2][1] === 2);
});
test('doğrulama tarihi eskiyince uyarılır', function () use ($c1) {
    ok(Contacts::isStale(null) && Contacts::isStale(date('Y-m-d', strtotime('-200 days'))) && !Contacts::isStale(date('Y-m-d')));
    ok(Contacts::verify([$c1]) === 1 && Contacts::get($c1)['verified_on'] === date('Y-m-d'));
});

echo "\nTatbikat ve bulgu\n";
$xCode = Exercises::save(null, ['title' => 'Masa başı', 'kind' => 'tabletop', 'plan_id' => (string) $plan, 'planned_on' => date('Y-m-d', strtotime('-2 days'))]);
$x = Exercises::byCode($xCode);
test('tatbikat planlanmış başlar; tarih, sonuç, özet olmadan tamamlanamaz (veritabanı)', function () use ($x) {
    ok($x['status'] === 'planned');
    throws(fn () => Db::exec("INSERT INTO exercises (code, title, kind, planned_on, status) VALUES ('TTB-X', 'x', 'tabletop', CURDATE(), 'done')"), 'planlanır');
    throws(fn () => Exercises::complete((int) $x['id'], ['held_on' => date('Y-m-d'), 'result' => 'pass'], []), 'özet');
    throws(fn () => Exercises::complete((int) $x['id'], ['held_on' => date('Y-m-d', strtotime('+2 days')), 'result' => 'pass', 'summary' => 'x'], []), 'ileride');
});
test('tamamlama: ölçülen süre kaydedilir, hedef aşıldıysa açık çıkar', function () use ($x, $pA) {
    Exercises::complete((int) $x['id'], ['held_on' => date('Y-m-d', strtotime('-1 day')), 'result' => 'partial', 'summary' => 'ERP 6 saatte döndü'], [$pA => '6'], [$pA => 'yavaş']);
    ok(Exercises::byCode($x['code'])['status'] === 'done' && count(Exercises::results((int) $x['id'])) === 1);
    ok(in_array('exercise_miss', array_column(Gaps::all($pA), 'code'), true));
    ok(!in_array('plan_not_exercised', array_column(Gaps::plans(), 'code'), true));
});
test('tamamlanan tatbikat ve sonuçları değiştirilemez (veritabanı)', function () use ($x, $pA) {
    throws(fn () => Db::exec('UPDATE exercises SET summary = ? WHERE id = ?', ['x', $x['id']]), 'değiştirilemez');
    throws(fn () => Db::exec('UPDATE exercise_results SET achieved_hours = 1 WHERE exercise_id = ?', [$x['id']]), 'değiştirilemez');
    throws(fn () => Db::exec('INSERT INTO exercise_results (exercise_id, process_id, achieved_hours) VALUES (?, ?, 1)', [$x['id'], $pA]));
});
test('iptal nedeni zorunlu', function () {
    $c = Exercises::save(null, ['title' => 'İptal', 'kind' => 'simulation', 'planned_on' => date('Y-m-d', strtotime('+9 days'))]);
    throws(fn () => Exercises::cancel((int) Exercises::byCode($c)['id'], ''), 'neden');
    Exercises::cancel((int) Exercises::byCode($c)['id'], 'Bayram');
    ok(Exercises::byCode($c)['status'] === 'cancelled');
});
$fCode = Findings::create(['exercise_id' => (string) $x['id'], 'title' => 'Yedek sunucu yok', 'severity' => 'high', 'owner_user_id' => (string) $owner['id'], 'due_on' => date('Y-m-d', strtotime('-1 day'))]);
test('bulgu: kaynağı belirlenir, tarihi geçen sayılır', function () use ($fCode, $x) {
    $f = Findings::byCode($fCode);
    ok($f['source'] === 'exercise' && (int) $f['exercise_id'] === (int) $x['id'] && $f['status'] === 'open');
    ok(count(Findings::all('overdue')) === 1 && count(Findings::all('mine', (int) Findings::byCode($fCode)['owner_user_id'])) === 1);
    throws(fn () => Db::exec("INSERT INTO findings (code, source, title) VALUES ('BLG-X', 'exercise', 'x')"), 'belirtilmeli');
});
test('bulgu not olmadan kapanmaz; kapanan değiştirilemez (veritabanı)', function () use ($fCode) {
    $id = (int) Findings::byCode($fCode)['id'];
    throws(fn () => Findings::close($id, ''), 'ne yapıldığını');
    Findings::close($id, 'Yedek sunucu kuruldu');
    $f = Findings::byCode($fCode);
    ok($f['status'] === 'done' && $f['closed_at'] !== null);
    throws(fn () => Db::exec('UPDATE findings SET title = ? WHERE id = ?', ['x', $id]), 'değiştirilemez');
});

echo "\nKesinti\n";
$start = date('Y-m-d H:i', strtotime('-6 hours'));
$kCode = Incidents::declare(['title' => 'İnternet yok', 'scenario' => 'it_outage', 'severity' => 'major', 'started_at' => $start, 'processes' => [$pA]]);
$k = Incidents::byCode($kCode);
test('kesinti açılır, etkilenen süreç ve zaman çizelgesi yazılır', function () use ($k) {
    ok($k['status'] === 'open' && count(Incidents::processes((int) $k['id'])) === 1 && count(Incidents::events((int) $k['id'])) === 2);
    throws(fn () => Incidents::declare(['title' => 'Gelecek', 'scenario' => 'it_outage', 'started_at' => date('Y-m-d H:i', strtotime('+2 hours'))]), 'ileride');
});
test('zaman çizelgesi değiştirilemez ve silinemez (veritabanı)', function () use ($k) {
    throws(fn () => Db::exec('UPDATE incident_events SET note = ? WHERE incident_id = ?', ['x', $k['id']]), 'değiştirilemez');
    throws(fn () => Db::exec('DELETE FROM incident_events WHERE incident_id = ?', [$k['id']]), 'silinemez');
});
test('plan devreye alınır; RTO aşımı sayılır', function () use ($k, $plan) {
    Incidents::activatePlan((int) $k['id'], $plan, null);
    ok(count(Incidents::plans((int) $k['id'])) === 1);
    $row = array_values(array_filter(Incidents::all(), static fn ($i) => $i['id'] == $k['id']))[0];
    ok((int) $row['rto_miss_n'] === 1);
});
test('süreç dönmeden kesinti kapatılamaz; değerlendirme zorunlu (veritabanı)', function () use ($k) {
    throws(fn () => Incidents::close((int) $k['id'], ['resolved_at' => date('Y-m-d H:i'), 'lessons' => 'x']), 'geri gelmemiş');
    throws(fn () => Incidents::restore((int) $k['id'], (int) Incidents::processes((int) $k['id'])[0]['process_id'], date('Y-m-d H:i', strtotime('-8 hours'))), 'önce');
});
test('kapanış: süre hesaplanır, kapanan kayıt ve çizelgesi donar', function () use ($k, $pA) {
    Incidents::restore((int) $k['id'], $pA, date('Y-m-d H:i', strtotime('-1 hour')));
    throws(fn () => Incidents::close((int) $k['id'], ['resolved_at' => date('Y-m-d H:i'), 'lessons' => '']), 'değerlendirme');
    Incidents::close((int) $k['id'], ['resolved_at' => date('Y-m-d H:i'), 'lessons' => 'Yedek hat elle açıldı']);
    $c = Incidents::byCode($k['code']);
    ok($c['status'] === 'closed' && $c['closed_at'] !== null);
    throws(fn () => Db::exec('UPDATE incidents SET title = ? WHERE id = ?', ['x', $k['id']]), 'Kapanmış');
    throws(fn () => Incidents::event((int) $k['id'], 'geç not'), 'Kapanmış');
});
test('kesinti bulgusu kesintiye bağlanır', function () use ($k) {
    $f = Findings::byCode(Findings::create(['incident_id' => (string) $k['id'], 'title' => 'Yedek hat otomatik değil']));
    ok($f['source'] === 'incident' && (int) $f['incident_id'] === (int) $k['id']);
});

echo "\nPanel ve hatırlatma\n";
test('panel sayıları', function () {
    $s = Stats::summary();
    ok($s['processes'] >= 3 && $s['approved'] >= 1 && $s['plans_approved'] === 1 && $s['exercises_12m'] === 1 && $s['incidents_12m'] === 1, json_encode($s));
});
test('hatırlatma günleri', fn () => ok(Notify::due(date('Y-m-d', strtotime('+7 days'))) && !Notify::due(date('Y-m-d', strtotime('+8 days')))));
test('hatırlatma: e-posta kapalıyken atlanır, aynı gün tekrar yazılmaz', function () use ($owner) {
    Findings::create(['title' => 'Hatırlatılacak', 'owner_user_id' => (string) $owner['id'], 'due_on' => date('Y-m-d', strtotime('+7 days'))]);
    ok(isset(Notify::digestLines()[(int) $owner['id']]));
    $a = Notify::reminders();
    $b = Notify::reminders();
    ok($a['sent'] === 0 && $a['failed'] === 0 && $b['sent'] === 0, json_encode([$a, $b]));
});

echo "\nDavet ve parola\n";
test('davet: tek kullanımlık, yalnızca özeti saklanır, 12 karakter kuralı', function () use ($mk) {
    $u = $mk('davet@test.local', 'owner');
    $t = Users::invite((int) $u['id']);
    ok((int) Db::value('SELECT COUNT(*) FROM invites WHERE token_hash = ?', [hash('sha256', $t)]) === 1 && !Db::value('SELECT 1 FROM invites WHERE token_hash = ?', [$t]));
    throws(fn () => Users::acceptInvite($t, 'kisa', 'kisa'), '12');
    throws(fn () => Users::acceptInvite($t, 'uzun-bir-parola-1', 'uzun-bir-parola-2'), 'eşleşmiyor');
    Users::acceptInvite($t, 'uzun-bir-parola-1', 'uzun-bir-parola-1');
    ok(password_verify('uzun-bir-parola-1', (string) Db::value('SELECT password_hash FROM users WHERE id = ?', [$u['id']])));
    ok(Users::inviteUser($t) === null);
    throws(fn () => Users::acceptInvite($t, 'uzun-bir-parola-1', 'uzun-bir-parola-1'), 'süresi');
});
test('yeni davet eskisini geçersiz kılar; süresi dolan kullanılamaz', function () use ($mk) {
    $u = $mk('davet2@test.local', 'owner');
    $a = Users::invite((int) $u['id']);
    $b = Users::invite((int) $u['id']);
    ok(Users::inviteUser($a) === null && Users::inviteUser($b) !== null);
    Db::exec('UPDATE invites SET expires_at = NOW() - INTERVAL 1 MINUTE WHERE user_id = ?', [$u['id']]);
    ok(Users::inviteUser($b) === null);
});


echo "\nActive Directory / LDAP (sahte dizin)\n";
Config::set('ldap.enabled', true);
Config::set('ldap.role_map', ['CN=Dayanak-Sorumlu,OU=Gruplar,DC=t,DC=local' => 'editor', 'CN=Dayanak-Denetci,OU=Gruplar,DC=t,DC=local' => 'viewer']);
$dn = static fn (string $cn): string => "CN=$cn,OU=Personel,DC=t,DC=local";
Ldap::use(new FakeDirectory([
    'zarslan' => ['password' => 'p@ss', 'dn' => $dn('Zeynep Arslan'), 'email' => 'zeynep@test.local', 'name' => 'Zeynep Arslan', 'groups' => ['CN=Dayanak-Denetci,OU=Gruplar,DC=t,DC=local', 'cn=dayanak-sorumlu, ou=gruplar, dc=t, dc=local']],
    'grupsuz' => ['password' => 'p@ss', 'dn' => $dn('Grupsuz'), 'email' => 'grupsuz@test.local', 'name' => 'Grupsuz', 'groups' => []],
    'sahip' => ['password' => 'p@ss', 'dn' => $dn('Sahip'), 'email' => 'sahip@test.local', 'name' => 'Sahip', 'groups' => []],
]));
test('dizin girişi: en yüksek rol verilir, DN büyük/küçük harf ve boşluk duyarsız', function () {
    $u = Ldap::login('zarslan', 'p@ss');
    ok($u !== null && $u['role'] === 'editor' && $u['auth_source'] === 'ldap');
    ok(Ldap::login('zarslan', 'yanlis') === null);
});
test('grubu olmayan yeni kişi giremez; aynı e-postalı yerel hesap dizinle ele geçirilemez', function () {
    ok(Ldap::login('grupsuz', 'p@ss') === null && !Db::value("SELECT 1 FROM users WHERE email = 'grupsuz@test.local'"));
    ok(Ldap::login('sahip', 'p@ss') === null);
});
test('grubundan çıkarılan dizin kullanıcısı süreç sahibi rolüne iner', function () use ($dn) {
    Ldap::use(new FakeDirectory(['zarslan' => ['password' => 'p@ss', 'dn' => $dn('Zeynep Arslan'), 'email' => 'zeynep@test.local', 'name' => 'Zeynep Arslan', 'groups' => []]]));
    ok(Ldap::login('zarslan', 'p@ss')['role'] === 'owner');
});
test('dizine ulaşılamazsa giriş "ldap_down" döner', function () {
    Ldap::use(new FakeDirectory([], true));
    ok(Auth::attempt('zarslan', 'p@ss') === 'ldap_down');
});
Config::set('ldap.enabled', false);

// ------------------------------------------------------------------ Tanıtım verisi ve sayfalar
echo "\nTanıtım verisi\n";
reset_db();
test('tanıtım verisi boş veritabanına yüklenir', function () {
    $r = Demo::run('demo-parola-123');
    ok($r['processes'] === 10 && $r['plans'] === 4 && $r['findings'] >= 5, json_encode($r));
    ok((int) Db::value("SELECT COUNT(*) FROM processes WHERE status = 'approved'") === 8);
    ok((int) Db::value("SELECT COUNT(*) FROM plans WHERE status = 'approved'") === 2);
    ok((int) Db::value("SELECT COUNT(*) FROM incidents WHERE status = 'closed'") === 1);
    $codes = array_unique(array_column(Gaps::all(), 'code'));
    foreach (['rto_gap', 'rpo_gap', 'single_point', 'restore_untested', 'no_plan', 'exercise_miss', 'plan_not_exercised'] as $k) {
        ok(in_array($k, $codes, true), "$k yok");
    }
});
test('tanıtım verisi ikinci kez yüklenmez', fn () => throws(fn () => Demo::run('demo-parola-123'), 'kayıt var'));

echo "\nSayfalar (duman testi)\n";
// Yol dosyaları kendi değişkenlerini tanımlar; testin değişkenlerini ezmesinler.
$routes = (static function (): array {
    $r = require __DIR__ . '/../src/routes.php';
    foreach (glob(__DIR__ . '/../src/routes/*.php') as $file) {
        $r = array_merge($r, require $file);
    }
    return $r;
})();
$open = static function (string $p) use ($routes): string {
    [$path, $q] = array_pad(explode('?', $p, 2), 2, '');
    $_GET = [];
    parse_str($q, $_GET);
    try {
        foreach ($routes as [$m, $pattern, $handler]) {
            if ($m === 'GET' && preg_match('#^' . $pattern . '$#u', $path, $match)) {
                return (string) $handler(...array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY));
            }
        }
    } finally {
        $_GET = [];
    }
    throw new \RuntimeException("Yol yok: $path");
};
$post = static function (string $p, array $data) use ($routes): void {
    $_POST = $data;
    try {
        foreach ($routes as [$m, $pattern, $handler]) {
            if ($m === 'POST' && preg_match('#^' . $pattern . '$#u', $p, $match)) {
                try {
                    $handler(...array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY));
                } catch (\RuntimeException $e) {
                    if (!str_starts_with($e->getMessage(), 'Yönlendirme')) {
                        throw $e;
                    }
                }
                return;
            }
        }
        throw new \RuntimeException("Yol yok: $p");
    } finally {
        $_POST = [];
    }
};
$u = static fn (string $email): array => Db::one('SELECT * FROM users WHERE email = ?', [$email]);
$one = static fn (string $sql): string => (string) Db::value($sql);
$pid = $one("SELECT id FROM processes WHERE name = 'Sipariş alma ve faturalama'");
$draftPid = $one("SELECT id FROM processes WHERE status = 'draft' LIMIT 1");
$rid = $one("SELECT id FROM resources WHERE kind = 'system' LIMIT 1");
$plan1 = $one("SELECT code FROM plans WHERE status = 'approved' ORDER BY id LIMIT 1");
$planDraft = $one("SELECT code FROM plans WHERE status = 'draft' LIMIT 1");
$planSub = $one("SELECT code FROM plans WHERE status = 'submitted' LIMIT 1");
$stepId = $one("SELECT s.id FROM plan_steps s JOIN plans p ON p.id = s.plan_id WHERE p.status = 'draft' LIMIT 1");
$xDone = $one("SELECT code FROM exercises WHERE status = 'done' LIMIT 1");
$xPlanned = $one("SELECT code FROM exercises WHERE status = 'planned' LIMIT 1");
$inc = $one('SELECT code FROM incidents LIMIT 1');
$fOpen = $one("SELECT code FROM findings WHERE status = 'open' LIMIT 1");
$fDone = $one("SELECT code FROM findings WHERE status = 'done' LIMIT 1");
$cid = $one('SELECT id FROM contacts LIMIT 1');

Auth::actAs($u('selin.celik@ornek.local'));
$_SESSION['invite_links'] = [['name' => 'Ali', 'email' => 'ali@x', 'url' => 'https://dayanak.test/set-password/' . str_repeat('a', 48)]];
$pages = ['/', '/search?q=erp', '/search?q=0532', '/search', '/gaps', '/gaps?code=rto_gap', '/report',
    '/processes', '/processes?show=all', '/processes/new', "/processes/$pid", "/processes/$draftPid", "/processes/$draftPid/edit",
    '/resources', '/resources?kind=supplier', '/resources/new', "/resources/new?kind=system&process=$pid", "/resources/$rid", "/resources/$rid/edit",
    '/plans', "/plans/new?process=$pid", "/plans/$plan1", "/plans/$planDraft", "/plans/$planDraft?step=$stepId", "/plans/$planDraft/edit", "/plans/$planSub",
    "/plans/$plan1/print", "/plans/$planDraft/print", "/plans/$plan1/v/1",
    '/contacts', '/contacts/print', '/contacts/new', "/contacts/$cid/edit",
    '/exercises', '/exercises/new', "/exercises/$xDone", "/exercises/$xPlanned", "/exercises/$xPlanned/edit",
    '/incidents', '/incidents/new', "/incidents/$inc",
    '/findings', '/findings?show=overdue', '/findings?show=done', '/findings?show=mine', '/findings?show=all', "/findings/$fOpen", "/findings/$fDone",
    '/integrations', '/users', '/settings', '/setup', '/audit', '/me/security'];
foreach ($pages as $p) {
    test("GET $p", function () use ($open, $p) {
        $html = $open($p);
        ok(str_contains($html, '</html>') && !str_contains($html, 'Warning:') && !str_contains($html, 'Deprecated:'), 'sayfa eksik ya da uyarı içeriyor');
    });
}
test('davet bağlantıları bir kez gösterilir', function () use ($open) {
    $_SESSION['invite_links'] = [['name' => 'Ali', 'email' => 'ali@x', 'url' => 'https://dayanak.test/set-password/x']];
    ok(str_contains($open('/'), 'set-password/x') && !str_contains($open('/'), 'set-password/x'));
});
test('arama: süreç, kaynak ve telefon bulunur', function () use ($open) {
    ok(str_contains($open('/search?q=sipari'), 'Sipariş alma') && str_contains($open('/search?q=Logo'), 'ERP (Logo Tiger)') && str_contains($open('/search?q=555 20 07'), 'Burak'));
});
test('rapor: süreç, plan, tatbikat ve kesinti bölümleri', function () use ($open) {
    $h = $open('/report');
    foreach (['Süreçler ve kurtarma hedefleri', 'Planlar', 'tatbikatları', 'kesintileri', 'Açık bulgular', 'Merkez ofiste internet kesintisi'] as $s) {
        ok(str_contains($h, $s), "$s yok");
    }
});
test('statik dosya klasörü uygulama yollarıyla çakışmaz', function () use ($routes) {
    foreach ($routes as [, $pattern]) {
        ok(!str_starts_with(ltrim($pattern, '#~^'), '/static'), "yol /static ile başlıyor: $pattern");
    }
});
test('bilinmeyen plan ve kesinti 404', function () use ($open) {
    throws(fn () => $open('/plans/PLN-2026-999'), 'bulunamadı');
    throws(fn () => $open('/incidents/KSN-2026-9999'), 'bulunamadı');
});
test('parola belirleme sayfası: geçersiz bağlantıda uyarı', fn () => ok(str_contains($open('/set-password/' . str_repeat('b', 48)), 'geçersiz')));

echo "\nYetkiler\n";
Auth::actAs($u('mehmet.kaya@ornek.local'));
$mine = $one("SELECT p.id FROM processes p JOIN users u ON u.id = p.owner_user_id WHERE u.email = 'mehmet.kaya@ornek.local' AND p.status = 'approved' LIMIT 1");
$notMine = $one("SELECT p.id FROM processes p JOIN users u ON u.id = p.owner_user_id WHERE u.email = 'ayse.demir@ornek.local' LIMIT 1");
test('süreç sahibi her şeyi görür; plan, kaynak, kullanıcı ve ayarları değiştiremez', function () use ($open, $plan1, $rid, $pid) {
    foreach (['/', '/processes', "/processes/$pid", '/plans', "/plans/$plan1", '/gaps', '/findings?show=mine'] as $p) {
        ok(str_contains($open($p), '</html>'), $p);
    }
    foreach (['/plans/new', "/plans/$plan1/edit", "/resources/$rid/edit", '/contacts/new', '/exercises/new', '/users', '/settings', '/integrations'] as $p) {
        throws(fn () => $open($p), '', $p);
    }
});
test('süreç sahibi yalnızca kendi sürecini düzenler; sahipliği devredemez', function () use ($open, $post, $mine, $notMine, $u, $imp) {
    throws(fn () => $open("/processes/$notMine/edit"));
    $post("/processes/$mine/reopen", ['reason' => 'Test']);
    ok(Processes::get((int) $mine)['status'] === 'draft');
    $before = Processes::get((int) $mine);
    $post("/processes/$mine", ['name' => $before['name'], 'owner_user_id' => (string) $u('ayse.demir@ornek.local')['id'], 'mtpd_hours' => '24', 'rto_hours' => '6', 'rpo_hours' => '1', 'impact' => $imp()]);
    $after = Processes::get((int) $mine);
    ok((int) $after['owner_user_id'] === (int) $before['owner_user_id'] && (float) $after['rto_hours'] === 6.0, json_encode($after));
    throws(fn () => $post("/processes/$notMine", ['name' => 'Ele geçir']));
});
test('süreç sahibi kendi analizini onaylayamaz', function () use ($post, $mine) {
    $post("/processes/$mine/submit", []);
    throws(fn () => $post("/processes/$mine/approve", []));
    ok(Processes::get((int) $mine)['status'] === 'submitted');
});
test('süreç sahibi kendi bulgusunu kapatır, başkasınınkini kapatamaz', function () use ($post, $u) {
    $m = Db::one("SELECT f.* FROM findings f JOIN users u ON u.id = f.owner_user_id WHERE u.email = 'mehmet.kaya@ornek.local' AND f.status = 'open' LIMIT 1");
    $o = Db::one("SELECT f.* FROM findings f JOIN users u ON u.id = f.owner_user_id WHERE u.email = 'selin.celik@ornek.local' AND f.status = 'open' LIMIT 1");
    $post("/findings/{$m['code']}/close", ['closure_note' => 'İkinci hat siparişi verildi']);
    ok(Findings::byCode($m['code'])['status'] === 'done');
    throws(fn () => $post("/findings/{$o['code']}/close", ['closure_note' => 'x']));
    ok(Findings::byCode($o['code'])['status'] === 'open');
});
Auth::actAs($u('ic.denetim@ornek.local'));
test('denetçi her şeyi görür, hiçbir şey değiştiremez', function () use ($open, $post, $pid, $plan1, $inc, $fOpen) {
    foreach (['/', "/processes/$pid", "/plans/$plan1", "/incidents/$inc", '/report', '/audit'] as $p) {
        ok(str_contains($open($p), '</html>'), $p);
    }
    foreach (['/processes/new', "/processes/$pid/edit", '/plans/new', '/incidents/new', '/users', '/settings'] as $p) {
        throws(fn () => $open($p));
    }
    throws(fn () => $post('/incidents', ['title' => 'x', 'scenario' => 'it_outage']));
    throws(fn () => $post("/findings/$fOpen/close", ['closure_note' => 'x']));
});

Auth::actAs($u('selin.celik@ornek.local'));
test('yönetici başkasının iki aşamalı doğrulamasını sıfırlar, kendisininkini sıfırlayamaz', function () use ($post, $u) {
    $z = $u('zeynep.arslan@ornek.local');
    $me = $u('selin.celik@ornek.local');
    Db::exec("UPDATE users SET totp_enabled = 1, totp_secret = 'ABCDEFGHIJKLMNOP' WHERE id IN (?, ?)", [$z['id'], $me['id']]);
    $post("/users/{$z['id']}/2fa-reset", []);
    $post("/users/{$me['id']}/2fa-reset", []);
    ok((int) $u('zeynep.arslan@ornek.local')['totp_enabled'] === 0 && $u('zeynep.arslan@ornek.local')['totp_secret'] === null);
    ok((int) $u('selin.celik@ornek.local')['totp_enabled'] === 1);
    ok((bool) Db::value("SELECT 1 FROM audit_log WHERE action = 'user.2fa_reset' AND entity_id = ?", [(string) $z['id']]));
    Db::exec('UPDATE users SET totp_enabled = 0, totp_secret = NULL WHERE id = ?', [$me['id']]);
    $_SESSION['flash'] = [];
});
test('kesinti akışı yollar üzerinden: aç, süreç ekle, not, döndü, kapat', function () use ($post, $pid) {
    $before = (int) Db::value('SELECT COUNT(*) FROM incidents');
    $post('/incidents', ['title' => 'Elektrik kesintisi', 'scenario' => 'site_loss', 'severity' => 'minor', 'started_at' => date('Y-m-d\TH:i', strtotime('-2 hours'))]);
    $code = (string) Db::value('SELECT code FROM incidents ORDER BY id DESC LIMIT 1');
    ok((int) Db::value('SELECT COUNT(*) FROM incidents') === $before + 1);
    $post("/incidents/$code/processes", ['process_id' => $pid, 'at' => date('Y-m-d\TH:i', strtotime('-2 hours'))]);
    $post("/incidents/$code/events", ['note' => 'Jeneratör çalıştı', 'at' => date('Y-m-d\TH:i', strtotime('-1 hour'))]);
    $post("/incidents/$code/processes/$pid/restore", ['at' => date('Y-m-d\TH:i', strtotime('-30 minutes'))]);
    $post("/incidents/$code/close", ['resolved_at' => date('Y-m-d\TH:i'), 'lessons' => 'Jeneratör yakıtı kontrol edilmeli']);
    ok(Incidents::byCode($code)['status'] === 'closed' && count(Incidents::events((int) Incidents::byCode($code)['id'])) >= 5);
    $_SESSION['flash'] = [];
});

echo "\n" . ($failed ? "\033[31m$failed başarısız\033[0m, " : '') . "$passed başarılı\n";
exit($failed ? 1 : 0);
