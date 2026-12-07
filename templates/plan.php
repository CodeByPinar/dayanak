<?php
use Dayanak\Auth;
use Dayanak\Dayanak;
use Dayanak\Gaps;
$code = $p['code'];
$manage = can_manage($p['owner_user_id']);
$editable = $manage && in_array($p['status'], ['draft', 'submitted'], true);
$stepN = array_sum(array_map('count', $steps));
?>
<p class="crumbs"><a href="/plans">Planlar</a> / <?= e($code) ?></p>
<div class="page-head">
  <div>
    <h1><?= e($p['title']) ?></h1>
    <p class="muted"><?= status_badge('doc', $p['status']) ?> <span class="code"><?= e($code) ?></span> · sürüm <?= (int) $p['version'] ?> · <?= e(Dayanak::SCENARIOS[$p['scenario']]) ?> · sorumlu <?= $p['owner_name'] ? e($p['owner_name']) : '<span class="warn-text">yok</span>' ?></p>
  </div>
  <div class="actions">
    <a class="btn" href="/plans/<?= e($code) ?>/print"><?= icon('print') ?> Basılı kopya</a>
    <?php if ($editable): ?><a class="btn" href="/plans/<?= e($code) ?>/edit"><?= icon('pen') ?> Düzenle</a><?php endif; ?>
    <?php if ($manage && $p['status'] === 'draft'): ?><form method="post" action="/plans/<?= e($code) ?>/submit"><?= csrf_field() ?><button class="btn btn-primary">Onaya gönder</button></form><?php endif; ?>
    <?php if (Auth::can('edit') && $p['status'] === 'submitted'): ?>
      <form method="post" action="/plans/<?= e($code) ?>/approve"><?= csrf_field() ?><button class="btn btn-primary"<?= (int) $p['owner_user_id'] === Auth::id() ? ' disabled title="Plan sorumlusu kendi planını onaylayamaz"' : '' ?>>Onayla</button></form>
    <?php endif; ?>
  </div>
</div>

<div class="grid-2">
  <section class="card">
    <dl class="kv">
      <dt>Ne zaman, kim devreye alır?</dt><dd class="pre"><?= e($p['activation'] ?? '—') ?></dd>
      <dt>Toplanma yeri</dt><dd><?= e($p['assembly'] ?? '—') ?></dd>
      <dt>Kapsam</dt><dd class="pre"><?= e($p['scope'] ?? '—') ?></dd>
      <?php if ($p['status'] === 'approved'): ?><dt>Onay</dt><dd><?= e($p['approver_name'] ?? '—') ?> · <?= e(fmt_date($p['approved_at'])) ?></dd><?php endif; ?>
      <dt>Gözden geçirme</dt><dd class="<?= $p['status'] === 'approved' && is_overdue($p['review_due']) ? 'warn-text' : '' ?>"><?= e(fmt_date($p['review_due'])) ?></dd>
      <dt>Son tatbikat</dt><dd><?= $p['last_exercise'] ? e(fmt_date($p['last_exercise'])) : 'hiç' ?></dd>
    </dl>
  </section>
  <section class="card">
    <h2>Kapsadığı süreçler</h2>
    <?php if (!$processes): ?><p class="warn-text small">Plan hiçbir süreci kapsamıyor; onaya gönderilemez.</p><?php else: ?>
      <table class="list compact"><tbody>
        <?php foreach ($processes as $pr): ?><tr><td><a href="/processes/<?= (int) $pr['id'] ?>"><?= e($pr['name']) ?></a><?= $pr['mbco'] ? '<div class="muted small">Asgari: ' . e($pr['mbco']) . '</div>' : '' ?></td>
          <td><?= tier_badge($pr['rto_hours']) ?></td><td class="num small nowrap">RTO <?= e(fmt_hours($pr['rto_hours'])) ?><div class="muted">RPO <?= e(fmt_hours($pr['rpo_hours'])) ?></div></td></tr><?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
    <?php if ($gaps): ?><ul class="issue-list"><?php foreach ($gaps as $g): ?><li><span class="badge t-part"><?= e(Gaps::LABELS[$g['code']]) ?></span><span class="small"><?= e($g['text']) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
</div>

