<?php
use Dayanak\Dayanak;
use Dayanak\Gaps;
$byProc = Gaps::countByProcess($gaps);
?>
<article class="doc land">
  <header class="doc-head">
    <div>
      <p class="doc-org"><?= e(setting('org_name')) ?></p>
      <h1>İş sürekliliği raporu</h1>
      <p class="doc-sub">Etki analizi, planlar, tatbikatlar ve kesintiler · <?= e(fmt_date($since)) ?> – <?= e(date('d.m.Y')) ?></p>
    </div>
    <table class="doc-meta">
      <tr><th>Basım</th><td><?= e(date('d.m.Y H:i')) ?></td></tr>
      <tr><th>Hazırlayan</th><td><?= e(\Dayanak\Auth::user()['name'] ?? '') ?></td></tr>
    </table>
  </header>

  <h2>Özet</h2>
  <table class="grid kpi-grid">
    <thead><tr><th>Süreç</th><th>Analizi onaylı</th><th>Kritik (RTO ≤ 4 sa)</th><th>Onaylı plan</th><th>Tatbikat (12 ay)</th><th>Kesinti (12 ay)</th><th>Açık bulgu</th><th>Tarihi geçen bulgu</th><th>Açık</th></tr></thead>
    <tbody><tr><td><?= $s['processes'] ?></td><td><?= $s['approved'] ?></td><td><?= $s['critical'] ?></td><td><?= $s['plans_approved'] ?> / <?= $s['plans'] ?></td><td><?= $s['exercises_12m'] ?></td><td><?= $s['incidents_12m'] ?></td><td><?= $s['findings_open'] ?></td><td><?= $s['findings_overdue'] ?></td><td><?= count($gaps) ?></td></tr></tbody>
  </table>

  <h2>Süreçler ve kurtarma hedefleri</h2>
  <table class="grid">
    <thead><tr><th>Süreç</th><th>Birim</th><th>Sahibi</th><th>Öncelik</th><th>MTPD</th><th>RTO</th><th>RPO</th><th>Analiz</th><th>Onaylı plan</th><th>Açık</th></tr></thead>
    <tbody>
    <?php foreach ($processes as $p): if (!$p['is_active']) continue; $t = Dayanak::tier($p['rto_hours'] === null ? null : (float) $p['rto_hours']); ?>
      <tr><td><b><?= e($p['name']) ?></b></td><td class="small"><?= e($p['department'] ?? '') ?></td><td class="small"><?= e($p['owner_name'] ?? '—') ?></td><td><?= e($t[0]) ?></td>
        <td class="num"><?= e(fmt_hours($p['mtpd_hours'])) ?></td><td class="num"><?= e(fmt_hours($p['rto_hours'])) ?></td><td class="num"><?= e(fmt_hours($p['rpo_hours'])) ?></td>
        <td><?= e(Dayanak::STATUSES[$p['status']]) ?><?= $p['status'] === 'approved' && $p['review_due'] ? '<div class="small">gözden geçirme ' . e(fmt_date($p['review_due'])) . '</div>' : '' ?></td>
        <td class="num"><?= (int) $p['plan_n'] ?: '<span class="bad">yok</span>' ?></td><td class="num"><?= !empty($byProc[$p['id']]) ? '<span class="bad">' . array_sum($byProc[$p['id']]) . '</span>' : '0' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <h2>Planlar</h2>
  <?php if (!$plans): ?><p>Plan yok.</p><?php else: ?>
  <table class="grid">
    <thead><tr><th>Plan</th><th>Senaryo</th><th>Durum</th><th>Sürüm</th><th>Sorumlu</th><th>Süreçler</th><th>Son tatbikat</th><th>Gözden geçirme</th></tr></thead>
    <tbody>
    <?php foreach ($plans as $p): ?>
      <tr><td class="code"><?= e($p['code']) ?></td><td><b><?= e($p['title']) ?></b><div class="small"><?= e(Dayanak::SCENARIOS[$p['scenario']] ?? '') ?></div></td><td><?= e(Dayanak::STATUSES[$p['status']] ?? $p['status']) ?></td>
        <td class="num"><?= (int) $p['version'] ?></td><td class="small"><?= e($p['owner_name'] ?? '—') ?></td><td class="small"><?= e($p['process_names'] ?? '') ?></td>
        <td><?= $p['last_exercise'] ? e(fmt_date($p['last_exercise'])) : '<span class="bad">hiç</span>' ?></td><td><?= e(fmt_date($p['review_due'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <h2>Son 12 ayın tatbikatları</h2>
  <?php if (!$exercises): ?><p class="bad">Son 12 ayda tamamlanmış tatbikat yok.</p><?php else: ?>
  <table class="grid">
    <thead><tr><th>Tatbikat</th><th>Tür</th><th>Plan</th><th>Tarih</th><th>Sonuç</th><th>Bulgu</th><th>Özet</th></tr></thead>
    <tbody>
    <?php foreach ($exercises as $x): ?>
      <tr><td class="code"><?= e($x['code']) ?></td><td><?= e(Dayanak::EXERCISE_KINDS[$x['kind']][0] ?? $x['kind']) ?></td><td class="code"><?= e($x['plan_code'] ?? '—') ?></td><td><?= e(fmt_date($x['held_on'])) ?></td>
        <td class="<?= $x['result'] === 'pass' ? 'ok' : 'bad' ?>"><?= e(Dayanak::RESULTS[$x['result']] ?? '') ?></td><td class="num"><?= (int) $x['finding_n'] ?></td><td class="small"><b><?= e($x['title']) ?></b> — <?= e($x['summary'] ?? '') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <h2>Son 12 ayın kesintileri</h2>
  <?php if (!$incidents): ?><p>Kayıtlı kesinti yok.</p><?php else: ?>
  <table class="grid">
    <thead><tr><th>Kayıt</th><th>Ne oldu</th><th>Önem</th><th>Başladı</th><th>Süre</th><th>Süreç</th><th>RTO aşılan</th><th>Durum</th></tr></thead>
    <tbody>
    <?php foreach ($incidents as $i): ?>
      <tr><td class="code"><?= e($i['code']) ?></td><td><b><?= e($i['title']) ?></b></td><td><?= e(Dayanak::SEVERITIES[$i['severity']] ?? '') ?></td><td><?= e(fmt_date($i['started_at'], true)) ?></td>
        <td class="num"><?= $i['resolved_at'] ? e(fmt_hours(hours_between($i['started_at'], $i['resolved_at']))) : 'sürüyor' ?></td><td class="num"><?= (int) $i['process_n'] ?></td>
        <td class="num"><?= (int) $i['rto_miss_n'] ? '<span class="bad">' . (int) $i['rto_miss_n'] . '</span>' : '0' ?></td><td><?= e(Dayanak::INCIDENT_STATUSES[$i['status']] ?? '') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <h2>Açık bulgular</h2>
  <?php if (!$findings): ?><p class="ok">Açık bulgu yok.</p><?php else: ?>
  <table class="grid">
    <thead><tr><th>Bulgu</th><th>Ne</th><th>Kaynak</th><th>Önem</th><th>Sorumlu</th><th>Son tarih</th></tr></thead>
    <tbody>
    <?php foreach ($findings as $f): ?>
      <tr><td class="code"><?= e($f['code']) ?></td><td><?= e($f['title']) ?></td><td class="small"><?= e(Dayanak::FINDING_SOURCES[$f['source']]) ?> <?= e($f['exercise_code'] ?? $f['incident_code'] ?? '') ?></td>
        <td><?= e(Dayanak::FINDING_SEVERITIES[$f['severity']] ?? '') ?></td><td class="small"><?= e($f['owner_name'] ?? '—') ?></td><td class="<?= is_overdue($f['due_on']) ? 'bad' : '' ?>"><?= e(fmt_date($f['due_on'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <h2>Açıklar</h2>
  <?php if (!$gaps): ?><p class="ok">Hesaplanan açık yok.</p><?php else: ?>
  <table class="grid">
    <thead><tr><th>Açık</th><th>Ne</th><th>Süreç</th><th>Kaynak ya da plan</th></tr></thead>
    <tbody>
    <?php foreach ($gaps as $g): ?>
      <tr><td><?= e(Gaps::LABELS[$g['code']]) ?></td><td class="small"><?= e($g['text']) ?></td><td><?= e($g['process'] ?? '—') ?></td><td><?= e($g['resource'] ?? $g['plan'] ?? '—') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>

  <h2>Çağrı listesi</h2>
  <p><?= count($contacts) ?> kişi kayıtlı; <?= (int) $s['contacts_stale'] ?> kişinin bilgisi <?= (int) setting('contact_verify_days', '180') ?> günden eski.</p>

  <div class="sign"><div>Hazırlayan</div><div>Süreklilik sorumlusu</div><div>Üst yönetim</div></div>
</article>
