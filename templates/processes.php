<?php
use Dayanak\Auth;
$tabs = ['active' => 'Etkin', 'draft' => 'Taslak', 'submitted' => 'Onay bekliyor', 'approved' => 'Onaylı', 'all' => 'Pasifler dahil'];
?>
<div class="page-head">
  <div>
    <h1>Süreçler</h1>
    <p class="muted">Kurumun yaptığı işler ve iş etki analizleri. Süreç durursa ne kadar sürede geri gelmesi gerektiği (RTO) planların ve bağımlılıkların ölçüsüdür.</p>
  </div>
  <?php if (Auth::can('edit')): ?><div class="actions"><a class="btn btn-primary" href="/processes/new">Süreç ekle</a></div><?php endif; ?>
</div>

<nav class="tabs" aria-label="Süzgeç">
  <?php foreach ($tabs as $k => $l): ?><a href="/processes?show=<?= $k ?>"<?= $show === $k ? ' class="on"' : '' ?>><?= e($l) ?></a><?php endforeach; ?>
</nav>

<?php if (!$rows): ?>
  <section class="card empty"><p class="muted">Bu görünümde süreç yok.<?= Auth::can('edit') && $show === 'active' ? ' <a href="/processes/new">İlk süreci ekleyin</a>; ör. "Sipariş alma ve faturalama", "Bordro", "Depo sevkiyat".' : '' ?></p></section>
<?php else: ?>
<div class="table-wrap"><table class="list">
  <thead><tr><th>Süreç</th><th>Sahibi</th><th>Öncelik</th><th class="num" title="En uzun kabul edilebilir kesinti">MTPD</th><th class="num" title="Kurtarma süresi hedefi">RTO</th><th class="num" title="Kabul edilebilir veri kaybı">RPO</th><th class="num">Bağımlılık</th><th>Plan</th><th>Açık</th><th>Durum</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $p): $g = $gapCount[(int) $p['id']] ?? []; ?>
    <tr class="<?= $p['is_active'] ? '' : 'row-done' ?>">
      <td><a href="/processes/<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a><?= $p['is_active'] ? '' : ' <span class="badge t-muted">pasif</span>' ?><div class="muted small"><?= e($p['department'] ?? '') ?></div></td>
      <td class="small"><?= $p['owner_name'] ? e($p['owner_name']) : '<span class="warn-text">sahibi yok</span>' ?></td>
      <td><?= tier_badge($p['rto_hours']) ?></td>
      <td class="num small nowrap"><?= e(fmt_hours($p['mtpd_hours'])) ?></td>
      <td class="num small nowrap"><b><?= e(fmt_hours($p['rto_hours'])) ?></b></td>
      <td class="num small nowrap"><?= e(fmt_hours($p['rpo_hours'])) ?></td>
      <td class="num"><?= (int) $p['resource_n'] ?: '<span class="warn-text">0</span>' ?></td>
      <td class="small"><?= (int) $p['plan_n'] ? (int) $p['plan_n'] . ' onaylı' : '<span class="' . ($p['status'] === 'approved' ? 'warn-text' : 'muted') . '">yok</span>' ?></td>
      <td class="nowrap"><?= ($g['crit'] ?? 0) ? '<span class="badge t-crit">' . $g['crit'] . '</span> ' : '' ?><?= ($g['warn'] ?? 0) ? '<span class="badge t-part">' . $g['warn'] . '</span>' : '' ?><?= !$g ? '<span class="muted small">—</span>' : '' ?></td>
      <td><?= status_badge('doc', $p['status']) ?><?= $p['status'] === 'approved' && is_overdue($p['review_due']) ? '<div class="warn-text small">gözden geçirme gecikti</div>' : '' ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<p class="legend"><span><span class="badge t-crit">Kritik</span> 4 saat içinde</span><span><span class="badge t-part">Yüksek</span> 1 gün içinde</span><span><span class="badge t-low">Orta</span> 3 gün içinde</span><span><span class="badge t-muted">Düşük</span> daha uzun</span></p>
<?php endif; ?>
