<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
use Dayanak\Gaps;
$id = (int) $p['id'];
$manage = can_manage($p['owner_user_id']);
$rto = $p['rto_hours'] !== null ? (float) $p['rto_hours'] : null;
$rpo = $p['rpo_hours'] !== null ? (float) $p['rpo_hours'] : null;
$suggested = Dayanak::suggestedMtpd($impacts);
?>
<p class="crumbs"><a href="/processes">Süreçler</a> / <?= e($p['name']) ?></p>
<div class="page-head">
  <div>
    <h1><?= e($p['name']) ?></h1>
    <p class="muted"><?= status_badge('doc', $p['status']) ?> <?= tier_badge($p['rto_hours']) ?><?= $p['is_active'] ? '' : ' <span class="badge t-muted">pasif</span>' ?>
      · <?= e($p['department'] ?? 'birim yok') ?> · sahibi <?= $p['owner_name'] ? e($p['owner_name']) : '<span class="warn-text">yok</span>' ?></p>
  </div>
  <div class="actions">
    <?php if ($manage && $p['status'] !== 'approved'): ?><a class="btn" href="/processes/<?= $id ?>/edit"><?= icon('pen') ?> Düzenle</a><?php endif; ?>
    <?php if ($manage && $p['status'] === 'draft'): ?>
      <form method="post" action="/processes/<?= $id ?>/submit"><?= csrf_field() ?><button class="btn btn-primary">Onaya gönder</button></form>
    <?php endif; ?>
    <?php if (Auth::can('edit') && $p['status'] === 'submitted'): ?>
      <form method="post" action="/processes/<?= $id ?>/approve"><?= csrf_field() ?><button class="btn btn-primary"<?= (int) $p['owner_user_id'] === Auth::id() ? ' disabled title="Süreç sahibi kendi analizini onaylayamaz"' : '' ?>>Onayla</button></form>
    <?php endif; ?>
  </div>
</div>

<?php if ($p['status'] === 'approved'): ?>
  <p class="small muted"><?= icon('check') ?> <?= e($p['approver_name'] ?? '—') ?> tarafından <?= e(fmt_date($p['approved_at'])) ?> tarihinde onaylandı · gözden geçirme: <span class="<?= is_overdue($p['review_due']) ? 'warn-text' : '' ?>"><?= e(fmt_date($p['review_due'])) ?></span></p>
<?php elseif ($p['status'] === 'submitted'): ?>
  <p class="small muted"><?= e(fmt_date($p['submitted_at'], true)) ?> tarihinde onaya gönderildi. Süreklilik sorumlusu onaylayınca kesinleşir.</p>
<?php endif; ?>

<div class="grid-2">
  <section class="card">
    <h2>Hedefler</h2>
    <dl class="kv">
      <dt>En uzun kabul edilebilir kesinti (MTPD)</dt><dd><?= e(fmt_hours($p['mtpd_hours'])) ?><?= $suggested && $p['mtpd_hours'] !== null && (float) $p['mtpd_hours'] > $suggested ? ' <span class="warn-text small">· etki tablosu ' . e(fmt_hours($suggested)) . ' diyor</span>' : '' ?></dd>
      <dt>Kurtarma süresi hedefi (RTO)</dt><dd><b><?= e(fmt_hours($p['rto_hours'])) ?></b></dd>
      <dt>Kabul edilebilir veri kaybı (RPO)</dt><dd><?= e(fmt_hours($p['rpo_hours'])) ?></dd>
      <dt>Asgari hizmet düzeyi</dt><dd><?= e($p['mbco'] ?? '—') ?></dd>
      <dt>Asgari personel</dt><dd><?= $p['min_staff'] !== null ? (int) $p['min_staff'] . ' kişi' : '—' ?></dd>
      <dt>Yoğun dönemler</dt><dd><?= e($p['peak'] ?? '—') ?></dd>
      <dt>Elle çalışma yolu</dt><dd class="pre"><?= e($p['workaround'] ?? '—') ?></dd>
    </dl>
    <?php if ($p['description']): ?><p class="small muted pre"><?= e($p['description']) ?></p><?php endif; ?>
  </section>

  <section class="card">
    <h2>Zamana göre etki</h2>
    <?php if (!$impacts): ?>
      <p class="muted small">Etki tablosu doldurulmadı.<?= $manage && $p['status'] !== 'approved' ? ' <a href="/processes/' . $id . '/edit">Doldurun</a>.' : '' ?></p>
    <?php else: ?>
      <table class="list compact impact-table">
        <thead><tr><th></th><?php foreach (Dayanak::HORIZONS as $hl): ?><th><?= e($hl) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach (Dayanak::IMPACTS as $cat => [$label]): ?>
          <tr><td class="small"><?= e($label) ?></td><?php foreach (array_keys(Dayanak::HORIZONS) as $h): $sc = $impacts[$cat][$h] ?? 0; ?><td><span class="sc sc-<?= $sc ?>"><?= e(Dayanak::SCORES[$sc]) ?></span></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <p class="muted small"><?= $suggested ? 'Etki ilk kez ' . e(fmt_hours($suggested)) . ' sonunda "yüksek" oluyor.' : 'Bir hafta içinde "yüksek" etki yok.' ?></p>
    <?php endif; ?>
  </section>
