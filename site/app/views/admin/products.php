<?php $hair = ['straight' => 'صاف', 'wavy' => 'موج‌دار', 'curly' => 'فر', 'thin' => 'نازک']; $low = Settings::int('low_stock_threshold', 3); ?>
<nav class="tabs" aria-label="فیلتر"><?php foreach (['' => 'همه', 'low' => 'موجودی کم', 'off' => 'غیرفعال'] as $k => $l): ?><a href="<?= url('admin/products', array_filter(['f' => $k, 'q' => $q])) ?>"<?= $f === $k ? ' aria-current="page"' : '' ?>><?= $l ?></a><?php endforeach; ?></nav>
<form method="get" action="<?= url('admin/products') ?>" class="toolbar"><?php if ($f): ?><input type="hidden" name="f" value="<?= e($f) ?>"><?php endif; ?><input class="input grow" name="q" value="<?= e($q) ?>" placeholder="نام، برند یا کد کالا" aria-label="جستجو"><button class="btn btn--sm">جستجو</button><span class="hint-s"><?= fa_digits($pg['total']) ?> محصول</span></form>
<div class="cols">
  <div class="c-8">
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><th>محصول</th><th class="num">قیمت</th><th class="num">موجودی</th><th class="num">فروش</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $p): ?>
        <tr<?= (int)$p['active'] ? '' : ' style="opacity:.55"' ?>>
          <td><a href="<?= url('admin/products/' . $p['id']) ?>" style="display:inline-flex;gap:10px;align-items:center"><img class="thumb" src="<?= e(upload_url($p['image'], asset('img/icon.svg'))) ?>" alt="" width="44" height="44" loading="lazy"><span><?= e($p['name']) ?><br><span class="hint-s"><?= e(join_parts([$p['brand'] ?? '', $p['cname'] ?? ''], '، ')) ?></span></span></a><?= (int)$p['featured'] ? ' <span class="badge badge--accent">ویژه</span>' : '' ?></td>
          <td class="num"><?php if ($p['sale_price']): ?><s class="muted"><?= money($p['price'], false) ?></s><br><?= money($p['sale_price'], false) ?><?php else: ?><?= money($p['price'], false) ?><?php endif; ?></td>
          <td class="num"><form method="post" action="<?= url('admin/products') ?>" class="inline" style="gap:4px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><input type="hidden" name="act" value="stock"><input class="input ltr" style="width:64px;min-height:34px;padding:4px 8px<?= (int)$p['stock'] <= $low ? ';border-color:var(--bad)' : '' ?>" name="stock" value="<?= (int)$p['stock'] ?>" inputmode="numeric" aria-label="موجودی" data-autosubmit></form></td>
          <td class="num"><?= fa_digits((int)$p['sold_count']) ?></td>
          <td><form method="post" action="<?= url('admin/products') ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn--xs btn--ghost" name="act" value="feature"><?= (int)$p['featured'] ? 'حذف ویژه' : 'ویژه' ?></button> <button class="btn btn--xs btn--ghost" name="act" value="toggle"><?= (int)$p['active'] ? 'غیرفعال' : 'فعال' ?></button></form></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="center muted" style="padding:32px">محصولی نیست.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?= page_links($pg) ?>
  </div>
  <div class="c-4">
    <section class="box">
      <div class="box__head"><h2>دسته‌های فروشگاه</h2></div>
      <ul class="stack-2" style="list-style:none;padding:0;margin:0 0 16px">
      <?php foreach ($cats as $c): ?><li><form method="post" action="<?= url('admin/product-categories') ?>" class="toolbar" style="margin:0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><input type="hidden" name="active" value="1"><input class="input grow" name="name" value="<?= e($c['name']) ?>" aria-label="نام دسته" maxlength="100"><input class="input ltr" style="width:56px" name="sort" value="<?= (int)$c['sort'] ?>" aria-label="ترتیب"><button class="btn btn--xs btn--ghost" name="act" value="rename">ذخیره</button><button class="btn btn--xs btn--danger" name="act" value="delete">حذف</button></form></li><?php endforeach; ?>
      </ul>
      <form method="post" action="<?= url('admin/product-categories') ?>" class="toolbar" style="margin:0"><?= csrf_field() ?><input type="hidden" name="act" value="add"><input class="input grow" name="name" placeholder="دسته جدید" aria-label="دسته جدید" maxlength="100" required><button class="btn btn--sm">افزودن</button></form>
    </section>
  </div>
</div>