<section class="card" id="adimlar">
  <div class="section-head"><h2>Adımlar</h2><span class="muted small"><?= $stepN ?> adım</span></div>
  <?php if (!$editable && in_array($p['status'], ['approved', 'retired'], true)): ?><p class="muted small"><?= icon('lock') ?> Onaylı plan değiştirilemez. Değişiklik için aşağıdan yeni sürüm başlatın.</p><?php endif; ?>
  <?php foreach (Dayanak::PHASES as $ph => [$phLabel, $phHint]): ?>
    <div class="phase">
      <h3><?= e($phLabel) ?> <span class="muted small"><?= e($phHint) ?></span></h3>
      <?php if (!$steps[$ph]): ?><p class="muted small">Bu aşamada adım yok.</p><?php else: ?>
      <ol class="steps">
        <?php foreach ($steps[$ph] as $i => $st): ?>
          <li>
            <?php if ($editable && $editStep === (int) $st['id']): ?>
              <form method="post" action="/plans/<?= e($code) ?>/steps/<?= (int) $st['id'] ?>" class="stack">
                <?= csrf_field() ?>
                <textarea name="action" rows="2" maxlength="1000" required aria-label="Ne yapılacak"><?= e($st['action']) ?></textarea>
                <div class="row">
                  <label>Aşama <select name="phase"><?= options(array_map(static fn ($x) => $x[0], Dayanak::PHASES), $st['phase']) ?></select></label>
                  <label>Kim <input name="responsible" maxlength="160" value="<?= e($st['responsible'] ?? '') ?>"></label>
                  <label>Kaç saat içinde <input name="within_hours" inputmode="decimal" value="<?= e(hours_input($st['within_hours'])) ?>"></label>
                </div>
                <div class="btn-row"><button class="btn btn-primary btn-sm">Kaydet</button><a class="btn btn-ghost btn-sm" href="/plans/<?= e($code) ?>#adimlar">Vazgeç</a></div>
              </form>
            <?php else: ?>
              <div class="step-line">
                <div><span class="pre"><?= e($st['action']) ?></span>
                  <div class="muted small"><?= $st['responsible'] ? e($st['responsible']) : 'sorumlu yazılmadı' ?><?= $st['within_hours'] !== null ? ' · ' . e(fmt_hours($st['within_hours'])) . ' içinde' : '' ?></div></div>
                <?php if ($editable): ?>
                  <div class="step-tools">
                    <?php if ($i > 0): ?><form method="post" action="/plans/<?= e($code) ?>/steps/<?= (int) $st['id'] ?>/up"><?= csrf_field() ?><button class="icon-btn" title="Yukarı" aria-label="Yukarı">↑</button></form><?php endif; ?>
                    <?php if ($i < count($steps[$ph]) - 1): ?><form method="post" action="/plans/<?= e($code) ?>/steps/<?= (int) $st['id'] ?>/down"><?= csrf_field() ?><button class="icon-btn" title="Aşağı" aria-label="Aşağı">↓</button></form><?php endif; ?>
                    <a class="icon-btn" href="/plans/<?= e($code) ?>?step=<?= (int) $st['id'] ?>#adimlar" title="Düzenle" aria-label="Düzenle"><?= icon('pen') ?></a>
                    <form method="post" action="/plans/<?= e($code) ?>/steps/<?= (int) $st['id'] ?>/delete"><?= csrf_field() ?><button class="icon-btn" data-confirm="Adım silinsin mi?" title="Sil" aria-label="Sil"><?= icon('trash') ?></button></form>
                  </div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <?php if ($editable): ?>
    <form method="post" action="/plans/<?= e($code) ?>/steps" class="stack add-step">
      <?= csrf_field() ?>
      <h3>Adım ekle</h3>
      <label>Ne yapılacak? <textarea name="action" rows="2" maxlength="1000" required placeholder="Ör. ERP sunucusunu yedekten ayağa kaldır; muhasebeye bilgi ver"></textarea></label>
      <div class="row">
        <label>Aşama <select name="phase"><?= options(array_map(static fn ($x) => $x[0], Dayanak::PHASES), query('phase', 'activate')) ?></select></label>
        <label>Kim yapar? <input name="responsible" maxlength="160" placeholder="Görev adı yazın: BT müdürü, vardiya amiri"></label>
        <label>Kaç saat içinde? <input name="within_hours" inputmode="decimal" placeholder="Ör. 2"></label>
      </div>
      <div class="btn-row"><button class="btn btn-primary">Ekle</button></div>
      <p class="muted small">Kişi adı yerine görev adı yazın; kişi değişse de plan geçerli kalır. Telefonlar çağrı listesinden basılı kopyaya eklenir.</p>
    </form>
  <?php endif; ?>
