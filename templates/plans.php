<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
use Dayanak\Gaps;
$gapByPlan = [];
foreach ($gaps as $g) {
    $gapByPlan[$g['plan_id']][] = $g;
}
?>
<div class="page-head">
  <div>
    <h1>Planlar</h1>
    <p class="muted">Kesinti anında kimin ne yapacağı. Onaylanan her sürüm değişmez bir kopya olarak saklanır; basılı kopya kriz ekibinde durmalı.</p>
  </div>
  <?php if (Auth::can('edit')): ?><div class="actions"><a class="btn btn-primary" href="/plans/new">Plan yaz</a></div><?php endif; ?>
</div>

<?php if (!$rows): ?>
  <section class="card empty"><p class="muted">Henüz plan yok. Yaygın başlangıç: "BT kesintisi", "Merkez ofise girilemiyor", "Kilit tedarikçi hizmet veremiyor", "Fidye yazılımı".</p></section>
<?php else: ?>
<div class="table-wrap"><table class="list">
  <thead><tr><th>Plan</th><th>Sorumlu</th><th>Kapsadığı süreçler</th><th class="num">Adım</th><th>Son tatbikat</th><th>Gözden geçirme</th><th>Durum</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $p): $pg = $gapByPlan[(int) $p['id']] ?? []; ?>
    <tr class="<?= $p['status'] === 'retired' ? 'row-done' : '' ?>">
      <td><a href="/plans/<?= e($p['code']) ?>"><?= e($p['title']) ?></a><div class="muted small code"><?= e($p['code']) ?> · <?= e(Dayanak::SCENARIOS[$p['scenario']]) ?> · sürüm <?= (int) $p['version'] ?></div></td>
      <td class="small"><?= $p['owner_name'] ? e($p['owner_name']) : '<span class="warn-text">yok</span>' ?></td>
      <td class="small"><?= $p['process_names'] ? e(mb_strimwidth($p['process_names'], 0, 70, '…')) : '<span class="warn-text">yok</span>' ?><?= $p['min_rto'] !== null ? '<div class="muted">en kısa RTO ' . e(fmt_hours($p['min_rto'])) . '</div>' : '' ?></td>
      <td class="num"><?= (int) $p['step_n'] ?: '<span class="warn-text">0</span>' ?></td>
      <td class="small nowrap <?= array_filter($pg, static fn ($g) => $g['code'] === 'plan_not_exercised') ? 'warn-text' : '' ?>"><?= $p['last_exercise'] ? e(fmt_date($p['last_exercise'])) : 'hiç' ?></td>
      <td class="small nowrap <?= $p['status'] === 'approved' && is_overdue($p['review_due']) ? 'warn-text' : '' ?>"><?= e(fmt_date($p['review_due'])) ?></td>
      <td><?= status_badge('doc', $p['status']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>

<?php if ($uncovered): ?>
<section class="card">
  <h2>Hiçbir planda olmayan süreçler</h2>
  <p class="muted small">Bu süreçler kesintiye uğrarsa ne yapılacağı yazılı değil.</p>
  <div class="chips"><?php foreach ($uncovered as $u): ?><a class="chip<?= $u['rto_hours'] !== null && (float) $u['rto_hours'] <= Gaps::IMPORTANT_RTO ? ' special' : '' ?>" href="/processes/<?= (int) $u['id'] ?>"><?= e($u['name']) ?> · <?= e(fmt_hours($u['rto_hours'])) ?></a><?php endforeach; ?></div>
</section>
<?php endif; ?>
