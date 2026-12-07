<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
$code = $i['code'];
$open = $i['status'] === 'open';
$act = Auth::can('act') && $open;
$now = date('Y-m-d\TH:i');
?>
<p class="crumbs"><a href="/incidents">Kesintiler</a> / <?= e($code) ?></p>
<div class="page-head">
  <div>
    <h1><?= e($i['title']) ?></h1>
    <p class="muted"><?= status_badge('incident', $i['status']) ?> <?= status_badge('severity', $i['severity']) ?> <span class="code"><?= e($code) ?></span> · <?= e(Dayanak::SCENARIOS[$i['scenario']]) ?>
      · <?= e(fmt_date($i['started_at'], true)) ?> başladı · <?= $open ? e(fmt_hours(hours_between($i['started_at'], date('Y-m-d H:i:s')))) . ' geçti' : e(fmt_hours(hours_between($i['started_at'], $i['resolved_at']))) . ' sürdü' ?></p>
  </div>
</div>
<?php if ($i['description']): ?><p class="pre"><?= e($i['description']) ?></p><?php endif; ?>

<div class="grid-2">
  <section class="card">
    <h2>Etkilenen süreçler</h2>
    <?php if (!$procs): ?><p class="muted small">Süreç eklenmedi.</p><?php else: ?>
    <table class="list compact">
      <thead><tr><th>Süreç</th><th class="num">Hedef</th><th class="num">Kesinti</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($procs as $pr): $h = hours_between($pr['down_at'], $pr['restored_at'] ?? date('Y-m-d H:i:s')); $bad = $pr['rto_hours'] !== null && $h > (float) $pr['rto_hours']; ?>
        <tr>
          <td><a href="/processes/<?= (int) $pr['process_id'] ?>"><?= e($pr['name']) ?></a><div class="muted small"><?= e(fmt_date($pr['down_at'], true)) ?> durdu<?= $pr['restored_at'] ? ' · ' . e(fmt_date($pr['restored_at'], true)) . ' döndü' : '' ?></div>
            <?php if (!$pr['restored_at'] && $pr['workaround']): ?><div class="small">Elle çalışma: <?= e($pr['workaround']) ?></div><?php endif; ?></td>
          <td class="num small nowrap"><?= e(fmt_hours($pr['rto_hours'])) ?></td>
          <td class="num small nowrap <?= $bad ? 'warn-text' : '' ?>"><b><?= e(fmt_hours($h)) ?></b><?= $pr['restored_at'] ? '' : '<div class="muted">sürüyor</div>' ?></td>
          <td><?php if ($act && !$pr['restored_at']): ?>
            <form method="post" action="/incidents/<?= e($code) ?>/processes/<?= (int) $pr['process_id'] ?>/restore" class="inline-form"><?= csrf_field() ?>
              <input type="datetime-local" name="at" value="<?= e($now) ?>" aria-label="Döndüğü zaman"><button class="btn btn-sm">Döndü</button></form>
          <?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
    <?php if ($act && $addable): ?>
      <form method="post" action="/incidents/<?= e($code) ?>/processes" class="inline-form"><?= csrf_field() ?>
        <select name="process_id" required aria-label="Süreç"><option value="">Süreç ekle…</option><?php foreach ($addable as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select>
        <input type="datetime-local" name="at" value="<?= e($now) ?>" aria-label="Durduğu zaman"><button class="btn btn-sm">Ekle</button></form>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>Devreye alınan planlar</h2>
    <?php if (!$plans): ?><p class="muted small">Plan devreye alınmadı.</p><?php else: ?>
      <table class="list compact"><tbody>
        <?php foreach ($plans as $pl): ?><tr><td><a href="/plans/<?= e($pl['code']) ?>"><?= e($pl['code']) ?> <?= e($pl['title']) ?></a><div class="muted small"><?= e(fmt_date($pl['activated_at'], true)) ?></div></td>
          <td><a class="btn btn-sm" href="/plans/<?= e($pl['code']) ?>/print"><?= icon('print') ?> Plan</a></td></tr><?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
    <?php if ($act && $planOptions): ?>
      <form method="post" action="/incidents/<?= e($code) ?>/plans" class="inline-form"><?= csrf_field() ?>
        <select name="plan_id" required aria-label="Plan"><option value="">Plan seç…</option><?php foreach ($planOptions as $pl): ?><option value="<?= (int) $pl['id'] ?>"><?= e($pl['code'] . ' ' . $pl['title']) ?><?= $pl['status'] !== 'approved' ? ' (onaysız)' : '' ?></option><?php endforeach; ?></select>
        <button class="btn btn-sm">Devreye al</button></form>
    <?php endif; ?>
  </section>
</div>

<section class="card">
  <h2>Zaman çizelgesi</h2>
  <ol class="timeline">
    <?php foreach ($events as $ev): ?>
      <li><b><?= e(fmt_date($ev['at'], true)) ?></b><p class="pre"><?= e($ev['note']) ?></p><span class="muted small"><?= e($ev['user_name'] ?? 'sistem') ?></span></li>
    <?php endforeach; ?>
  </ol>
  <?php if ($act): ?>
    <form method="post" action="/incidents/<?= e($code) ?>/events" class="stack add-step"><?= csrf_field() ?>
      <label>Not <textarea name="note" rows="2" maxlength="2000" required placeholder="Ör. ISP arıza kaydı açıldı, tahmini süre 4 saat"></textarea></label>
      <div class="row"><label>Zaman <input type="datetime-local" name="at" value="<?= e($now) ?>"></label><div class="row-end"><button class="btn btn-primary">Not ekle</button></div></div>
    </form>
  <?php endif; ?>
  <p class="muted small">Zaman çizelgesi kayıtları değiştirilemez ve silinemez.</p>
</section>

<?php if (!$open): ?>
<section class="card">
  <h2>Sonradan değerlendirme</h2>
  <p class="pre"><?= e($i['lessons'] ?? '') ?></p>
  <p class="muted small"><?= e(fmt_date($i['closed_at'], true)) ?> tarihinde kapatıldı.</p>
</section>
<?php elseif (Auth::can('edit')): ?>
<section class="card">
  <h2>Kesintiyi kapat</h2>
  <form method="post" action="/incidents/<?= e($code) ?>/close" class="stack"><?= csrf_field() ?>
    <label>Bittiği zaman <input type="datetime-local" name="resolved_at" required value="<?= e($now) ?>"></label>
    <label>Sonradan değerlendirme <textarea name="lessons" rows="4" maxlength="4000" required placeholder="Ne iyi gitti, ne aksadı, plan işe yaradı mı? Yapılacaklar ayrıca bulgu olarak eklenecek."></textarea></label>
    <p class="step-help">Kapatmak için bütün süreçlerin döndüğü işaretlenmiş olmalı. Kapanan kayıt değiştirilemez.</p>
    <div class="btn-row"><button class="btn btn-primary" data-confirm="Kesinti kaydı kapatılsın mı?">Kapat</button></div>
  </form>
</section>
<?php endif; ?>

<?= \Dayanak\View::partial('findings_block', ['findings' => $findings, 'sourceField' => 'incident_id', 'sourceId' => (int) $i['id'], 'canAdd' => Auth::can('edit')]) ?>
