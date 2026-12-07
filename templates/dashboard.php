<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
use Dayanak\Gaps;
$crit = array_values(array_filter($gaps, static fn ($g) => $g['level'] === 'crit'));
$warnN = count($gaps) - count($crit);
$hasMine = $mine['processes'] || $mine['plans'] || $mine['findings'];
?>
<div class="page-head">
  <div>
    <h1>Panel</h1>
    <p class="muted"><?= e(setting('org_name')) ?> · <?= $s['processes'] ?> süreç · <?= $s['resources'] ?> kaynak · <?= $s['plans'] ?> plan</p>
  </div>
  <div class="actions">
    <?php if (Auth::can('act')): ?><a class="btn" href="/incidents/new"><?= icon('alert') ?> Kesinti kaydı aç</a><?php endif; ?>
    <?php if (Auth::can('edit')): ?><a class="btn btn-primary" href="/processes/new">Süreç ekle</a><?php endif; ?>
  </div>
</div>

<?php foreach ($incidents as $i): ?>
<section class="card card-warn setup-banner">
  <div><h2><?= icon('alert') ?> Süren kesinti: <?= e($i['title']) ?></h2>
    <p class="muted small"><?= e($i['code']) ?> · <?= e(Dayanak::SEVERITIES[$i['severity']]) ?> · <?= e(fmt_date($i['started_at'], true)) ?> başladı, <?= e(fmt_hours(hours_between($i['started_at'], date('Y-m-d H:i:s')))) ?> geçti</p></div>
  <a class="btn btn-primary" href="/incidents/<?= e($i['code']) ?>">Kayda git →</a>
</section>
<?php endforeach; ?>

<?php if ($awaiting['processes'] || $awaiting['plans']): ?>
<section class="card card-accent">
  <h2>Onayınızı bekleyenler</h2>
  <ul class="issue-list">
    <?php foreach ($awaiting['processes'] as $p): ?><li><span class="badge t-part">Analiz</span><span><a href="/processes/<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a> <span class="muted small">· <?= e($p['owner_name'] ?? '—') ?> · <?= e(fmt_date($p['submitted_at'])) ?></span></span></li><?php endforeach; ?>
    <?php foreach ($awaiting['plans'] as $p): ?><li><span class="badge t-part">Plan</span><span><a href="/plans/<?= e($p['code']) ?>"><?= e($p['code']) ?> <?= e($p['title']) ?></a> <span class="muted small">· sürüm <?= (int) $p['version'] ?> · <?= e($p['owner_name'] ?? '—') ?></span></span></li><?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php if ($hasMine): ?>
<section class="card card-accent">
  <h2>Sizi bekleyenler</h2>
  <ul class="issue-list">
    <?php foreach ($mine['processes'] as $p): ?><li><span class="badge t-muted">Analiz</span><span><a href="/processes/<?= (int) $p['id'] ?>/edit"><?= e($p['name']) ?></a> <span class="muted small">· taslak: doldurup onaya gönderin</span></span></li><?php endforeach; ?>
    <?php foreach ($mine['plans'] as $p): ?><li><span class="badge t-muted">Plan</span><span><a href="/plans/<?= e($p['code']) ?>"><?= e($p['code']) ?> <?= e($p['title']) ?></a> <span class="muted small">· taslak</span></span></li><?php endforeach; ?>
    <?php foreach ($mine['findings'] as $f): ?><li><?= status_badge('severity', $f['severity']) ?><span><a href="/findings/<?= e($f['code']) ?>"><?= e($f['code']) ?> <?= e($f['title']) ?></a>
      <span class="small <?= is_overdue($f['due_on']) ? 'warn-text' : 'muted' ?>">· <?= $f['due_on'] ? 'son tarih ' . e(fmt_date($f['due_on'])) : 'tarihsiz' ?></span></span></li><?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<?php if (!$s['processes']): ?>
<section class="card">
  <h2>Nasıl başlanır?</h2>
  <ol class="start-steps">
    <li><b>Süreçleri ekleyin.</b> Kurumun yaptığı işleri yazın (ör. "Sipariş alma ve faturalama", "Bordro") ve her birine bir sahip atayın. <?= Auth::can('edit') ? '<a href="/processes/new">Süreç ekle</a>' : '' ?></li>
    <li><b>Etki analizini doldurun.</b> Süreç sahibi, iş durursa 4 saat, 1 gün, 3 gün, 1 hafta sonunda ne olacağını puanlar ve kurtarma süresi hedefini (RTO) yazar.</li>
    <li><b>Bağımlılıkları ekleyin.</b> Süreç hangi sistemlere, tedarikçilere, kişilere ve yerlere bağlı? Kaynağın kurtarma süresi hedefi tutmazsa Açıklar sayfasında görünür.</li>
    <li><b>Planı yazın, çağrı listesini doldurun, tatbik edin.</b> Onaylı planın basılı kopyası kesintide sistemler yokken elinizde olur.</li>
  </ol>
