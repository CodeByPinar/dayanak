<?php
use Dayanak\Dayanak;
$d = $data;
$archived ??= false;
$draft = $status !== 'approved';
?>
<article class="doc">
  <?php if ($draft): ?><div class="watermark">TASLAK</div><?php elseif ($archived): ?><div class="watermark">ESKİ SÜRÜM</div><?php endif; ?>
  <header class="doc-head">
    <div>
      <p class="doc-org"><?= e(setting('org_name')) ?></p>
      <h1><?= e($d['title']) ?></h1>
      <p class="doc-sub">İş sürekliliği planı · <?= e(Dayanak::SCENARIOS[$d['scenario']] ?? $d['scenario']) ?></p>
    </div>
    <table class="doc-meta">
      <tr><th>Plan</th><td><?= e($d['code']) ?></td></tr>
      <tr><th>Sürüm</th><td><?= (int) $d['version'] ?><?= $draft ? ' (taslak)' : '' ?></td></tr>
      <tr><th>Sorumlu</th><td><?= e($d['owner'] ?? '—') ?></td></tr>
      <tr><th>Onaylayan</th><td><?= e($d['approved_by'] ?? '—') ?></td></tr>
      <tr><th>Onay tarihi</th><td><?= e(fmt_date($d['approved_at'])) ?></td></tr>
      <tr><th>Basım</th><td><?= e(date('d.m.Y H:i')) ?></td></tr>
    </table>
  </header>

  <h2>Ne zaman, kim devreye alır?</h2>
  <p class="pre"><?= e($d['activation'] ?? '—') ?></p>
  <p><b>Toplanma yeri:</b> <?= e($d['assembly'] ?? '—') ?></p>
  <?php if ($d['scope']): ?><p class="small pre">Kapsam: <?= e($d['scope']) ?></p><?php endif; ?>

  <h2>Kurtarılacak süreçler</h2>
  <table class="grid">
    <thead><tr><th>Süreç</th><th>RTO</th><th>RPO</th><th>Asgari hizmet</th><th>Sistemler yokken</th></tr></thead>
    <tbody>
    <?php foreach ($d['processes'] as $pr): ?>
      <tr><td><b><?= e($pr['name']) ?></b></td><td class="num"><?= e(fmt_hours($pr['rto'])) ?></td><td class="num"><?= e(fmt_hours($pr['rpo'])) ?></td>
        <td class="small"><?= e($pr['mbco'] ?? '') ?></td><td class="small pre"><?= e($pr['workaround'] ?? '') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="small">Süreçler kurtarma önceliğine göre sıralıdır (en kısa RTO önce).</p>

  <h2>Adımlar</h2>
  <table class="grid">
    <thead><tr><th class="w-num">#</th><th>Ne yapılacak</th><th>Kim</th><th>Süre</th><th class="w-check">Yapıldı</th></tr></thead>
    <tbody>
    <?php $n = 0; foreach (Dayanak::PHASES as $ph => [$phLabel, $phHint]): if (empty($d['steps'][$ph])) continue; ?>
      <tr class="group-row"><th colspan="5"><?= e($phLabel) ?> <span class="small">· <?= e($phHint) ?></span></th></tr>
      <?php foreach ($d['steps'][$ph] as $st): $n++; ?>
        <tr><td class="num"><?= $n ?></td><td class="pre"><?= e($st['action']) ?></td><td class="small"><?= e($st['responsible'] ?? '') ?></td>
          <td class="small"><?= $st['within'] !== null ? e(fmt_hours($st['within'])) . ' içinde' : '' ?></td><td></td></tr>
      <?php endforeach; ?>
    <?php endforeach; ?>
    </tbody>
  </table>

  <?php if ($contacts): ?>
  <h2>Çağrı listesi</h2>
  <table class="grid">
    <thead><tr><th>Kişi</th><th>Görev</th><th>Telefon</th><th>İkinci telefon</th><th>Ulaşılamazsa</th></tr></thead>
    <tbody>
    <?php foreach ($contacts as [$c, $depth]): ?>
      <tr><td><?= str_repeat('&nbsp;&nbsp;&nbsp;', $depth) ?><?= $depth ? '↳ ' : '' ?><b><?= e($c['name']) ?></b></td><td class="small"><?= e($c['role']) ?></td>
        <td class="code"><?= e($c['phone']) ?></td><td class="code"><?= e($c['phone_alt'] ?? '') ?></td><td class="small"><?= e($c['deputy_name'] ?? '') ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <p class="small">Girintili kişiyi bir üstündeki arar. Ulaşılamayan kişinin yerine yedeği aranır.</p>
  <?php endif; ?>

  <footer class="doc-foot small">
    <?= $draft ? 'Bu belge onaylanmamış bir taslaktır.' : ($archived ? 'Bu sürüm artık geçerli değil; güncel sürümü kullanın.' : 'Onaylı sürüm. Değişiklikler yeni sürüm olarak onaylanır; eski kopyaları imha edin.') ?>
    Dayanak <?= e(DAYANAK_VERSION) ?> ile üretildi.
  </footer>
</article>
