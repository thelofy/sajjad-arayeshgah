<?php $perks = $edit ? array_column(json_decode((string)$edit['perks'], true) ?: [], 'count', 'service_id') : []; ?>
<div class="cols">
  <div class="c-7">
    <section class="box">
      <div class="box__head"><h2>طرح‌ها</h2></div>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>طرح</th><th class="num">قیمت</th><th>مزایا</th><th class="num">عضو فعال</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($plans as $p): ?><tr<?= (int)$p['active'] ? '' : ' style="opacity:.55"' ?>>
          <td><strong><?= e($p['name']) ?></strong><br><span class="hint-s"><?= fa_digits((int)$p['duration_days']) ?> روز</span></td>
          <td class="num"><?= money($p['price'], false) ?></td>
          <td class="wrap-ok hint-s"><?= e(implode('، ', Extras::planPerksText($p))) ?></td>
          <td class="num"><?= fa_digits((int)$p['members']) ?></td>
          <td><a class="btn btn--xs btn--ghost" href="<?= url('admin/memberships', ['edit' => $p['id']]) ?>">ویرایش</a> <form method="post" class="inline" action="<?= url('admin/memberships') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn--xs btn--ghost" name="act" value="toggle"><?= (int)$p['active'] ? 'توقف فروش' : 'فعال' ?></button></form></td>
        </tr><?php endforeach; ?>
        <?php if (!$plans): ?><tr><td colspan="5" class="center muted">طرحی تعریف نشده.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </section>
    <section class="box">
      <div class="box__head"><h2>اعضای فعال</h2></div>
      <div class="tbl-wrap"><table class="tbl">
        <thead><tr><th>مشتری</th><th>طرح</th><th>باقی‌مانده</th><th>تا</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($members as $m): $rem = json_decode((string)$m['remaining'], true) ?: []; ?><tr>
          <td><a href="<?= url('admin/customers/' . $m['user_id']) ?>"><?= e($m['uname'] ?: fa_digits($m['umobile'])) ?></a></td>
          <td><?= e($m['pname']) ?></td>
          <td class="hint-s"><?php $parts = []; foreach ($rem as $sid => $c) { $n = null; foreach ($services as $s) if ((int)$s['id'] === (int)$sid) $n = $s['name']; $parts[] = ($n ?? '#' . $sid) . ': ' . fa_digits((int)$c); } echo e(implode('، ', $parts)); ?></td>
          <td><?= e(jdate($m['ends_at'], 'Y/m/d')) ?></td>
          <td><form method="post" class="inline" action="<?= url('admin/memberships') ?>" data-confirm="اشتراک این مشتری لغو شود؟ مبلغ خودکار برنمی‌گردد."><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><button class="btn btn--xs btn--ghost" name="act" value="cancel_m">لغو</button></form></td>
        </tr><?php endforeach; ?>
        <?php if (!$members): ?><tr><td colspan="5" class="center muted">عضو فعالی نیست.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
    </section>
  </div>
  <div class="c-5">
    <section class="box">
      <div class="box__head"><h2><?= $edit ? 'ویرایش «' . e($edit['name']) . '»' : 'طرح جدید' ?></h2><?php if ($edit): ?><a class="hint-s" href="<?= url('admin/memberships') ?>">انصراف</a><?php endif; ?></div>
      <form method="post" action="<?= url('admin/memberships') ?>" class="stack-3"><?= csrf_field() ?><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
        <div class="field"><label for="mn">نام طرح</label><input class="input" id="mn" name="name" value="<?= e($edit['name'] ?? '') ?>" maxlength="120" required></div>
        <div class="field"><label for="md">توضیح</label><textarea class="textarea" id="md" name="description" maxlength="1000" style="min-height:60px"><?= e($edit['description'] ?? '') ?></textarea></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
          <div class="field"><label for="mp">قیمت (تومان)</label><input class="input ltr" id="mp" name="price" value="<?= (int)($edit['price'] ?? 0) ?: '' ?>" inputmode="numeric" data-money required></div>
          <div class="field"><label for="mdd">مدت (روز)</label><input class="input ltr" id="mdd" name="duration_days" value="<?= (int)($edit['duration_days'] ?? 30) ?>" inputmode="numeric"></div>
          <div class="field"><label for="ms">تخفیف فروشگاه (٪)</label><input class="input ltr" id="ms" name="shop_discount_pct" value="<?= (int)($edit['shop_discount_pct'] ?? 0) ?>" inputmode="numeric"></div>
          <div class="field"><label for="mso">ترتیب</label><input class="input ltr" id="mso" name="sort" value="<?= (int)($edit['sort'] ?? 0) ?>" inputmode="numeric"></div>
        </div>
        <fieldset style="border:0;padding:0;margin:0"><legend class="label" style="margin-bottom:8px">خدمات رایگان در هر دوره (تعداد)</legend>
          <div class="stack-2"><?php foreach ($services as $s): ?><label style="display:flex;justify-content:space-between;align-items:center;gap:8px"><span><?= e($s['name']) ?></span><input class="input ltr" style="width:72px;min-height:36px" name="perk[<?= (int)$s['id'] ?>]" value="<?= (int)($perks[$s['id']] ?? 0) ?: '' ?>" inputmode="numeric" placeholder="۰"></label><?php endforeach; ?></div>
        </fieldset>
        <button class="btn btn--sm">ذخیره طرح</button>
      </form>
    </section>
  </div>
</div>
