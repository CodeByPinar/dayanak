<?php
use Dayanak\Dayanak;
$v = $r ?? ['kind' => $kind, 'name' => '', 'description' => '', 'contact' => '', 'recovery_hours' => null, 'backup_hours' => null,
    'restore_tested_on' => null, 'alternative' => '', 'is_active' => 1];
?>
<p class="crumbs"><a href="/resources">Kaynaklar</a> / <?= $r ? '<a href="/resources/' . (int) $r['id'] . '">' . e($r['name']) . '</a> / Düzenle' : 'Yeni' ?></p>
<div class="page-head"><div><h1><?= $r ? 'Kaynağı düzenle' : 'Kaynak ekle' ?></h1>
  <?php if ($process): ?><p class="muted">Kaydedince sürece bağımlılık olarak eklenir.</p><?php endif; ?></div></div>

<form method="post" action="<?= $r ? '/resources/' . (int) $r['id'] : '/resources' ?>" class="card stack">
  <?= csrf_field() ?>
  <?php if ($process): ?><input type="hidden" name="process" value="<?= (int) $process ?>"><?php endif; ?>
  <div class="choice-cards" role="radiogroup" aria-label="Türü">
    <?php foreach (Dayanak::RESOURCE_KINDS as $k => [$l, $hint]): ?>
      <label><input type="radio" name="kind" value="<?= $k ?>" required<?= $v['kind'] === $k ? ' checked' : '' ?>> <b><?= e($l) ?></b><small><?= e($hint) ?></small></label>
    <?php endforeach; ?>
  </div>
  <label>Adı <input name="name" maxlength="160" required value="<?= e($v['name']) ?>" placeholder="Ör. ERP (Logo Tiger), Kargo firması, Muhasebe şefi, Gebze depo"></label>
  <label>Açıklama <input name="description" maxlength="1000" value="<?= e($v['description'] ?? '') ?>"></label>
  <label>Sorumlu ve iletişim <input name="contact" maxlength="300" value="<?= e($v['contact'] ?? '') ?>" placeholder="Ör. BT altyapı ekibi, 0212 000 00 00 · sözleşme no 2024/17"></label>

  <div data-show-when="kind=system|supplier|site">
    <label>Kurtarma süresi (saat) <input name="recovery_hours" inputmode="decimal" value="<?= e(hours_input($v['recovery_hours'])) ?>" placeholder="Ör. 8"></label>
    <p class="step-help">Sistem: çöktüğünde yeniden çalışır hale gelmesi ne kadar sürer (gerçekçi, denenmiş değer). Tedarikçi: sözleşmedeki yeniden hizmet süresi. Yer: alternatif yere geçiş süresi.</p>
  </div>
  <div data-show-when="kind=system" class="row">
    <label>Yedekleme aralığı (saat) <input name="backup_hours" inputmode="decimal" value="<?= e(hours_input($v['backup_hours'])) ?>" placeholder="Ör. 24 (gecelik yedek)"></label>
    <label>Yedekten son geri dönüş denemesi <input type="date" name="restore_tested_on" value="<?= e($v['restore_tested_on'] ?? '') ?>" max="<?= date('Y-m-d') ?>"></label>
  </div>
  <label>Yedeği ya da alternatifi <input name="alternative" maxlength="500" value="<?= e($v['alternative'] ?? '') ?>" placeholder="Ör. yerine geçecek kişi, yedek tedarikçi, alternatif ofis, elle çalışma"></label>
  <?php if ($r): ?>
    <label class="check"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1"<?= $v['is_active'] ? ' checked' : '' ?>> Etkin (pasif kaynaklar açık hesabına girmez)</label>
  <?php else: ?>
    <?php if ($process): ?><label>Bu süreç için not <input name="link_note" maxlength="300" placeholder="İsteğe bağlı"></label><?php endif; ?>
  <?php endif; ?>
  <div class="btn-row"><button class="btn btn-primary"><?= $r ? 'Kaydet' : 'Ekle' ?></button><a class="btn btn-ghost" href="<?= $process ? '/processes/' . (int) $process : ($r ? '/resources/' . (int) $r['id'] : '/resources') ?>">Vazgeç</a></div>
</form>
