<?php
use Dayanak\Dayanak;
?>
<article class="doc">
  <header class="doc-head">
    <div>
      <p class="doc-org"><?= e(setting('org_name')) ?></p>
      <h1>Çağrı listesi</h1>
      <p class="doc-sub">Kesinti ve kriz anında aranacak kişiler</p>
    </div>
    <table class="doc-meta"><tr><th>Basım</th><td><?= e(date('d.m.Y H:i')) ?></td></tr><tr><th>Kişi</th><td><?= count($tree) ?></td></tr></table>
  </header>
  <table class="grid">
    <thead><tr><th>Kişi</th><th>Görev</th><th>Ekip</th><th>Telefon</th><th>İkinci telefon</th><th>Ulaşılamazsa</th><th>Doğrulandı</th></tr></thead>
    <tbody>
    <?php foreach ($tree as [$c, $depth]): ?>
      <tr><td><?= str_repeat('&nbsp;&nbsp;&nbsp;', $depth) ?><?= $depth ? '↳ ' : '' ?><b><?= e($c['name']) ?></b></td><td class="small"><?= e($c['role']) ?></td><td class="small"><?= e(Dayanak::TEAMS[$c['team']]) ?></td>
        <td class="code"><?= e($c['phone']) ?></td><td class="code"><?= e($c['phone_alt'] ?? '') ?></td><td class="small"><?= e($c['deputy_name'] ?? '') ?></td><td class="small"><?= e(fmt_date($c['verified_on'])) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <footer class="doc-foot small">Girintili kişiyi bir üstündeki arar. Ulaşılamayan kişinin yerine yedeği aranır. Kişisel veri içerir; yalnızca kriz ekibine dağıtın.</footer>
</article>
