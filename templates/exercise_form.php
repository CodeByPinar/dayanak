<?php
use Dayanak\Dayanak;
$v = $x ?? ['title' => '', 'kind' => 'tabletop', 'plan_id' => $plan, 'planned_on' => date('Y-m-d', strtotime('+30 days')), 'facilitator' => '', 'scenario' => '', 'objectives' => ''];
$planOpts = ['' => 'Plan yok (genel tatbikat)'];
foreach ($plans as $p) {
    if ($p['status'] !== 'retired') {
        $planOpts[$p['id']] = $p['code'] . ' ' . $p['title'];
    }
}
?>
<p class="crumbs"><a href="/exercises">Tatbikatlar</a> / <?= $x ? '<a href="/exercises/' . e($x['code']) . '">' . e($x['code']) . '</a> / Düzenle' : 'Yeni' ?></p>
<div class="page-head"><div><h1><?= $x ? 'Tatbikatı düzenle' : 'Tatbikat planla' ?></h1></div></div>

<form method="post" action="<?= $x ? '/exercises/' . e($x['code']) : '/exercises' ?>" class="card stack">
  <?= csrf_field() ?>
  <label>Adı <input name="title" maxlength="200" required value="<?= e($v['title']) ?>" placeholder="Ör. Fidye yazılımı masa başı tatbikatı"></label>
  <div class="choice-cards" role="radiogroup" aria-label="Türü">
    <?php foreach (Dayanak::EXERCISE_KINDS as $k => [$l, $hint]): ?>
      <label><input type="radio" name="kind" value="<?= $k ?>" required<?= $v['kind'] === $k ? ' checked' : '' ?>> <b><?= e($l) ?></b><small><?= e($hint) ?></small></label>
    <?php endforeach; ?>
  </div>
  <div class="row">
    <label>Tatbik edilen plan <select name="plan_id"><?= options($planOpts, (string) ($v['plan_id'] ?? '')) ?></select></label>
    <label>Tarih <input type="date" name="planned_on" required value="<?= e($v['planned_on']) ?>"></label>
    <label>Yürüten <input name="facilitator" maxlength="160" value="<?= e($v['facilitator'] ?? '') ?>" placeholder="Ör. Süreklilik sorumlusu"></label>
  </div>
  <label>Senaryo <textarea name="scenario" rows="4" maxlength="3000" placeholder="Ne oluyor? Ör. Pazartesi 09:00, ERP sunucusunda dosyalar şifrelenmiş; yedek sunucusuna da ulaşılamıyor."><?= e($v['scenario'] ?? '') ?></textarea></label>
  <label>Neyi görmek istiyoruz? <textarea name="objectives" rows="3" maxlength="2000" placeholder="Ör. Kriz ekibine 30 dakikada ulaşılabiliyor mu? ERP 8 saatte ayağa kalkıyor mu?"><?= e($v['objectives'] ?? '') ?></textarea></label>
  <div class="btn-row"><button class="btn btn-primary"><?= $x ? 'Kaydet' : 'Planla' ?></button><a class="btn btn-ghost" href="<?= $x ? '/exercises/' . e($x['code']) : '/exercises' ?>">Vazgeç</a></div>
</form>