</section>
<?php endif; ?>

<section class="kpis five">
  <a class="kpi <?= $crit ? 'kpi-crit' : '' ?>" href="/gaps"><span class="kpi-label">Açıklar</span><span class="kpi-value"><?= count($crit) ?></span>
    <span class="kpi-note">hedefi tutmayan bağımlılık ya da planı olmayan süreç · <?= $warnN ?> uyarı daha</span></a>
  <a class="kpi" href="/processes"><span class="kpi-label">Onaylı analiz</span><span class="kpi-value"><?= $s['approved'] ?><small class="muted"> / <?= $s['processes'] ?></small></span>
    <span class="kpi-note"><?= $s['critical'] ?> kritik süreç (4 saat içinde dönmeli)<?= $s['submitted'] ? ' · ' . $s['submitted'] . ' onay bekliyor' : '' ?></span></a>
  <a class="kpi" href="/plans"><span class="kpi-label">Onaylı plan</span><span class="kpi-value"><?= $s['plans_approved'] ?><small class="muted"> / <?= $s['plans'] ?></small></span>
    <span class="kpi-note"><?= $s['plans_submitted'] ? $s['plans_submitted'] . ' plan onay bekliyor' : 'Basılı kopyalar kriz ekibinde olmalı' ?></span></a>
  <a class="kpi <?= $s['exercises_12m'] ? '' : 'kpi-warn' ?>" href="/exercises"><span class="kpi-label">Son 12 ayda tatbikat</span><span class="kpi-value"><?= $s['exercises_12m'] ?></span>
    <span class="kpi-note"><?= $s['incidents_12m'] ?> gerçek kesinti yaşandı</span></a>
  <a class="kpi <?= $s['findings_overdue'] ? 'kpi-warn' : '' ?>" href="/findings"><span class="kpi-label">Açık bulgu</span><span class="kpi-value"><?= $s['findings_open'] ?></span>
    <span class="kpi-note"><?= $s['findings_overdue'] ? $s['findings_overdue'] . ' tanesinin tarihi geçti' : 'Tarihi geçen yok' ?></span></a>
</section>

<div class="grid-2 wide-left">
  <section class="card">
    <div class="section-head"><h2>Önce bunlar</h2><a class="btn btn-sm" href="/gaps">Tüm açıklar</a></div>
    <?php if (!$crit): ?>
      <p class="ok-text small"><?= icon('check') ?> <?= $s['processes'] ? 'Hedefi tutmayan bağımlılık ya da planı olmayan onaylı süreç yok.' : 'Henüz analiz yok.' ?></p>
    <?php else: ?>
      <ul class="issue-list">
        <?php foreach (array_slice($crit, 0, 8) as $g): ?>
          <li><span class="badge t-crit"><?= e(Gaps::LABELS[$g['code']]) ?></span><span class="small"><?= e($g['text']) ?>
            <?= $g['process_id'] ? '<a href="/processes/' . $g['process_id'] . '">Süreç →</a>' : '' ?></span></li>
        <?php endforeach; ?>
      </ul>
      <?php if (count($crit) > 8): ?><p class="muted small"><?= count($crit) - 8 ?> açık daha var.</p><?php endif; ?>
    <?php endif; ?>
  </section>

  <section class="card">
    <div class="section-head"><h2>Yaklaşan tatbikatlar</h2><?php if (Auth::can('edit')): ?><a class="btn btn-sm" href="/exercises/new">Planla</a><?php endif; ?></div>
    <?php if (!$upcoming): ?>
      <p class="muted small">Planlanmış tatbikat yok.</p>
    <?php else: ?>
      <table class="list compact"><tbody>
        <?php foreach ($upcoming as $x): $left = days_until($x['planned_on']); ?>
          <tr><td><a href="/exercises/<?= e($x['code']) ?>"><?= e($x['title']) ?></a><div class="muted small"><?= e(Dayanak::EXERCISE_KINDS[$x['kind']][0]) ?><?= $x['plan_code'] ? ' · ' . e($x['plan_code']) : '' ?></div></td>
            <td class="small nowrap"><?= e(fmt_date($x['planned_on'])) ?><div class="<?= $left < 0 ? 'warn-text' : 'muted' ?>"><?= $left < 0 ? -$left . ' gün geçti' : ($left === 0 ? 'bugün' : "$left gün kaldı") ?></div></td></tr>
        <?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
    <h3>Çağrı listesi</h3>
    <p class="small <?= $s['contacts_stale'] ? 'warn-text' : 'muted' ?>"><?= $s['contacts'] ?> kişi<?= $s['contacts_stale'] ? ' · ' . $s['contacts_stale'] . ' kişinin numarası ' . (int) setting('contact_verify_days', '180') . ' günden uzun süredir doğrulanmadı' : ', hepsinin numarası doğrulanmış' ?>. <a href="/contacts">Listeye git</a></p>
  </section>
</div>
