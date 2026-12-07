<?php
use Dayanak\Dayanak;
$total = count($r['processes']) + count($r['resources']) + count($r['plans']) + count($r['contacts']);
?>
<div class="page-head"><div><h1>Arama</h1>
  <p class="muted"><?= $q === '' ? 'Süreç, kaynak, plan ya da kişi adı yazın.' : e("“{$q}” için {$total} sonuç") ?></p></div></div>

<form method="get" action="/search" class="card inline-form">
  <input name="q" value="<?= e($q) ?>" minlength="2" maxlength="100" aria-label="Aranacak" autofocus>
  <button class="btn btn-primary">Ara</button>
</form>

<?php if ($r['processes']): ?>
<section class="card"><h2>Süreçler</h2><ul class="plain">
  <?php foreach ($r['processes'] as $p): ?><li><a href="/processes/<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a> <span class="muted small">· <?= e($p['department'] ?? '') ?> · RTO <?= e(fmt_hours($p['rto_hours'])) ?></span></li><?php endforeach; ?>
</ul></section>
<?php endif; ?>

<?php if ($r['resources']): ?>
<section class="card"><h2>Kaynaklar</h2><ul class="plain">
  <?php foreach ($r['resources'] as $x): ?><li><a href="/resources/<?= (int) $x['id'] ?>"><?= e($x['name']) ?></a> <span class="muted small">· <?= e(Dayanak::RESOURCE_KINDS[$x['kind']][0]) ?></span></li><?php endforeach; ?>
</ul></section>
<?php endif; ?>

<?php if ($r['plans']): ?>
<section class="card"><h2>Planlar</h2><ul class="plain">
  <?php foreach ($r['plans'] as $p): ?><li><a href="/plans/<?= e($p['code']) ?>"><?= e($p['code'] . ' ' . $p['title']) ?></a> <span class="muted small">· <?= e(Dayanak::STATUSES[$p['status']]) ?></span></li><?php endforeach; ?>
</ul></section>
<?php endif; ?>

<?php if ($r['contacts']): ?>
<section class="card"><h2>Çağrı listesi</h2><ul class="plain">
  <?php foreach ($r['contacts'] as $c): ?><li><b><?= e($c['name']) ?></b> <span class="muted small">· <?= e($c['role'] ?? '') ?></span> · <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $c['phone'])) ?>"><?= e($c['phone']) ?></a></li><?php endforeach; ?>
</ul></section>
<?php endif; ?>
