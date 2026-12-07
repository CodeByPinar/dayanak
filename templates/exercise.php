<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
$edit = Auth::can('edit');
$code = $x['code'];
?>
<p class="crumbs"><a href="/exercises">Tatbikatlar</a> / <?= e($code) ?></p>
<div class="page-head">
  <div>
    <h1><?= e($x['title']) ?></h1>
    <p class="muted"><?= $x['status'] === 'done' ? status_badge('result', $x['result']) : status_badge('exercise', $x['status']) ?> <span class="code"><?= e($code) ?></span> · <?= e(Dayanak::EXERCISE_KINDS[$x['kind']][0]) ?>
      · <?= e(fmt_date($x['held_on'] ?? $x['planned_on'])) ?><?= $x['plan_code'] ? ' · <a href="/plans/' . e($x['plan_code']) . '">' . e($x['plan_code']) . ' ' . e($x['plan_title']) . '</a>' : '' ?></p>
  </div>
  <?php if ($edit && $x['status'] === 'planned'): ?><div class="actions"><a class="btn" href="/exercises/<?= e($code) ?>/edit"><?= icon('pen') ?> Düzenle</a></div><?php endif; ?>
</div>

<div class="grid-2">
  <section class="card">
    <dl class="kv">
      <dt>Senaryo</dt><dd class="pre"><?= e($x['scenario'] ?? '—') ?></dd>
      <dt>Neyi görmek istiyoruz?</dt><dd class="pre"><?= e($x['objectives'] ?? '—') ?></dd>
      <dt>Yürüten</dt><dd><?= e($x['facilitator'] ?? '—') ?></dd>
      <?php if ($x['status'] === 'done'): ?><dt>Katılanlar</dt><dd><?= e($x['participants'] ?? '—') ?></dd><?php endif; ?>
    </dl>
  </section>
  <section class="card">
    <h2><?= $x['status'] === 'cancelled' ? 'İptal' : 'Sonuç' ?></h2>
    <?php if ($x['status'] === 'planned'): ?>
      <p class="muted small">Tatbikat yapıldıktan sonra aşağıdan sonucu girin.</p>
    <?php else: ?>
      <p class="pre"><?= e($x['summary'] ?? '') ?></p>
    <?php endif; ?>
    <?php if ($results): ?>
      <table class="list compact">
        <thead><tr><th>Süreç</th><th class="num">Hedef</th><th class="num">Ölçülen</th></tr></thead>
        <tbody>
        <?php foreach ($results as $r): $bad = $r['rto_hours'] !== null && (float) $r['achieved_hours'] > (float) $r['rto_hours']; ?>
          <tr><td><a href="/processes/<?= (int) $r['process_id'] ?>"><?= e($r['name']) ?></a><?= $r['note'] ? '<div class="muted small">' . e($r['note']) . '</div>' : '' ?></td>
            <td class="num nowrap"><?= e(fmt_hours($r['rto_hours'])) ?></td><td class="num nowrap <?= $bad ? 'warn-text' : 'ok-text' ?>"><b><?= e(fmt_hours($r['achieved_hours'])) ?></b></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </section>
</div>

<?php if ($edit && $x['status'] === 'planned'): ?>
<section class="card">
  <h2>Tamamla</h2>
  <form method="post" action="/exercises/<?= e($code) ?>/complete" class="stack">
    <?= csrf_field() ?>
    <div class="row">
      <label>Yapıldığı tarih <input type="date" name="held_on" required value="<?= e(min($x['planned_on'], date('Y-m-d'))) ?>" max="<?= date('Y-m-d') ?>"></label>
      <label>Sonuç <select name="result" required><?= options(Dayanak::RESULTS, null, 'Seçin') ?></select></label>
    </div>
    <label>Katılanlar <input name="participants" maxlength="1000" placeholder="Ad ya da görev, virgülle"></label>
    <label>Ne oldu? <textarea name="summary" rows="4" maxlength="4000" required placeholder="Kısa özet: neler iyi gitti, nerede takıldı"></textarea></label>
    <?php if ($processes): ?>
      <fieldset>
        <legend>Ölçülen kurtarma süreleri (saat)</legend>
        <p class="step-help">Tatbikatta süreç ne kadar sürede yeniden çalıştı? Ölçülmeyenleri boş bırakın. Masa başı tatbikatta ekibin tahmini yazılabilir.</p>
        <table class="list compact">
          <thead><tr><th>Süreç</th><th class="num">Hedef (RTO)</th><th>Ölçülen</th><th>Not</th></tr></thead>
          <tbody>
          <?php foreach ($processes as $pr): ?>
            <tr><td><?= e($pr['name']) ?></td><td class="num nowrap"><?= e(fmt_hours($pr['rto_hours'])) ?></td>
              <td><input name="achieved[<?= (int) $pr['id'] ?>]" inputmode="decimal" size="6" aria-label="<?= e($pr['name']) ?> ölçülen süre"></td>
              <td><input name="note[<?= (int) $pr['id'] ?>]" maxlength="500" aria-label="<?= e($pr['name']) ?> not"></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </fieldset>
    <?php endif; ?>
    <div class="btn-row"><button class="btn btn-primary" data-confirm="Tamamlanan tatbikat bir daha değiştirilemez. Devam edilsin mi?">Tamamla</button></div>
  </form>
</section>
<section class="card danger-zone">
  <h2>İptal et</h2>
  <form method="post" action="/exercises/<?= e($code) ?>/cancel" class="inline-form"><?= csrf_field() ?>
    <input name="reason" maxlength="500" required placeholder="Neden? (ör. ertelendi, yeni tarih planlanacak)" aria-label="Neden"><button class="btn btn-danger">İptal et</button></form>
</section>
<?php endif; ?>

<?= \Dayanak\View::partial('findings_block', ['findings' => $findings, 'sourceField' => 'exercise_id', 'sourceId' => (int) $x['id'], 'canAdd' => $edit && $x['status'] === 'done']) ?>
