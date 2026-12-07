<div class="page-head"><div><h1>Ayarlar</h1>
  <p class="muted">Bağlantı ayarları (dizin, e-posta) sunucudaki config.php dosyasındadır; bkz. <a href="/integrations">Bağlantılar</a>.</p></div></div>

<form method="post" action="/settings" class="stack">
  <?= csrf_field() ?>
  <section class="card stack">
    <h2>Kurum</h2>
    <label>Kurum adı <input name="org_name" value="<?= e(setting('org_name')) ?>" maxlength="200" required></label>
  </section>

  <section class="card stack">
    <h2>Kurallar</h2>
    <div class="row">
      <?php foreach ($fields as $k => [$label, $min, $max]): ?>
        <label><?= e($label) ?> <input type="number" name="<?= e($k) ?>" min="<?= $min ?>" max="<?= $max ?>" value="<?= e(setting($k)) ?>" required></label>
      <?php endforeach; ?>
    </div>
    <p class="muted small">Bu süreler aşıldığında kayıt Açıklar sayfasında uyarı verir. ISO 22301 süreleri kurumun belirlemesini ister; yaygın uygulama yılda bir gözden geçirme ve yılda en az bir tatbikattır.</p>
    <label>Hatırlatma günleri <input name="reminder_days" value="<?= e(setting('reminder_days', '14,7,1')) ?>" maxlength="40" pattern="[0-9, ]*"></label>
    <p class="muted small">Gözden geçirme, bulgu ve tatbikat tarihlerinden kaç gün önce e-posta gitsin? Virgülle ayırın (ör. 14,7,1). Tarihi geçen kayıtlar her pazartesi yeniden hatırlatılır. Kişi başına günde en çok bir e-posta gider.</p>
  </section>

  <section class="card stack">
    <h2>Güvenlik</h2>
    <label class="check"><input type="checkbox" name="require_2fa" value="1"<?= setting('require_2fa', '0') === '1' ? ' checked' : '' ?>>
      Yönetici ve süreklilik sorumluları için iki aşamalı doğrulama zorunlu</label>
    <p class="muted small">Süreç sahipleri ve denetçiler için isteğe bağlıdır. Dizin (LDAP) ile girenlerde de geçerlidir.</p>
  </section>

  <div><button class="btn btn-primary">Kaydet</button></div>
</form>
