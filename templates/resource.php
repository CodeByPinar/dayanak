<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
use Dayanak\Gaps;
$rec = $r['recovery_hours'] !== null ? (float) $r['recovery_hours'] : null;
?>
<p class="crumbs"><a href="/resources">Kaynaklar</a> / <?= e($r['name']) ?></p>
<div class="page-head">
  <div>
    <h1><?= e($r['name']) ?></h1>
    <p class="muted"><?= e(Dayanak::RESOURCE_KINDS[$r['kind']][0]) ?><?= $r['is_active'] ? '' : ' · <span class="badge t-muted">pasif</span>' ?><?= $r['description'] ? ' · ' . e($r['description']) : '' ?></p>
  </div>
  <?php if (Auth::can('edit')): ?><div class="actions"><a class="btn" href="/resources/<?= (int) $r['id'] ?>/edit"><?= icon('pen') ?> Düzenle</a></div><?php endif; ?>
</div>

<div class="grid-2">
  <section class="card">
    <dl class="kv">
      <dt>Sorumlu ve iletişim</dt><dd><?= e($r['contact'] ?? '—') ?></dd>
      <?php if (in_array($r['kind'], ['system', 'supplier', 'site'], true)): ?><dt>Kurtarma süresi</dt><dd><?= $rec !== null ? e(fmt_hours($rec)) : '<span class="warn-text">bilinmiyor</span>' ?></dd><?php endif; ?>
      <?php if ($r['kind'] === 'system'): ?>
        <dt>Yedekleme aralığı</dt><dd><?= e(fmt_hours($r['backup_hours'])) ?></dd>
        <dt>Son geri dönüş denemesi</dt><dd><?= $r['restore_tested_on'] ? e(fmt_date($r['restore_tested_on'])) : '<span class="warn-text">denenmedi</span>' ?></dd>
      <?php endif; ?>
      <dt>Yedeği / alternatifi</dt><dd><?= e($r['alternative'] ?? '—') ?></dd>
      <dt>Son değişiklik</dt><dd><?= e(fmt_date($r['updated_at'], true)) ?></dd>
    </dl>
  </section>
  <section class="card">
    <h2>Açıklar</h2>
    <?php if (!$gaps): ?><p class="ok-text small"><?= icon('check') ?> Bu kaynakta açık yok.</p><?php else: ?>
      <ul class="issue-list"><?php foreach ($gaps as $g): ?><li><span class="badge t-<?= $g['level'] === 'crit' ? 'crit' : 'part' ?>"><?= e(Gaps::LABELS[$g['code']]) ?></span><span class="small"><?= e($g['text']) ?></span></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </section>
</div>

<section class="card">
  <h2>Bu kaynağa bağlı süreçler</h2>
  <?php if (!$processes): ?><p class="muted small">Hiçbir süreç bu kaynağa bağlı değil.</p><?php else: ?>
  <table class="list">
    <thead><tr><th>Süreç</th><th>Öncelik</th><th class="num">RTO</th><th class="num">RPO</th><th>Durum</th></tr></thead>
    <tbody>
    <?php foreach ($processes as $p): $bad = $rec !== null && $p['rto_hours'] !== null && $rec > (float) $p['rto_hours']; ?>
      <tr><td><a href="/processes/<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a><?= $p['note'] ? '<div class="muted small">' . e($p['note']) . '</div>' : '' ?></td>
        <td><?= tier_badge($p['rto_hours']) ?></td>
        <td class="num nowrap <?= $bad ? 'warn-text' : '' ?>"><?= e(fmt_hours($p['rto_hours'])) ?></td>
        <td class="num nowrap"><?= e(fmt_hours($p['rpo_hours'])) ?></td>
        <td><?= status_badge('doc', $p['status']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</section>
