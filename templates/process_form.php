<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
$v = $p ?? ['name' => '', 'department' => '', 'description' => '', 'owner_user_id' => null, 'mtpd_hours' => null, 'rto_hours' => null,
    'rpo_hours' => null, 'mbco' => '', 'min_staff' => null, 'peak' => '', 'workaround' => ''];
$suggested = Dayanak::suggestedMtpd($impacts);
?>
<p class="crumbs"><a href="/processes">Süreçler</a> / <?= $p ? '<a href="/processes/' . (int) $p['id'] . '">' . e($p['name']) . '</a> / Düzenle' : 'Yeni' ?></p>
<div class="page-head"><div><h1><?= $p ? 'İş etki analizi' : 'Süreç ekle' ?></h1>
  <p class="muted">Süreç durursa ne olur, ne kadar sürede geri gelmeli? Bilmediğiniz alanları boş bırakıp sonra dönebilirsiniz; onaya göndermek için hedefler ve etki tablosu dolu olmalı.</p></div></div>

<form method="post" action="<?= $p ? '/processes/' . (int) $p['id'] : '/processes' ?>" data-stepper>
  <?= csrf_field() ?>
  <fieldset class="step" data-title="Süreç">
    <legend>1. Süreç</legend>
    <label>Sürecin adı <input name="name" maxlength="160" required value="<?= e($v['name']) ?>" placeholder="Ör. Sipariş alma ve faturalama"></label>
    <div class="row">
      <label>Birim <input name="department" maxlength="120" value="<?= e($v['department'] ?? '') ?>" placeholder="Ör. Satış"></label>
      <?php if (Auth::can('edit')): ?>
        <label>Süreç sahibi <select name="owner_user_id"><?= user_options($v['owner_user_id'] === null ? null : (int) $v['owner_user_id'], true, 'Seçin') ?></select></label>
      <?php else: ?>
        <label>Süreç sahibi <input value="<?= e($p['owner_name'] ?? '') ?>" disabled data-label="Süreç sahibi"></label>
      <?php endif; ?>
    </div>
    <label>Ne yapılıyor? <textarea name="description" rows="3" maxlength="2000" placeholder="Kısa açıklama: kim, ne için, hangi çıktıyı üretiyor"><?= e($v['description'] ?? '') ?></textarea></label>
    <p class="step-help">Süreç sahibi analizi doldurur ve onaya gönderir; kendi analizini onaylayamaz. Listede yoksa önce <a href="/users">kullanıcı olarak ekleyin</a>.</p>
  </fieldset>

  <fieldset class="step" data-title="Etki">
    <legend>2. Süreç hiç çalışmazsa etkisi ne olur?</legend>
    <p class="step-help">Her satır için: kesinti bu kadar sürerse etki ne olur? Etki zamanla azalmaz; her hücre soldakinden düşük olamaz. Bir satır sizi ilgilendirmiyorsa "Yok" bırakın.</p>
    <div class="table-wrap"><table class="list impact-table">
      <thead><tr><th>Etki</th><?php foreach (Dayanak::HORIZONS as $h => $hl): ?><th><?= e($hl) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach (Dayanak::IMPACTS as $cat => [$label, $hint]): ?>
        <tr><td><b><?= e($label) ?></b><div class="muted small"><?= e($hint) ?></div></td>
          <?php foreach (Dayanak::HORIZONS as $h => $hl): $cur = $impacts[$cat][$h] ?? 0; ?>
            <td><select name="impact[<?= $cat ?>][<?= $h ?>]" class="sc sc-<?= (int) $cur ?>" aria-label="<?= e("$label, $hl") ?>" data-label="<?= e("$label · $hl") ?>"><?= options(Dayanak::SCORES, (string) $cur) ?></select></td>
          <?php endforeach; ?></tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p class="muted small">Yüksek: işin ciddi zarar gördüğü, yöneticilerin kabul etmeyeceği düzey. Çok yüksek: kurumun varlığını, yasal yükümlülüğünü ya da müşterisini kaybetme düzeyi.</p>
  </fieldset>

  <fieldset class="step" data-title="Hedefler">
    <legend>3. Ne kadar sürede geri gelmeli?</legend>
    <div class="row">
      <label>En uzun kabul edilebilir kesinti (MTPD, saat) <input name="mtpd_hours" inputmode="decimal" value="<?= e(hours_input($v['mtpd_hours'])) ?>" placeholder="Ör. 24" data-label="MTPD (saat)"></label>
      <label>Kurtarma süresi hedefi (RTO, saat) <input name="rto_hours" inputmode="decimal" value="<?= e(hours_input($v['rto_hours'])) ?>" placeholder="Ör. 8" data-label="RTO (saat)"></label>
      <label>Kabul edilebilir veri kaybı (RPO, saat) <input name="rpo_hours" inputmode="decimal" value="<?= e(hours_input($v['rpo_hours'])) ?>" placeholder="Ör. 1" data-label="RPO (saat)"></label>
    </div>
    <div class="help-box">
      <p><b>MTPD:</b> bu süreden sonra zarar kabul edilemez hale gelir. <?= $suggested ? 'Kayıtlı etki tablosuna göre ilk "yüksek" etki <b>' . e(fmt_hours($suggested)) . '</b> sonunda; MTPD bundan uzun olmamalı.' : 'Etki tablosunda "yüksek" puanın ilk göründüğü süre iyi bir başlangıçtır.' ?></p>
      <p><b>RTO:</b> sürecin en az asgari düzeyde yeniden çalışması gereken süre. MTPD'den kısa olmalı; aradaki fark beklenmedik gecikmeler için paydır.</p>
      <p><b>RPO:</b> kesintiden önceki kaç saatlik veri kaybolsa kabul edilebilir? Sistemlerin yedekleme aralığı bundan uzunsa açık olarak görünür. 0,5 = yarım saat.</p>
    </div>
  </fieldset>

  <fieldset class="step" data-title="Kesinti sırasında">
    <legend>4. Kesinti sırasında nasıl çalışılır?</legend>
    <label>Asgari hizmet düzeyi <input name="mbco" maxlength="500" value="<?= e($v['mbco'] ?? '') ?>" placeholder="Ör. Günde en az 200 sipariş; acil siparişler önce"></label>
    <div class="row">
      <label>Asgari personel <input type="number" name="min_staff" min="0" max="9999" value="<?= e((string) ($v['min_staff'] ?? '')) ?>" placeholder="kişi"></label>
      <label>Yoğun dönemler <input name="peak" maxlength="300" value="<?= e($v['peak'] ?? '') ?>" placeholder="Ör. Ay sonu, kasım–aralık"></label>
    </div>
    <label>Sistemler yokken elle çalışma yolu <textarea name="workaround" rows="3" maxlength="2000" placeholder="Ör. Siparişler basılı forma yazılır, sistem dönünce girilir"><?= e($v['workaround'] ?? '') ?></textarea></label>
  </fieldset>

  <fieldset class="step step-review" data-title="Özet">
    <legend>Kontrol edin</legend>
    <dl data-review></dl>
    <p class="step-help">Kaydettikten sonra süreç sayfasından bağımlılıkları (sistem, tedarikçi, kişi, yer) ekleyin ve onaya gönderin.</p>
  </fieldset>

  <div class="btn-row"><button class="btn btn-primary" data-step-submit><?= $p ? 'Kaydet' : 'Ekle' ?></button><a class="btn btn-ghost" href="<?= $p ? '/processes/' . (int) $p['id'] : '/processes' ?>">Vazgeç</a></div>
</form>
