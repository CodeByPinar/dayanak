<?php
$mailLabel = ['off' => 'kapalı', 'smtp' => 'SMTP', 'log' => 'yalnızca kayıt (deneme)'];
?>
<div class="page-head">
  <div>
    <h1>Bağlantılar</h1>
    <p class="muted">Kurum diziniyle giriş ve e-posta. Ayarlar sunucudaki <code>config.php</code> dosyasındadır; parola ve anahtarlar veritabanına yazılmaz.</p>
  </div>
</div>

<div class="grid-2">
  <section class="card">
    <div class="section-head"><h2>Active Directory / LDAP</h2><?= $ldap['enabled'] ? '<span class="badge t-ok">açık</span>' : '<span class="badge t-muted">kapalı</span>' ?></div>
    <?php if (!$ldap['extension']): ?><p class="warn-text small">PHP ldap eklentisi kurulu değil (php8.3-ldap).</p><?php endif; ?>
    <dl class="kv small">
      <dt>Sunucu</dt><dd class="code"><?= e($ldap['uri'] ?: '—') ?></dd>
      <dt>Arama kökü</dt><dd class="code"><?= e($ldap['base_dn'] ?: '—') ?></dd>
      <dt>Giriş</dt><dd><?= $ldap['enabled'] ? 'Kurum parolasıyla giriş açık · ' . (int) $ldap['users'] . ' dizin kullanıcısı' : 'Kapalı' ?></dd>
      <?php if ($ldap['role_map']): ?><dt>Rol grupları</dt><dd><?php foreach ($ldap['role_map'] as $dn => $role): ?><div><b><?= e(ROLES[$role] ?? $role) ?></b>: <span class="code"><?= e($dn) ?></span></div><?php endforeach; ?></dd><?php endif; ?>
    </dl>
    <p class="small muted">Grubu bir role eşlenen kişi ilk girişte kendiliğinden eklenir. Hiçbir gruba girmeyen kişi, hesabı daha önce açıldıysa "süreç sahibi" olarak girer.</p>
    <?php if ($ldap['enabled']): ?><form method="post" action="/integrations/ldap/test"><?= csrf_field() ?><button class="btn">Bağlantıyı dene</button></form><?php endif; ?>
  </section>

  <section class="card">
    <div class="section-head"><h2>E-posta</h2><span class="badge <?= $mail === 'off' ? 't-muted' : 't-ok' ?>"><?= e($mailLabel[$mail] ?? $mail) ?></span></div>
    <p class="small">Gözden geçirme, bulgu ve tatbikat tarihleri için hatırlatma (<?= e(setting('reminder_days', '14,7,1')) ?> gün önce; kişi başına günde en çok bir e-posta) ve yeni kullanıcılara parola belirleme bağlantısı. Parola hiçbir zaman e-postayla gönderilmez.</p>
    <?php if ($mail !== 'off'): ?><form method="post" action="/integrations/mail/test"><?= csrf_field() ?><button class="btn">Kendime deneme e-postası gönder</button></form><?php endif; ?>
    <?php if ($mails): ?>
      <h3>Son e-postalar</h3>
      <table class="list compact"><tbody>
        <?php foreach ($mails as $m): ?><tr><td class="small nowrap"><?= e(fmt_date($m['created_at'], true)) ?></td><td class="small"><?= e($m['recipient']) ?><div class="muted"><?= e($m['subject']) ?></div></td>
          <td><span class="badge <?= $m['status'] === 'sent' ? 't-ok' : ($m['status'] === 'failed' ? 't-crit' : 't-muted') ?>"><?= e(['sent' => 'gitti', 'failed' => 'gitmedi', 'skipped' => 'atlandı'][$m['status']]) ?></span><?= $m['error'] ? '<div class="muted small">' . e($m['error']) . '</div>' : '' ?></td></tr><?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
  </section>
</div>
