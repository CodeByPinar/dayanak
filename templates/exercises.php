<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
?>
<div class="page-head">
  <div>
    <h1>Tatbikatlar</h1>
    <p class="muted">Planların işe yarayıp yaramadığı tatbikatta anlaşılır. Her onaylı plan <?= (int) setting('exercise_months', '12') ?> ayda en az bir kez tatbik edilmeli; ölçülen kurtarma süresi hedefle karşılaştırılır.</p>
  </div>
  <?php if (Auth::can('edit')): ?><div class="actions"><a class="btn btn-primary" href="/exercises/new">Tatbikat planla</a></div><?php endif; ?>
</div>

<?php if (!$rows): ?>
  <section class="card empty"><p class="muted">Henüz tatbikat yok. İlk tatbikat için masa başı çalışma iyi bir başlangıçtır: ekip bir saat boyunca senaryoyu plan üzerinden konuşur.</p></section>
<?php else: ?>
<div class="table-wrap"><table class="list">
  <thead><tr><th>Tatbikat</th><th>Tür</th><th>Plan</th><th>Tarih</th><th>Sonuç</th><th class="num">Bulgu</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $x): $left = $x['status'] === 'planned' ? days_until($x['planned_on']) : null; ?>
    <tr class="<?= $x['status'] === 'cancelled' ? 'row-done' : '' ?>">
      <td><a href="/exercises/<?= e($x['code']) ?>"><?= e($x['title']) ?></a><div class="muted small code"><?= e($x['code']) ?></div></td>
      <td class="small"><?= e(Dayanak::EXERCISE_KINDS[$x['kind']][0]) ?></td>
      <td class="small"><?= $x['plan_code'] ? '<a href="/plans/' . e($x['plan_code']) . '">' . e($x['plan_code']) . '</a>' : '—' ?></td>
      <td class="small nowrap"><?= e(fmt_date($x['held_on'] ?? $x['planned_on'])) ?><?php if ($left !== null): ?><div class="<?= $left < 0 ? 'warn-text' : 'muted' ?>"><?= $left < 0 ? -$left . ' gün geçti, sonuç girilmedi' : ($left === 0 ? 'bugün' : "$left gün kaldı") ?></div><?php endif; ?></td>
      <td><?= $x['status'] === 'done' ? status_badge('result', $x['result']) : status_badge('exercise', $x['status']) ?></td>
      <td class="num"><?= (int) $x['finding_n'] ?><?= $x['open_n'] ? ' <span class="muted small">(' . (int) $x['open_n'] . ' açık)</span>' : '' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
