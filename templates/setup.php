<?php
$cur = setting('org_name');
$mailLabel = ['off' => 'kapalı', 'smtp' => 'SMTP ile açık', 'log' => 'yalnızca kayıt (deneme)'];
?>
<div class="page-head"><div><h1>Hoş geldiniz</h1>
  <p class="muted">Dayanak'ı kurumunuza göre ayarlamak için üç kısa adım. Hepsi sonradan Ayarlar sayfasından değiştirilebilir.</p></div></div>

<form method="post" action="/setup" data-stepper>
  <?= csrf_field() ?>
  <fieldset class="step" data-title="Kurum">
    <legend>1. Kurumunuzun adı</legend>
    <label>Kurum adı <input name="org_name" value="<?= e($cur === 'Kurum adı' ? '' : $cur) ?>" maxlength="200" required placeholder="Ör. Örnek Lojistik A.Ş."></label>
    <p class="step-help">Raporların ve basılı planların başında, e-postalarda ve giriş ekranında görünür.</p>
  </fieldset>

  <fieldset class="step" data-title="Süreler">
    <legend>2. Ne sıklıkla gözden geçirilsin, tatbik edilsin?</legend>
    <?php foreach ($fields as $k => [$label, $min, $max]): ?>
      <label><?= e($label) ?> <input type="number" name="<?= e($k) ?>" min="<?= $min ?>" max="<?= $max ?>" value="<?= e(setting($k)) ?>" required></label>
    <?php endforeach; ?>
    <label>Hatırlatma günleri <input name="reminder_days" value="<?= e(setting('reminder_days', '14,7,1')) ?>" maxlength="40" data-label="Hatırlatma günleri"></label>
    <p class="step-help">Tarihlerden kaç gün önce e-posta gitsin (virgülle). E-posta şu an <?= e($mailLabel[$mail] ?? $mail) ?>.</p>
    <div class="help-box"><p>ISO 22301 analizlerin ve planların düzenli gözden geçirilmesini ve planların tatbik edilmesini ister. Yaygın uygulama: yılda bir gözden geçirme, yılda en az bir tatbikat, kritik sistemlerde yedekten geri dönüşün yılda en az bir kez denenmesi.</p></div>
  </fieldset>

  <fieldset class="step" data-title="Güvenlik">
    <legend>3. Giriş güvenliği</legend>
    <label class="check"><input type="checkbox" name="require_2fa" value="1" data-label="İki aşamalı doğrulama" data-on="Zorunlu" data-off="İsteğe bağlı"<?= setting('require_2fa') === '1' ? ' checked' : '' ?>>
      Yönetici ve süreklilik sorumluları telefon uygulamasıyla ikinci bir kod girsin (önerilir)</label>
    <p class="step-help">Dizin (LDAP) ile giriş: <?= $ldap['enabled'] ? 'açık' : 'kapalı' ?>. Sunucudaki config.php dosyasından açılır.</p>
  </fieldset>

  <fieldset class="step step-review" data-title="Özet">
    <legend>Kontrol edin</legend>
    <dl data-review></dl>
    <p class="step-help">Kaydettikten sonra süreç listesine geçersiniz. İlk iş: kurumun yaptığı işleri süreç olarak ekleyip her birine bir sahip atamak.</p>
  </fieldset>

  <div class="btn-row"><button class="btn btn-primary" data-step-submit>Kaydet ve devam et</button></div>
</form>
