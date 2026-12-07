<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
?>
<div class="page-head">
  <div>
    <h1>Kesintiler</h1>
    <p class="muted">Gerçekten yaşanan kesintiler: ne oldu, hangi süreç ne kadar durdu, hangi plan devreye alındı, sonradan ne öğrenildi.</p>
  </div>
  <?php if (Auth::can('act')): ?><div class="actions"><a class="btn btn-primary" href="/incidents/new">Kesinti kaydı aç</a></div><?php endif; ?>
</div>

<?php if (!$rows): ?>
  <section class="card empty"><p class="muted">Kayıtlı kesinti yok. Kısa süreli kesintileri de kaydetmek, hedeflerin gerçekçi olup olmadığını gösterir.</p></section>
<?php else: ?>
<div class="table-wrap"><table class="list">
  <thead><tr><th>Kesinti</th><th>Önem</th><th>Başlangıç</th><th class="num">Süre</th><th class="num">Etkilenen süreç</th><th>Hedef aşıldı</th><th>Durum</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $i): ?>
    <tr>
      <td><a href="/incidents/<?= e($i['code']) ?>"><?= e($i['title']) ?></a><div class="muted small code"><?= e($i['code']) ?> · <?= e(Dayanak::SCENARIOS[$i['scenario']]) ?></div></td>
      <td><?= status_badge('severity', $i['severity']) ?></td>
      <td class="small nowrap"><?= e(fmt_date($i['started_at'], true)) ?></td>
      <td class="num small nowrap"><?= e(fmt_hours(hours_between($i['started_at'], $i['resolved_at'] ?? date('Y-m-d H:i:s')))) ?><?= $i['status'] === 'open' ? '<div class="muted">sürüyor</div>' : '' ?></td>
      <td class="num"><?= (int) $i['process_n'] ?></td>
      <td class="small"><?= (int) $i['rto_miss_n'] ? '<span class="warn-text">' . (int) $i['rto_miss_n'] . ' süreçte</span>' : '<span class="muted">hayır</span>' ?></td>
      <td><?= status_badge('incident', $i['status']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>
