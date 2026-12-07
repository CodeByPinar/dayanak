<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
?>
<div class="page-head">
  <div>
    <h1>Kaynaklar</h1>
    <p class="muted">Süreçlerin çalışmak için ihtiyaç duyduğu sistemler, tedarikçiler, kilit kişiler ve yerler. Kurtarma süresi, bağlı en kısa RTO'lu süreçle karşılaştırılır.</p>
  </div>
  <?php if (Auth::can('act')): ?><div class="actions"><a class="btn btn-primary" href="/resources/new<?= $kind ? '?kind=' . e($kind) : '' ?>">Kaynak ekle</a></div><?php endif; ?>
</div>

<nav class="tabs" aria-label="Tür">
  <a href="/resources"<?= $kind === null ? ' class="on"' : '' ?>>Tümü<span class="n"><?= array_sum(array_map('intval', $counts)) ?></span></a>
  <?php foreach (Dayanak::RESOURCE_KINDS as $k => [$l]): ?><a href="/resources?kind=<?= $k ?>"<?= $kind === $k ? ' class="on"' : '' ?>><?= e($l) ?><span class="n"><?= (int) ($counts[$k] ?? 0) ?></span></a><?php endforeach; ?>
</nav>

<?php if (!$rows): ?>
  <section class="card empty"><p class="muted">Bu türde kaynak yok.<?= Auth::can('act') ? ' <a href="/resources/new' . ($kind ? '?kind=' . e($kind) : '') . '">Ekleyin</a>.' : '' ?></p></section>
<?php else: ?>
<div class="table-wrap"><table class="list">
  <thead><tr><th>Kaynak</th><th>Tür</th><th class="num">Bağlı süreç</th><th class="num">Kurtarma süresi</th><th class="num">En kısa RTO</th><th class="num">Yedekleme / RPO</th><th>Yedeği</th><th>Açık</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $g = $gapCount[(int) $r['id']] ?? [];
    $recBad = $r['recovery_hours'] !== null && $r['min_rto'] !== null && (float) $r['recovery_hours'] > (float) $r['min_rto'];
    $bkBad = $r['backup_hours'] !== null && $r['min_rpo'] !== null && (float) $r['backup_hours'] > (float) $r['min_rpo']; ?>
    <tr class="<?= $r['is_active'] ? '' : 'row-done' ?>">
      <td><a href="/resources/<?= (int) $r['id'] ?>"><?= e($r['name']) ?></a><?= $r['is_active'] ? '' : ' <span class="badge t-muted">pasif</span>' ?><?= $r['description'] ? '<div class="muted small">' . e(mb_strimwidth($r['description'], 0, 70, '…')) . '</div>' : '' ?></td>
      <td class="small"><?= e(Dayanak::RESOURCE_KINDS[$r['kind']][0]) ?></td>
      <td class="num"><?= (int) $r['process_n'] ?: '<span class="muted">0</span>' ?></td>
      <td class="num small nowrap <?= $recBad ? 'warn-text' : '' ?>"><?= in_array($r['kind'], ['system', 'supplier', 'site'], true) ? ($r['recovery_hours'] !== null ? e(fmt_hours($r['recovery_hours'])) : '<span class="muted">bilinmiyor</span>') : '—' ?></td>
      <td class="num small nowrap"><?= e(fmt_hours($r['min_rto'])) ?></td>
      <td class="num small nowrap <?= $bkBad ? 'warn-text' : '' ?>"><?= $r['kind'] === 'system' ? e(fmt_hours($r['backup_hours'])) . ' / ' . e(fmt_hours($r['min_rpo'])) : '—' ?></td>
      <td class="small"><?= $r['alternative'] ? e(mb_strimwidth($r['alternative'], 0, 40, '…')) : '<span class="muted">—</span>' ?></td>
      <td class="nowrap"><?= ($g['crit'] ?? 0) ? '<span class="badge t-crit">' . $g['crit'] . '</span> ' : '' ?><?= ($g['warn'] ?? 0) ? '<span class="badge t-part">' . $g['warn'] . '</span>' : '' ?><?= !$g ? '<span class="muted small">—</span>' : '' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
