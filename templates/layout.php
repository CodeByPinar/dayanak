<?php
use Dayanak\Auth;
use Dayanak\Db;
$me = Auth::user();
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
// Gruplu kenar çubuğu: [başlık => [href => [etiket, yetki, rozet-anahtarı, ikon]]]
$groups = [
    'Genel' => [
        '/'       => ['Panel', 'view', null, 'home'],
        '/gaps'   => ['Açıklar', 'view', null, 'radar'],
        '/report' => ['Rapor', 'view', null, 'print'],
    ],
    'Analiz' => [
        '/processes' => ['Süreçler', 'view', 'drafts', 'grid'],
        '/resources' => ['Kaynaklar', 'view', null, 'server'],
    ],
    'Hazırlık' => [
        '/plans'     => ['Planlar', 'view', null, 'doc'],
        '/contacts'  => ['Çağrı listesi', 'view', null, 'phone'],
        '/exercises' => ['Tatbikatlar', 'view', null, 'flag'],
    ],
    'Olaylar' => [
        '/incidents' => ['Kesintiler', 'view', 'incidents', 'alert'],
        '/findings'  => ['Bulgular', 'view', 'findings', 'list'],
    ],
    'Yönetim' => [
        '/users'        => ['Kullanıcılar', 'admin', null, 'shield'],
        '/settings'     => ['Ayarlar', 'admin', null, 'sliders'],
        '/integrations' => ['Bağlantılar', 'admin', null, 'link'],
        '/audit'        => ['Denetim izi', 'view', null, 'history'],
    ],
];
$badges = [];
if ($me) {
    // Kenar çubuğu sayaçları: tek sorgu.
    $b = Db::one(
        "SELECT (SELECT COUNT(*) FROM incidents WHERE status = 'open') AS incidents,
                (SELECT COUNT(*) FROM findings WHERE status = 'open' AND due_on < CURDATE()) AS findings,
                (SELECT COUNT(*) FROM processes WHERE is_active = 1 AND status = 'draft' AND owner_user_id = ?) AS drafts", [$me['id']]
    );
    $badges = array_map('intval', $b ?? []);
}
$inviteLinks = $_SESSION['invite_links'] ?? [];
unset($_SESSION['invite_links']);
// En uzun eşleşen bağlantı etkin sayılır.
$best = '';
foreach ($groups as $items) {
    foreach (array_keys($items) as $href) {
        $hit = $href === '/' ? $path === '/' : ($path === $href || str_starts_with($path, $href . '/') || str_starts_with($path, $href . '.'));
        if ($hit && strlen($href) > strlen($best)) {
            $best = $href;
        }
    }
}
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title><?= e($title ?? 'Dayanak') ?> · Dayanak</title>
<script src="/static/theme.js"></script>
<link rel="stylesheet" href="/static/app.css">
<link rel="icon" href="/static/favicon.svg" type="image/svg+xml">
<script src="/static/app.js" defer></script>
</head>
<body>
<a class="skip" href="#icerik">İçeriğe geç</a>
<div class="shell<?= $me ? '' : ' no-side' ?>">
<?php if ($me): ?>
  <aside class="side" id="yan-menu">
    <a class="brand" href="/">
      <span class="brand-mark">D</span>
      <span class="brand-text"><b>Dayanak</b><small><?= e(setting('org_name')) ?></small></span>
    </a>
    <nav class="side-nav" aria-label="Ana menü">
      <?php foreach ($groups as $g => $items):
        $visible = array_filter($items, static fn ($i) => Auth::can($i[1]));
        if (!$visible) continue; ?>
        <div class="side-group">
          <p class="side-title"><?= e($g) ?></p>
          <?php foreach ($visible as $href => [$label, $_, $badge, $ic]): $n = $badge ? ($badges[$badge] ?? 0) : 0; ?>
            <a href="<?= e($href) ?>"<?= $best === $href ? ' class="on" aria-current="page"' : '' ?>>
              <?= icon($ic) ?>
              <span class="lbl"><?= e($label) ?></span>
              <?php if ($n): ?><span class="side-badge<?= $badge === 'incidents' ? '' : ' soft' ?>"><?= $n ?></span><?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </nav>
    <p class="side-foot">İş sürekliliği · v<?= e(DAYANAK_VERSION) ?></p>
  </aside>
  <button class="scrim" type="button" data-menu aria-label="Menüyü kapat" tabindex="-1"></button>
<?php endif; ?>
  <div class="main">
    <?php if ($me): ?>
    <header class="top">
      <button class="icon-btn menu-btn" type="button" data-menu aria-controls="yan-menu" aria-label="Menü"><?= icon('menu') ?></button>
      <form class="top-search" method="get" action="/search" role="search">
        <?= icon('search') ?>
        <input type="search" name="q" placeholder="Ara: süreç, sistem, plan, kişi, telefon…" aria-label="Ara" value="<?= e($path === '/search' ? query('q') : '') ?>">
      </form>
      <div class="top-right">
        <button class="icon-btn theme-btn" type="button" data-theme-toggle aria-label="Açık / koyu tema" title="Açık / koyu tema"><?= icon('moon', 'only-light') ?><?= icon('sun', 'only-dark') ?></button>
        <a class="who" href="/me/security" title="Hesap ve güvenlik">
          <span class="avatar"><?= e(initials($me['name'])) ?></span>
          <span class="who-text"><b><?= e($me['name']) ?></b><small><?= e(ROLES[$me['role']]) ?><?= (int) ($me['totp_enabled'] ?? 0) ? ' · 2FA' : '' ?></small></span>
        </a>
        <form method="post" action="/logout"><?= csrf_field() ?><button class="icon-btn" aria-label="Çıkış" title="Çıkış"><?= icon('logout') ?></button></form>
      </div>
    </header>
    <?php endif; ?>
    <main class="wrap" id="icerik">
      <?php foreach (take_flashes() as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>" role="status"><?= icon($f['type'] === 'ok' ? 'check' : 'alert') ?><span><?= e($f['message']) ?></span></div>
      <?php endforeach; ?>
      <?php if ($inviteLinks): ?>
        <section class="card card-warn token-once">
          <h2>Parola belirleme bağlantıları</h2>
          <p class="small">E-posta gönderimi kapalı olduğu için bu bağlantıları kendiniz iletin. Her bağlantı 7 gün geçerli ve tek kullanımlık. <b>Bu liste bir daha gösterilmez.</b> Kaybolursa Kullanıcılar sayfasından yeni bağlantı üretebilirsiniz.</p>
          <table class="list compact"><tbody>
            <?php foreach ($inviteLinks as $l): ?><tr><td><?= e($l['name']) ?><div class="muted small"><?= e($l['email']) ?></div></td><td><code class="secret"><?= e($l['url']) ?></code></td></tr><?php endforeach; ?>
          </tbody></table>
        </section>
      <?php endif; ?>
      <?= $content ?>
    </main>
    <footer class="foot muted">Dayanak <?= e(DAYANAK_VERSION) ?> · iş sürekliliği · <?= e(setting('org_name')) ?></footer>
  </div>
</div>
</body>
</html>
