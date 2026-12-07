<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
$v = $p ?? ['title' => '', 'scenario' => 'it_outage', 'scope' => '', 'activation' => '', 'assembly' => '', 'owner_user_id' => null];
?>
<p class="crumbs"><a href="/plans">Planlar</a> / <?= $p ? '<a href="/plans/' . e($p['code']) . '">' . e($p['code']) . '</a> / Düzenle' : 'Yeni' ?></p>
<div class="page-head"><div><h1><?= $p ? 'Planı düzenle' : 'Plan yaz' ?></h1>
  <p class="muted">Önce planın ne zaman ve kim tarafından devreye alınacağını yazın; adımları kaydettikten sonra plan sayfasından eklersiniz.</p></div></div>

<form method="post" action="<?= $p ? '/plans/' . e($p['code']) : '/plans' ?>" class="card stack">
  <?= csrf_field() ?>
  <label>Planın adı <input name="title" maxlength="200" required value="<?= e($v['title']) ?>" placeholder="Ör. ERP ve depo sistemlerinin durması"></label>
  <div class="row">
    <label>Senaryo <select name="scenario"><?= options(Dayanak::SCENARIOS, $v['scenario']) ?></select></label>
    <?php if (Auth::can('edit')): ?>
      <label>Plan sorumlusu <select name="owner_user_id"><?= user_options($v['owner_user_id'] === null ? null : (int) $v['owner_user_id'], true, 'Seçin') ?></select></label>
    <?php endif; ?>
  </div>
  <label>Kapsam <textarea name="scope" rows="2" maxlength="2000" placeholder="Hangi durumda, hangi yerler ve birimler için geçerli"><?= e($v['scope'] ?? '') ?></textarea></label>
  <label>Ne zaman, kim devreye alır? <textarea name="activation" rows="3" maxlength="2000" placeholder="Ör. ERP 1 saatten uzun çalışmazsa BT müdürü kriz ekibini arar; karar genel müdürdedir"><?= e($v['activation'] ?? '') ?></textarea></label>
  <label>Toplanma yeri <input name="assembly" maxlength="300" value="<?= e($v['assembly'] ?? '') ?>" placeholder="Ör. 3. kat toplantı odası; bina kullanılamıyorsa telefon konferansı 0850 …"></label>

  <fieldset>
    <legend>Kapsadığı süreçler</legend>
    <?php if (!$processes): ?><p class="muted small">Önce <a href="/processes">süreç ekleyin</a>.</p><?php endif; ?>
    <div class="checks">
      <?php foreach ($processes as $pr): ?>
        <label class="check"><input type="checkbox" name="processes[]" value="<?= (int) $pr['id'] ?>"<?= in_array((int) $pr['id'], $selected, true) ? ' checked' : '' ?>>
          <?= e($pr['name']) ?> <span class="muted small">· RTO <?= e(fmt_hours($pr['rto_hours'])) ?></span></label>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <div class="btn-row"><button class="btn btn-primary"><?= $p ? 'Kaydet' : 'Planı aç ve adımlara geç →' ?></button><a class="btn btn-ghost" href="<?= $p ? '/plans/' . e($p['code']) : '/plans' ?>">Vazgeç</a></div>
</form>