</div>

<?php if ($gaps): ?>
<section class="card">
  <h2>Açıklar</h2>
  <ul class="issue-list">
    <?php foreach ($gaps as $g): ?><li><span class="badge t-<?= $g['level'] === 'crit' ? 'crit' : 'part' ?>"><?= e(Gaps::LABELS[$g['code']]) ?></span><span class="small"><?= e($g['text']) ?></span></li><?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

<section class="card" id="bagimliliklar">
  <div class="section-head"><h2>Bağımlılıklar</h2><?php if ($manage): ?><a class="btn btn-sm" href="/resources/new?process=<?= $id ?>">Yeni kaynak</a><?php endif; ?></div>
  <p class="muted small">Süreç çalışmak için nelere ihtiyaç duyuyor? Kaynağın kurtarma süresi RTO'dan uzunsa ya da yedekleme aralığı RPO'dan uzunsa kırmızı görünür.</p>
  <?php if (!$resources): ?>
    <p class="warn-text small">Henüz bağımlılık yok.</p>
  <?php else: ?>
  <div class="table-wrap"><table class="list">
    <thead><tr><th>Kaynak</th><th>Tür</th><th class="num">Kurtarma süresi</th><th class="num">Yedekleme aralığı</th><th>Yedeği / alternatifi</th><?= $manage ? '<th></th>' : '' ?></tr></thead>
    <tbody>
    <?php foreach ($resources as $r):
      $rec = $r['recovery_hours'] !== null ? (float) $r['recovery_hours'] : null;
      $recBad = $rto !== null && $rec !== null && $rec > $rto;
      $bkBad = $r['kind'] === 'system' && $rpo !== null && $r['backup_hours'] !== null && (float) $r['backup_hours'] > $rpo; ?>
      <tr>
        <td><a href="/resources/<?= (int) $r['id'] ?>"><?= e($r['name']) ?></a><?= $r['is_active'] ? '' : ' <span class="badge t-muted">pasif</span>' ?><?= $r['note'] ? '<div class="muted small">' . e($r['note']) . '</div>' : '' ?></td>
        <td class="small"><?= e(Dayanak::RESOURCE_KINDS[$r['kind']][0]) ?></td>
        <td class="num small nowrap <?= $recBad ? 'warn-text' : '' ?>"><?= in_array($r['kind'], ['system', 'supplier', 'site'], true) ? ($rec !== null ? e(fmt_hours($rec)) : '<span class="muted">bilinmiyor</span>') : '<span class="muted">—</span>' ?></td>
        <td class="num small nowrap <?= $bkBad ? 'warn-text' : '' ?>"><?= $r['kind'] === 'system' ? e(fmt_hours($r['backup_hours'])) : '<span class="muted">—</span>' ?></td>
        <td class="small"><?= $r['alternative'] ? e($r['alternative']) : (in_array($r['kind'], ['person', 'supplier', 'site'], true) ? '<span class="' . ($rto !== null && $rto <= Gaps::IMPORTANT_RTO ? 'warn-text' : 'muted') . '">yok</span>' : '<span class="muted">—</span>') ?></td>
        <?php if ($manage): ?><td><form method="post" action="/processes/<?= $id ?>/resources/<?= (int) $r['id'] ?>/delete"><?= csrf_field() ?><button class="btn btn-sm btn-ghost" data-confirm="<?= e($r['name']) ?> bu sürecin bağımlılıklarından çıkarılsın mı?">Çıkar</button></form></td><?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
  <?php if ($manage): ?>
    <form method="post" action="/processes/<?= $id ?>/resources" class="inline-form">
      <?= csrf_field() ?>
      <select name="resource_id" required aria-label="Kaynak"><option value="">Kaynak seçin…</option>
        <?php foreach ($options as $grp => $items): ?><optgroup label="<?= e($grp) ?>"><?php foreach ($items as $rid => $rn): ?><option value="<?= $rid ?>"><?= e($rn) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?>
      </select>
      <input name="note" maxlength="300" placeholder="Not (ör. yalnızca fatura modülü)" aria-label="Not">
      <button class="btn">Ekle</button>
    </form>
  <?php endif; ?>
