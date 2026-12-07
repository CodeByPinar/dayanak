<div class="auth">
  <aside class="auth-hero">
    <div class="brand-line"><span class="brand-mark">D</span> Dayanak</div>
    <div>
      <h2>İş sürekliliği</h2>
      <p>Hangi işin ne kadar durabileceğini, neye bağlı olduğunu ve kesintide ne yapılacağını tek yerde tutar.</p>
    </div>
    <ul class="auth-points">
      <li><?= icon('clock') ?><span><b>İş etki analizi</b>Her süreç için kurtarma süresi ve veri kaybı hedefi; süreç sahibi doldurur, süreklilik sorumlusu onaylar.</span></li>
      <li><?= icon('radar') ?><span><b>Açıklar</b>Hedefi tutmayan sistem, yedeği olmayan kişi ve tedarikçi, planı olmayan süreç kendiliğinden listelenir.</span></li>
      <li><?= icon('doc') ?><span><b>Plan, tatbikat, kesinti</b>Onaylı planın basılı kopyası, tatbikat sonuçları ve gerçek kesintilerin zaman çizelgesi. Denetçiye rapor hazır.</span></li>
    </ul>
    <p class="auth-foot"><?= e(setting('org_name')) ?> · Dayanak <?= e(DAYANAK_VERSION) ?></p>
  </aside>
  <div class="login-card">
    <div class="login-head">
      <div>
        <h1>Giriş yap</h1>
        <p class="muted"><?= $ldap ? 'Kurum (Windows) hesabınızla girin.' : 'Dayanak hesabınızla devam edin.' ?></p>
      </div>
    </div>
    <form method="post" action="/login" class="stack">
      <?= csrf_field() ?>
      <label><?= $ldap ? 'Kullanıcı adı ya da e-posta' : 'E-posta' ?> <input <?= $ldap ? '' : 'type="email" ' ?>name="email" required autocomplete="username" autofocus placeholder="<?= $ldap ? 'ad.soyad' : 'ad.soyad@kurum.com.tr' ?>"></label>
      <label>Parola <input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn btn-primary">Giriş yap</button>
    </form>
  </div>
</div>
