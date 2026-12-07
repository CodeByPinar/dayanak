<?php
use Dayanak\Dayanak;
use Dayanak\Gaps;
?>
<div class="page-head">
  <div>
    <h1>Açıklar</h1>
    <p class="muted">Hedefle eldeki imkân arasındaki farklar. Kayıtlardan kendiliğinden hesaplanır; kaynak, süreç ya da plan düzeltildikçe kaybolur.</p>
  </div>
</div>

<nav class="tabs" aria-label="Süzgeç">
  <a href="/gaps"<?= $code === '' ? ' class="on"' : '' ?>>Tümü<span class="n"><?= $total ?></span></a>
  <?php foreach (Gaps::LABELS as $k => $l): if (empty($counts[$k])) continue; ?><a href="/gaps?code=<?= $k ?>"<?= $code === $k ? ' class="on"' : '' ?>><?= e($l) ?><span class="n"><?= (int) $counts[$k] ?></span></a><?php endforeach; ?>
</nav>

<?php if (!$rows): ?>
  <section class="card"><p class="ok-text"><?= icon('check') ?> Açık yok.</p></section>
<?php else: ?>
<div class="table-wrap"><table class="list">
  <thead><tr><th>Açık</th><th>Ne</th><th>Süreç</th><th>Kaynak ya da plan</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $g): ?>
    <tr>
      <td class="nowrap"><span class="badge t-<?= $g['level'] === 'crit' ? 'crit' : 'part' ?>"><?= e(Gaps::LABELS[$g['code']]) ?></span></td>
      <td class="small"><?= e($g['text']) ?></td>
      <td class="small"><?= $g['process_id'] ? '<a href="/processes/' . $g['process_id'] . '">' . e($g['process']) . '</a>' : '—' ?></td>
      <td class="small"><?php if ($g['resource_id']): ?><a href="/resources/<?= $g['resource_id'] ?>"><?= e($g['resource']) ?></a> <span class="muted">· <?= e(Dayanak::RESOURCE_KINDS[$g['kind']][0]) ?></span><?php elseif ($g['plan_id']): ?><a href="/plans/<?= e(strtok($g['plan'], ' ')) ?>"><?= e($g['plan']) ?></a><?php else: ?>—<?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>

<section class="card">
  <h2>Hangi durumda açık sayılır?</h2>
  <dl class="kv small">
    <dt><?= e(Gaps::LABELS['rto_gap']) ?></dt><dd>Sistemin, tedarikçinin ya da yerin kurtarma süresi, bağlı sürecin kurtarma hedefinden (RTO) uzun.</dd>
    <dt><?= e(Gaps::LABELS['rpo_gap']) ?></dt><dd>Sistemin yedekleme aralığı, bağlı sürecin kaldırabileceği veri kaybından (RPO) uzun.</dd>
    <dt><?= e(Gaps::LABELS['rto_unknown']) ?></dt><dd>Sistem, tedarikçi ya da yer için kurtarma süresi girilmemiş.</dd>
    <dt><?= e(Gaps::LABELS['single_point']) ?></dt><dd>RTO'su <?= Gaps::IMPORTANT_RTO ?> saat ya da daha kısa bir süreç, yedeği olmayan bir kişiye, tedarikçiye ya da yere bağlı.</dd>
    <dt><?= e(Gaps::LABELS['restore_untested']) ?></dt><dd>Aynı süreçlerin bağlı olduğu sistemde yedekten geri dönüş <?= (int) setting('restore_test_months', '12') ?> aydır denenmemiş.</dd>
    <dt><?= e(Gaps::LABELS['no_plan']) ?></dt><dd>Analizi onaylanmış süreç hiçbir onaylı planda yok.</dd>
    <dt><?= e(Gaps::LABELS['exercise_miss']) ?></dt><dd>Sürecin son tatbikatında ölçülen süre hedeften uzun.</dd>
    <dt><?= e(Gaps::LABELS['plan_not_exercised']) ?></dt><dd>Onaylı plan <?= (int) setting('exercise_months', '12') ?> aydır tatbik edilmedi.</dd>
    <dt><?= e(Gaps::LABELS['review_overdue']) ?></dt><dd>Analizin ya da planın gözden geçirme tarihi geçti.</dd>
  </dl>
</section>