</section>

<div class="grid-2">
  <section class="card">
    <div class="section-head"><h2>Planlar</h2><?php if (Auth::can('edit')): ?><a class="btn btn-sm" href="/plans/new?process=<?= $id ?>">Plan yaz</a><?php endif; ?></div>
    <?php if (!$plans): ?><p class="small <?= $p['status'] === 'approved' ? 'warn-text' : 'muted' ?>">Bu süreci kapsayan plan yok.</p><?php else: ?>
      <table class="list compact"><tbody>
        <?php foreach ($plans as $pl): ?><tr><td><a href="/plans/<?= e($pl['code']) ?>"><?= e($pl['code']) ?> <?= e($pl['title']) ?></a><div class="muted small"><?= e(Dayanak::SCENARIOS[$pl['scenario']]) ?> · sürüm <?= (int) $pl['version'] ?></div></td><td><?= status_badge('doc', $pl['status']) ?></td></tr><?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
  </section>
  <section class="card">
    <h2>Tatbikat ve kesintilerde ölçülen</h2>
    <?php if (!$results && !$incidents): ?><p class="muted small">Henüz ölçüm yok. Tatbikatta ya da gerçek kesintide sürecin ne kadar sürede geri geldiği burada görünür.</p><?php else: ?>
      <table class="list compact"><tbody>
        <?php foreach ($results as $r): $bad = $rto !== null && (float) $r['achieved_hours'] > $rto; ?>
          <tr><td><a href="/exercises/<?= e($r['code']) ?>"><?= e($r['title']) ?></a><div class="muted small">Tatbikat · <?= e(fmt_date($r['held_on'])) ?></div></td>
            <td class="num nowrap <?= $bad ? 'warn-text' : 'ok-text' ?>"><?= e(fmt_hours($r['achieved_hours'])) ?></td></tr>
        <?php endforeach; ?>
        <?php foreach ($incidents as $r): $h = hours_between($r['down_at'], $r['restored_at'] ?? date('Y-m-d H:i:s')); $bad = $rto !== null && $h > $rto; ?>
          <tr><td><a href="/incidents/<?= e($r['code']) ?>"><?= e($r['title']) ?></a><div class="muted small">Gerçek kesinti · <?= e(fmt_date($r['down_at'])) ?><?= $r['restored_at'] ? '' : ' · sürüyor' ?></div></td>
            <td class="num nowrap <?= $bad ? 'warn-text' : 'ok-text' ?>"><?= e(fmt_hours($h)) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table>
      <p class="muted small">Hedef: <?= e(fmt_hours($p['rto_hours'])) ?>.</p>
    <?php endif; ?>
  </section>
</div>

<?php if ($manage && $p['status'] !== 'draft'): ?>
<section class="card danger-zone">
  <h2><?= $p['status'] === 'approved' ? 'Analizi değiştir' : 'Onaydan geri çek' ?></h2>
  <form method="post" action="/processes/<?= $id ?>/reopen" class="inline-form">
    <?= csrf_field() ?>
    <input name="reason" maxlength="500" placeholder="<?= $p['status'] === 'approved' ? 'Neden? (ör. yeni sistem devreye girdi)' : 'İsteğe bağlı not' ?>"<?= $p['status'] === 'approved' ? ' required' : '' ?> aria-label="Neden">
    <button class="btn"<?= $p['status'] === 'approved' ? ' data-confirm="Analiz taslağa döner ve yeniden onay gerekir. Devam edilsin mi?"' : '' ?>>Yeniden aç</button>
  </form>
  <?php if ($p['status'] === 'approved'): ?><p class="muted small">Onaylı analiz değiştirilemez. Yeniden açınca taslağa döner; değişiklikten sonra yeniden onaya gönderilir. Önceki onay denetim izinde kalır.</p><?php endif; ?>
</section>
<?php endif; ?>
<?php if (Auth::can('edit')): ?>
  <form method="post" action="/processes/<?= $id ?>/active" class="btn-row"><?= csrf_field() ?><input type="hidden" name="active" value="<?= $p['is_active'] ? '0' : '1' ?>">
    <button class="btn btn-sm btn-ghost"<?= $p['is_active'] ? ' data-confirm="Süreç pasife alınsın mı? Açıklarda ve raporda görünmez."' : '' ?>><?= $p['is_active'] ? 'Pasife al (artık yapılmıyor)' : 'Yeniden etkinleştir' ?></button></form>
<?php endif; ?>
