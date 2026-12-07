<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
$tabs = ['open' => 'Açık', 'overdue' => 'Tarihi geçen', 'mine' => 'Bana atanan', 'done' => 'Kapanan', 'all' => 'Tümü'];
?>
<div class="page-head">
  <div>
    <h1>Bulgular</h1>
    <p class="muted">Tatbikat ve kesintilerden çıkan eksikler ve yapılacaklar. Kapatırken ne yapıldığı yazılır; kapanan bulgu değiştirilemez.</p>
  </div>
</div>

<nav class="tabs" aria-label="Süzgeç">
  <?php foreach ($tabs as $k => $l): ?><a href="/findings?show=<?= $k ?>"<?= $show === $k ? ' class="on"' : '' ?>><?= e($l) ?><span class="n"><?= (int) ($counts[$k] ?? 0) ?></span></a><?php endforeach; ?>
</nav>

<?php if (!$rows): ?>
  <section class="card empty"><p class="muted">Bu görünümde bulgu yok.</p></section>
<?php else: ?>
<div class="table-wrap"><table class="list">
  <thead><tr><th>Bulgu</th><th>Kaynak</th><th>Önem</th><th>Sorumlu</th><th>Son tarih</th><th>Durum</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $f): ?>
    <tr class="<?= $f['status'] === 'done' ? 'row-done' : '' ?>">
      <td><a href="/findings/<?= e($f['code']) ?>"><?= e($f['title']) ?></a><div class="muted small code"><?= e($f['code']) ?></div></td>
      <td class="small"><?= e(Dayanak::FINDING_SOURCES[$f['source']]) ?><?= $f['exercise_code'] ? ' · <a href="/exercises/' . e($f['exercise_code']) . '">' . e($f['exercise_code']) . '</a>' : '' ?><?= $f['incident_code'] ? ' · <a href="/incidents/' . e($f['incident_code']) . '">' . e($f['incident_code']) . '</a>' : '' ?></td>
      <td><?= status_badge('severity', $f['severity']) ?></td>
      <td class="small"><?= $f['owner_name'] ? e($f['owner_name']) : '<span class="warn-text">atanmadı</span>' ?></td>
      <td class="small nowrap <?= $f['status'] === 'open' && is_overdue($f['due_on']) ? 'warn-text' : '' ?>"><?= e(fmt_date($f['due_on'])) ?></td>
      <td><?= status_badge('finding', $f['status']) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php endif; ?>

<?php if (Auth::can('edit')): ?>
<details class="card">
  <summary><b>Tatbikat ya da kesinti dışından bulgu ekle</b> <span class="muted small">(ör. iç denetim, yönetim gözden geçirmesi)</span></summary>
  <form method="post" action="/findings" class="stack">
    <?= csrf_field() ?>
    <label>Ne eksik, ne yapılacak? <input name="title" maxlength="300" required></label>
    <div class="row">
      <label>Önem <select name="severity"><?= options(Dayanak::FINDING_SEVERITIES, 'medium') ?></select></label>
      <label>Sorumlu <select name="owner_user_id"><?= user_options(null, true, 'Seçin') ?></select></label>
      <label>Son tarih <input type="date" name="due_on" min="<?= date('Y-m-d') ?>"></label>
    </div>
    <label>Ayrıntı <textarea name="detail" rows="2" maxlength="3000"></textarea></label>
    <div class="btn-row"><button class="btn btn-primary">Ekle</button></div>
  </form>
</details>
<?php endif; ?>
