<?php
use Dayanak\Auth;
use Dayanak\Contacts;
use Dayanak\Dayanak;
$edit = Auth::can('edit');
$days = (int) setting('contact_verify_days', '180');
?>
<div class="page-head">
  <div>
    <h1>Çağrı listesi</h1>
    <p class="muted">Kesinti anında kimin kimi arayacağı. Girintili kişiyi bir üstündeki arar; ulaşılamazsa yedeği aranır. Numaralar <?= $days ?> günde bir doğrulanmalı (ör. çağrı ağacı denemesiyle).</p>
  </div>
  <div class="actions">
    <a class="btn" href="/contacts/print"><?= icon('print') ?> Basılı liste</a>
    <?php if ($edit): ?><a class="btn btn-primary" href="/contacts/new">Kişi ekle</a><?php endif; ?>
  </div>
</div>

<?php if (!$rows): ?>
  <section class="card empty"><p class="muted">Liste boş. Kriz ekibinin başındaki kişiden başlayın; sonra her kişiyi kimin arayacağını seçin.</p></section>
<?php else: ?>
<form method="post" action="/contacts/verify" id="verify"><?= csrf_field() ?></form>
<div class="table-wrap"><table class="list">
  <thead><tr><?php if ($edit): ?><th><input type="checkbox" data-check-all="ct" aria-label="Tümünü seç"></th><?php endif; ?><th>Kişi</th><th>Ekip</th><th>Telefon</th><th>Ulaşılamazsa</th><th>Doğrulandı</th><?= $edit ? '<th></th>' : '' ?></tr></thead>
  <tbody>
  <?php foreach ($tree as [$c, $depth]): $stale = Contacts::isStale($c['verified_on']); ?>
    <tr>
      <?php if ($edit): ?><td><input type="checkbox" name="ids[]" value="<?= (int) $c['id'] ?>" form="verify" data-group="ct" aria-label="<?= e($c['name']) ?>"></td><?php endif; ?>
      <td class="tree-cell tree-<?= min($depth, 4) ?>"><?= $depth ? '<span class="muted">↳</span> ' : '' ?><b><?= e($c['name']) ?></b><div class="muted small"><?= e($c['role']) ?></div></td>
      <td class="small"><?= e(Dayanak::TEAMS[$c['team']]) ?></td>
      <td class="nowrap"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $c['phone'])) ?>"><?= e($c['phone']) ?></a><?= $c['phone_alt'] ? '<div class="small"><a href="tel:' . e(preg_replace('/[^0-9+]/', '', $c['phone_alt'])) . '">' . e($c['phone_alt']) . '</a></div>' : '' ?><?= $c['email'] ? '<div class="muted small">' . e($c['email']) . '</div>' : '' ?></td>
      <td class="small"><?= e($c['deputy_name'] ?? '—') ?></td>
      <td class="small nowrap <?= $stale ? 'warn-text' : 'muted' ?>"><?= $c['verified_on'] ? e(fmt_date($c['verified_on'])) : 'hiç' ?></td>
      <?php if ($edit): ?><td><a class="btn btn-sm btn-ghost" href="/contacts/<?= (int) $c['id'] ?>/edit">Düzenle</a></td><?php endif; ?>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
<?php if ($edit): ?>
  <div class="btn-row"><button class="btn" form="verify">Seçilenlerin numarası bugün doğrulandı</button><span class="muted small"><span data-count-of="ids[]">0</span> kişi seçili</span></div>
<?php endif; ?>
<?php endif; ?>
