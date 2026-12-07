<?php
use Dayanak\Dayanak;
?>
<section class="card" id="bulgular">
  <h2>Bulgular ve yapılacaklar</h2>
  <?php if (!$findings): ?>
    <p class="muted small">Henüz bulgu yok.</p>
  <?php else: ?>
    <table class="list compact">
      <tbody>
      <?php foreach ($findings as $f): ?>
        <tr class="<?= $f['status'] === 'done' ? 'row-done' : '' ?>">
          <td><a href="/findings/<?= e($f['code']) ?>"><?= e($f['title']) ?></a><div class="muted small code"><?= e($f['code']) ?></div></td>
          <td><?= status_badge('severity', $f['severity']) ?></td>
          <td class="small"><?= e($f['owner_name'] ?? '—') ?></td>
          <td class="small nowrap <?= $f['status'] === 'open' && is_overdue($f['due_on']) ? 'warn-text' : '' ?>"><?= e(fmt_date($f['due_on'])) ?></td>
          <td><?= status_badge('finding', $f['status']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
  <?php if ($canAdd): ?>
    <form method="post" action="/findings" class="stack add-step">
      <?= csrf_field() ?>
      <input type="hidden" name="<?= e($sourceField) ?>" value="<?= (int) $sourceId ?>">
      <h3>Bulgu ekle</h3>
      <label>Ne eksikti, ne yapılacak? <input name="title" maxlength="300" required placeholder="Ör. Yedek sunucunun yönetici parolası kasada değildi"></label>
      <div class="row">
        <label>Önem <select name="severity"><?= options(Dayanak::FINDING_SEVERITIES, 'medium') ?></select></label>
        <label>Sorumlu <select name="owner_user_id"><?= user_options(null, true, 'Seçin') ?></select></label>
        <label>Son tarih <input type="date" name="due_on" min="<?= date('Y-m-d') ?>"></label>
      </div>
      <label>Ayrıntı <textarea name="detail" rows="2" maxlength="3000"></textarea></label>
      <div class="btn-row"><button class="btn btn-primary">Ekle</button></div>
    </form>
  <?php endif; ?>
</section>