</section>

<div class="grid-2">
  <section class="card">
    <div class="section-head"><h2>Tatbikat ve kesintiler</h2><?php if (Auth::can('edit')): ?><a class="btn btn-sm" href="/exercises/new?plan=<?= (int) $p['id'] ?>">Tatbikat planla</a><?php endif; ?></div>
    <?php if (!$exercises && !$incidents): ?><p class="muted small">Plan henüz tatbik edilmedi ve gerçek bir kesintide kullanılmadı.</p><?php else: ?>
      <table class="list compact"><tbody>
        <?php foreach ($exercises as $x): ?><tr><td><a href="/exercises/<?= e($x['code']) ?>"><?= e($x['title']) ?></a><div class="muted small">Tatbikat · <?= e(fmt_date($x['held_on'] ?? $x['planned_on'])) ?></div></td>
          <td><?= $x['status'] === 'done' ? status_badge('result', $x['result']) : status_badge('exercise', $x['status']) ?></td></tr><?php endforeach; ?>
        <?php foreach ($incidents as $i): ?><tr><td><a href="/incidents/<?= e($i['code']) ?>"><?= e($i['title']) ?></a><div class="muted small">Gerçek kesinti · <?= e(fmt_date($i['activated_at'], true)) ?></div></td>
          <td><?= status_badge('incident', $i['status']) ?></td></tr><?php endforeach; ?>
      </tbody></table>
    <?php endif; ?>
  </section>
  <section class="card">
    <h2>Onaylı sürümler</h2>
    <?php if (!$versions): ?><p class="muted small">Henüz onaylanmış sürüm yok.</p><?php else: ?>
      <table class="list compact"><tbody>
        <?php foreach ($versions as $v): ?><tr><td><a href="/plans/<?= e($code) ?>/v/<?= (int) $v['version'] ?>">Sürüm <?= (int) $v['version'] ?></a></td><td class="small"><?= e($v['approver_name'] ?? '—') ?></td><td class="small nowrap"><?= e(fmt_date($v['approved_at'])) ?></td></tr><?php endforeach; ?>
      </tbody></table>
      <p class="muted small">Onaylanan her sürümün kopyası değiştirilemez ve silinemez.</p>
    <?php endif; ?>
  </section>
</div>

<?php if ($manage && in_array($p['status'], ['submitted', 'approved'], true) || Auth::can('edit') && $p['status'] !== 'retired'): ?>
<section class="card danger-zone">
  <?php if ($manage && $p['status'] === 'approved'): ?>
    <h2>Yeni sürüm</h2>
    <form method="post" action="/plans/<?= e($code) ?>/reopen" class="inline-form"><?= csrf_field() ?>
      <input name="reason" maxlength="500" required placeholder="Ne değişecek? (ör. kargo firması değişti)" aria-label="Neden">
      <button class="btn" data-confirm="Plan taslağa döner, sürüm <?= (int) $p['version'] + 1 ?> olur. Onaylı sürüm <?= (int) $p['version'] ?> kopyada kalır. Devam edilsin mi?">Yeni sürüm başlat</button></form>
  <?php elseif ($manage && $p['status'] === 'submitted'): ?>
    <h2>Onaydan geri çek</h2>
    <form method="post" action="/plans/<?= e($code) ?>/reopen" class="inline-form"><?= csrf_field() ?><input type="hidden" name="reason" value=""><button class="btn">Taslağa döndür</button></form>
  <?php endif; ?>
  <?php if (Auth::can('edit') && $p['status'] !== 'retired'): ?>
    <h2>Yürürlükten kaldır</h2>
    <form method="post" action="/plans/<?= e($code) ?>/retire" class="inline-form"><?= csrf_field() ?>
      <input name="reason" maxlength="500" required placeholder="Neden? (ör. yerine PLN-… geldi)" aria-label="Neden">
      <button class="btn btn-danger" data-confirm="Plan yürürlükten kalkar ve bir daha değiştirilemez. Devam edilsin mi?">Kaldır</button></form>
  <?php endif; ?>
</section>
<?php endif; ?>
