<?php
use Dayanak\Dayanak;
$v = $c ?? ['name' => '', 'role' => '', 'team' => 'crisis', 'phone' => '', 'phone_alt' => '', 'email' => '', 'caller_id' => null, 'deputy_id' => null, 'sort' => 0];
$others = array_values(array_filter($all, static fn ($o) => !$c || (int) $o['id'] !== (int) $c['id']));
$opts = static function (?int $sel) use ($others): string {
    $h = '<option value="">—</option>';
    foreach ($others as $o) {
        $h .= '<option value="' . (int) $o['id'] . '"' . ((int) $o['id'] === $sel ? ' selected' : '') . '>' . e($o['name'] . ' · ' . $o['role']) . '</option>';
    }
    return $h;
};
?>
<p class="crumbs"><a href="/contacts">Çağrı listesi</a> / <?= $c ? e($c['name']) : 'Yeni' ?></p>
<div class="page-head"><div><h1><?= $c ? 'Kişiyi düzenle' : 'Kişi ekle' ?></h1></div></div>

<form method="post" action="<?= $c ? '/contacts/' . (int) $c['id'] : '/contacts' ?>" class="card stack">
  <?= csrf_field() ?>
  <div class="row">
    <label>Ad soyad <input name="name" maxlength="120" required value="<?= e($v['name']) ?>"></label>
    <label>Kriz ekibindeki görevi <input name="role" maxlength="160" required value="<?= e($v['role']) ?>" placeholder="Ör. Kriz ekibi başkanı, BT altyapı"></label>
    <label>Ekip <select name="team"><?= options(Dayanak::TEAMS, $v['team']) ?></select></label>
  </div>
  <div class="row">
    <label>Telefon <input name="phone" maxlength="40" required value="<?= e($v['phone']) ?>" placeholder="0532 000 00 00" inputmode="tel"></label>
    <label>İkinci telefon <input name="phone_alt" maxlength="40" value="<?= e($v['phone_alt'] ?? '') ?>" inputmode="tel"></label>
    <label>E-posta <input type="email" name="email" maxlength="190" value="<?= e($v['email'] ?? '') ?>"></label>
  </div>
  <div class="row">
    <label>Bu kişiyi kim arar? <select name="caller_id"><?= $opts($v['caller_id'] === null ? null : (int) $v['caller_id']) ?></select></label>
    <label>Ulaşılamazsa kim aranır? <select name="deputy_id"><?= $opts($v['deputy_id'] === null ? null : (int) $v['deputy_id']) ?></select></label>
    <label>Sıra <input type="number" name="sort" min="0" max="999" value="<?= (int) $v['sort'] ?>"></label>
  </div>
  <p class="step-help">"Kim arar" boş bırakılırsa kişi ağacın en üstünde durur (ilk haberi alan). Sıra, aynı kişinin aradığı kişiler arasında önceliktir.</p>
  <div class="btn-row"><button class="btn btn-primary"><?= $c ? 'Kaydet' : 'Ekle' ?></button><a class="btn btn-ghost" href="/contacts">Vazgeç</a></div>
</form>

<?php if ($c): ?>
<form method="post" action="/contacts/<?= (int) $c['id'] ?>/delete" class="btn-row"><?= csrf_field() ?><button class="btn btn-sm btn-danger" data-confirm="<?= e($c['name']) ?> listeden silinsin mi?">Listeden sil</button></form>
<?php endif; ?>
