<div class="cols">
  <div class="c-8">
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><th>کد</th><th>تخفیف</th><th>برای</th><th class="num">استفاده</th><th>اعتبار</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $c): $expired = $c['ends_at'] && $c['ends_at'] < now(); ?>
        <tr<?= (int)$c['active'] && !$expired ? '' : ' style="opacity:.55"' ?>>
          <td><strong class="ltr"><?= e($c['code']) ?></strong><?= $c['title'] ? '<br><span class="hint-s">' . e($c['title']) . '</span>' : '' ?></td>
          <td><?= $c['type'] === 'percent' ? fa_digits((int)$c['value']) . '٪' . ($c['max_discount'] ? ' <span class="hint-s">تا ' . money($c['max_discount'], false) . '</span>' : '') : money($c['value']) ?><?= (int)$c['min_amount'] ? '<br><span class="hint-s">حداقل خرید ' . money($c['min_amount'], false) . '</span>' : '' ?></td>
          <td><?= ['all' => 'همه', 'booking' => 'نوبت', 'shop' => 'فروشگاه'][$c['scope']] ?? '' ?></td>
          <td class="num"><?= fa_digits((int)$c['used_count']) ?><?= $c['usage_limit'] ? ' / ' . fa_digits((int)$c['usage_limit']) : '' ?></td>
          <td class="hint-s"><?= $c['starts_at'] ? e(jdate($c['starts_at'], 'Y/m/d')) : '' ?><?= $c['ends_at'] ? ' تا ' . e(jdate($c['ends_at'], 'Y/m/d')) : ($c['starts_at'] ? '' : 'بدون محدودیت') ?><?= $expired ? ' <span class="badge badge--muted">منقضی</span>' : '' ?></td>
          <td><form method="post" class="inline" action="<?= url('admin/coupons') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn btn--xs btn--ghost" name="act" value="toggle"><?= (int)$c['active'] ? 'توقف' : 'فعال' ?></button> <button class="btn btn--xs btn--ghost" name="act" value="delete">حذف</button></form></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6" class="center muted" style="padding:32px">کدی ساخته نشده.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?= page_links($pg) ?>
    <p class="hint-s mt-3"><?= fa_digits($personal) ?> کد شخصی فعال (تولد، نسخه آرایشگر و…) هم به‌صورت خودکار ساخته شده که اینجا نمایش داده نمی‌شوند.</p>
  </div>
  <div class="c-4">
    <section class="box">
      <div class="box__head"><h2>کد تخفیف جدید</h2></div>
      <form method="post" action="<?= url('admin/coupons') ?>" class="stack-3"><?= csrf_field() ?>
        <div class="field"><label for="cc">کد (حروف لاتین و عدد)</label><input class="input ltr" id="cc" name="code" maxlength="40" pattern="[A-Za-z0-9_\-]{3,40}" placeholder="YALDA30" required></div>
        <div class="field"><label for="ct">عنوان (اختیاری)</label><input class="input" id="ct" name="title" maxlength="150"></div>
        <div class="seg"><input type="radio" name="type" id="ty-p" value="percent" checked><label for="ty-p">درصدی</label><input type="radio" name="type" id="ty-f" value="fixed"><label for="ty-f">مبلغ ثابت</label></div>
        <div class="field"><label for="cv">مقدار (درصد یا تومان)</label><input class="input ltr" id="cv" name="value" inputmode="numeric" data-money required></div>
        <div class="field"><label for="cm">سقف تخفیف (برای درصدی)</label><input class="input ltr" id="cm" name="max_discount" inputmode="numeric" data-money></div>
        <div class="field"><label for="cn">حداقل مبلغ خرید</label><input class="input ltr" id="cn" name="min_amount" inputmode="numeric" data-money></div>
        <div class="field"><label for="cs">قابل استفاده برای</label><select class="select" id="cs" name="scope"><option value="all">نوبت و فروشگاه</option><option value="booking">فقط نوبت</option><option value="shop">فقط فروشگاه</option></select></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
          <div class="field"><label for="ul">کل دفعات</label><input class="input ltr" id="ul" name="usage_limit" inputmode="numeric" placeholder="نامحدود"></div>
          <div class="field"><label for="pu">هر نفر</label><input class="input ltr" id="pu" name="per_user_limit" inputmode="numeric" value="1"></div>
          <div class="field"><label for="cst">از تاریخ</label><input class="input ltr" id="cst" name="starts" placeholder="۱۴۰۵/۰۹/۱۵"></div>
          <div class="field"><label for="cen">تا تاریخ</label><input class="input ltr" id="cen" name="ends" placeholder="۱۴۰۵/۰۹/۳۰"></div>
        </div>
        <button class="btn btn--sm">ساخت کد</button>
      </form>
    </section>
  </div>
</div>
