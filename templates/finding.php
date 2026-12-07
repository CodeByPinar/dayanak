<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
$open = $f['status'] === 'open';
?>
<p class="crumbs"><a href="/findings">Bulgular</a> / <?= e($f['code']) ?></p>
<div class="page-head">
  <div>
    <h1><?= e($f['title']) ?></h1>
    <p class="muted"><?= status_badge('finding', $f['status']) ?> <?= status_badge('severity', $f['severity']) ?> <span class="code"><?= e($f['code']) ?></span> · <?= e(Dayanak::FINDING_SOURCES[$f['source']]) ?>
      <?= $f['exercise_code'] ? '· <a href="/exercises/' . e($f['exercise_code']) . '">' . e($f['exercise_code'] . ' ' . $f['exercise_title']) . '</a>' : '' ?>
      <?= $f['incident_code'] ? '· <a href="/incidents/' . e($f['incident_code']) . '">' . e($f['incident_code'] . ' ' . $f['incident_title']) . '</a>' : '' ?></p>
  </div>
</div>

<div class="grid-2">
  <section class="card">
    <dl class="kv">
      <dt>Ayrıntı</dt><dd class="pre"><?= e($f['detail'] ?? '—') ?></dd>
      <dt>Sorumlu</dt><dd><?= e($f['owner_name'] ?? 'atanmadı') ?></dd>
      <dt>Son tarih</dt><dd class="<?= $open && is_overdue($f['due_on']) ? 'warn-text' : '' ?>"><?= e(fmt_date($f['due_on'])) ?></dd>
      <dt>Açıldı</dt><dd><?= e(fmt_date($f['created_at'], true)) ?></dd>
      <?php if (!$open): ?>
        <dt>Kapatan</dt><dd><?= e($f['closer_name'] ?? '—') ?> · <?= e(fmt_date($f['closed_at'], true)) ?></dd>
        <dt>Ne yapıldı</dt><dd class="pre"><?= e($f['closure_note']) ?></dd>
      <?php endif; ?>
    </dl>
  </section>

  <?php if ($open && can_manage($f['owner_user_id'])): ?>
  <section class="card">
    <h2>Kapat</h2>
    <form method="post" action="/findings/<?= e($f['code']) ?>/close" class="stack"><?= csrf_field() ?>
      <label>Ne yapıldı? <textarea name="closure_note" rows="4" maxlength="2000" required placeholder="Ör. Parola kasaya kondu, erişim listesi güncellendi (iş kaydı 4512)"></textarea></label>
      <div class="btn-row"><button class="btn btn-primary" data-confirm="Kapanan bulgu değiştirilemez. Kapatılsın mı?">Kapat</button></div>
    </form>
  </section>
  <?php endif; ?>
</div>

<?php if ($open && Auth::can('edit')): ?>
<details class="card">
  <summary><b>Düzenle</b></summary>
  <form method="post" action="/findings/<?= e($f['code']) ?>" class="stack"><?= csrf_field() ?>
    <label>Başlık <input name="title" maxlength="300" required value="<?= e($f['title']) ?>"></label>
    <div class="row">
      <label>Önem <select name="severity"><?= options(Dayanak::FINDING_SEVERITIES, $f['severity']) ?></select></label>
      <label>Sorumlu <select name="owner_user_id"><?= user_options($f['owner_user_id'] === null ? null : (int) $f['owner_user_id'], true, 'Seçin') ?></select></label>
      <label>Son tarih <input type="date" name="due_on" value="<?= e($f['due_on'] ?? '') ?>"></label>
    </div>
    <label>Ayrıntı <textarea name="detail" rows="3" maxlength="3000"><?= e($f['detail'] ?? '') ?></textarea></label>
    <div class="btn-row"><button class="btn btn-primary">Kaydet</button></div>
  </form>
</details>
<?php endif; ?>
