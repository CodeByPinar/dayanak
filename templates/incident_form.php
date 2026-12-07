<?php
use Dayanak\Dayanak;
?>
<p class="crumbs"><a href="/incidents">Kesintiler</a> / Yeni</p>
<div class="page-head"><div><h1>Kesinti kaydı aç</h1>
  <p class="muted">Kısa tutun; ayrıntıları sonra zaman çizelgesine eklersiniz. Kayıt açılınca ilgili planı devreye alabilirsiniz.</p></div></div>

<form method="post" action="/incidents" class="card stack">
  <?= csrf_field() ?>
  <label>Ne oldu? <input name="title" maxlength="200" required placeholder="Ör. Merkez ofiste internet yok"></label>
  <div class="row">
    <label>Tür <select name="scenario"><?= options(Dayanak::SCENARIOS, 'it_outage') ?></select></label>
    <label>Önem <select name="severity"><?= options(Dayanak::SEVERITIES, 'major') ?></select></label>
    <label>Ne zaman başladı? <input type="datetime-local" name="started_at" value="<?= e(date('Y-m-d\TH:i')) ?>" max="<?= e(date('Y-m-d\TH:i', time() + 300)) ?>"></label>
  </div>
  <label>Açıklama <textarea name="description" rows="3" maxlength="4000" placeholder="İlk bilinenler: kim fark etti, neler çalışmıyor"></textarea></label>
  <fieldset>
    <legend>Etkilenen süreçler</legend>
    <div class="checks">
      <?php foreach ($processes as $p): ?>
        <label class="check"><input type="checkbox" name="processes[]" value="<?= (int) $p['id'] ?>"> <?= e($p['name']) ?> <span class="muted small">· RTO <?= e(fmt_hours($p['rto_hours'])) ?></span></label>
      <?php endforeach; ?>
    </div>
    <p class="step-help">Süreçlerin durduğu zaman başlangıç zamanı kabul edilir; sonradan ayrı ayrı da ekleyebilirsiniz.</p>
  </fieldset>
  <div class="btn-row"><button class="btn btn-primary">Kaydı aç</button><a class="btn btn-ghost" href="/incidents">Vazgeç</a></div>
</form>
