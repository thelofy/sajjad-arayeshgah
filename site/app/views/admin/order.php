<?php $ff = ['post' => 'پست', 'courier' => 'پیک', 'pickup' => 'تحویل در سالن']; $paidTotal = (int)$o['total'] + (int)$o['wallet_used'] + (int)$o['credit_used'] + (int)$o['giftcard_used']; ?>
<div class="cols">
  <div class="c-8">
    <section class="box">
      <div class="box__head"><h2>اقلام</h2><span class="badge badge--<?= status_tone($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></div>
      <div class="tbl-wrap"><table class="tbl">
        <tbody>
        <?php foreach ($items as $it): ?><tr><td><span style="display:inline-flex;gap:10px;align-items:center"><img class="thumb" src="<?= e(upload_url($it['image'], asset('img/icon.svg'))) ?>" alt="" width="44" height="44"><?= e($it['name']) ?></span></td><td class="num">× <?= fa_digits((int)$it['qty']) ?></td><td class="num"><?= money((int)$it['price'] * (int)$it['qty'], false) ?></td></tr><?php endforeach; ?>
        </tbody>
      </table></div>
      <dl class="dl mt-4">
        <dt>جمع کالاها</dt><dd><?= money($o['subtotal']) ?></dd>
        <?php if ((int)$o['discount']): ?><dt>تخفیف</dt><dd>− <?= money($o['discount']) ?></dd><?php endif; ?>
        <dt>ارسال (<?= e($ff[$o['fulfillment']] ?? '') ?>)</dt><dd><?= (int)$o['shipping'] ? money($o['shipping']) : 'رایگان' ?></dd>
        <?php if ((int)$o['credit_used']): ?><dt>اعتبار خرید</dt><dd>− <?= money($o['credit_used']) ?></dd><?php endif; ?>
        <?php if ((int)$o['wallet_used']): ?><dt>کیف پول</dt><dd>− <?= money($o['wallet_used']) ?></dd><?php endif; ?>
        <?php if ((int)$o['giftcard_used']): ?><dt>کارت هدیه</dt><dd>− <?= money($o['giftcard_used']) ?></dd><?php endif; ?>
        <dt><strong>پرداخت آنلاین</strong></dt><dd><strong><?= money($o['total']) ?></strong></dd>
      </dl>
    </section>
    <?php if ($o['paid_at'] && !in_array($o['status'], ['cancelled', 'refunded'], true)): ?>
    <section class="box">
      <div class="box__head"><h2>وضعیت ارسال</h2></div>
      <form method="post" action="<?= url('admin/orders/' . $o['id']) ?>" class="stack-3"><?= csrf_field() ?><input type="hidden" name="act" value="status">
        <div class="seg"><?php foreach ($flow as $f): if ($o['fulfillment'] === 'pickup' && $f === 'shipped') continue; if ($o['fulfillment'] !== 'pickup' && $f === 'ready_pickup') continue; ?><input type="radio" name="status" id="os-<?= $f ?>" value="<?= $f ?>"<?= checked($o['status'] === $f) ?>><label for="os-<?= $f ?>"><?= e(status_label($f)) ?></label><?php endforeach; ?></div>
        <?php if ($o['fulfillment'] !== 'pickup'): ?><div class="field"><label for="tr">کد رهگیری پست / پیک</label><input class="input ltr" id="tr" name="tracking" value="<?= e((string)$o['tracking_code']) ?>" maxlength="60"></div><?php endif; ?>
        <label class="switch"><input type="checkbox" name="notify" value="1" checked> اطلاع‌رسانی پیامکی به مشتری</label>
        <button class="btn btn--sm">ثبت وضعیت</button>
      </form>
    </section>
    <?php endif; ?>
    <?php if ($payments): ?>
    <section class="box">
      <div class="box__head"><h2>تراکنش‌ها</h2></div>
      <div class="tbl-wrap"><table class="tbl"><tbody><?php foreach ($payments as $pm): ?><tr><td><?= e(jdate($pm['created_at'], 'Y/m/d H:i')) ?></td><td class="num"><?= money($pm['amount'], false) ?></td><td class="ltr"><?= e((string)$pm['ref_code']) ?></td><td><span class="badge badge--<?= status_tone($pm['status']) ?>"><?= e(status_label($pm['status'])) ?></span></td></tr><?php endforeach; ?></tbody></table></div>
    </section>
    <?php endif; ?>
  </div>
  <div class="c-4">
    <section class="box stack-2">
      <p><a class="link" href="<?= url('admin/customers/' . $u['id']) ?>"><?= e($u['name'] ?: 'مشتری') ?></a></p>
      <p class="ltr hint-s" style="text-align:right"><?= e(fa_digits($u['mobile'])) ?></p>
      <p class="hint-s">ثبت: <?= e(jdate($o['created_at'], 'j F Y H:i')) ?><?= $o['paid_at'] ? '<br>پرداخت: ' . e(jdate($o['paid_at'], 'j F Y H:i')) : '' ?></p>
      <?php if ($o['fulfillment'] !== 'pickup'): ?>
        <hr style="border:0;border-top:1px solid var(--line);margin:12px 0">
        <p><strong><?= e((string)$o['recipient_name']) ?></strong> <span class="ltr hint-s"><?= e(fa_digits((string)$o['recipient_mobile'])) ?></span></p>
        <p><?= e(join_parts([$o['province'], $o['city']])) ?><br><?= e((string)$o['address']) ?><br><span class="hint-s">کد پستی: <?= e(fa_digits((string)$o['postal_code'])) ?></span></p>
      <?php elseif ($o['booking_id']): ?>
        <p>تحویل همراه <a class="link" href="<?= url('admin/bookings/' . $o['booking_id']) ?>">نوبت</a></p>
      <?php endif; ?>
      <?php if ($staffName): ?><p class="hint-s">پیشنهاد آرایشگر: <?= e($staffName) ?></p><?php endif; ?>
      <?php if ($o['note']): ?><p class="hint-s">یادداشت مشتری: <?= e($o['note']) ?></p><?php endif; ?>
    </section>
    <section class="box">
      <form method="post" action="<?= url('admin/orders/' . $o['id']) ?>" class="stack-2"><?= csrf_field() ?><input type="hidden" name="act" value="note"><label class="label" for="an">یادداشت داخلی</label><textarea class="textarea" id="an" name="admin_note" maxlength="500" style="min-height:60px"><?= e((string)$o['admin_note']) ?></textarea><button class="btn btn--xs btn--ghost">ذخیره</button></form>
    </section>
    <?php if (!in_array($o['status'], ['cancelled', 'refunded', 'delivered'], true)): ?>
    <section class="box">
      <form method="post" action="<?= url('admin/orders/' . $o['id']) ?>" class="stack-2" data-confirm="سفارش لغو شود؟ موجودی انبار برمی‌گردد."><?= csrf_field() ?><input type="hidden" name="act" value="cancel">
        <input class="input" name="reason" placeholder="دلیل لغو" maxlength="300" aria-label="دلیل لغو">
        <?php if ($o['paid_at']): ?><input type="hidden" name="refund" value="0"><label class="switch"><input type="checkbox" name="refund" value="1" checked> برگشت <?= money($paidTotal) ?> به کیف پول مشتری</label><?php endif; ?>
        <button class="btn btn--sm btn--danger">لغو سفارش</button>
      </form>
      <?php if ($o['status'] === 'awaiting_payment' && (auth()['role'] ?? '') === 'admin'): ?>
      <form method="post" action="<?= url('admin/orders/' . $o['id']) ?>" class="mt-3" data-confirm="مطمئنید مبلغ را (مثلا کارت به کارت) دریافت کرده‌اید؟"><?= csrf_field() ?><input type="hidden" name="act" value="markpaid"><button class="btn btn--xs btn--ghost">ثبت دستی پرداخت</button></form>
      <?php endif; ?>
    </section>
    <?php endif; ?>
  </div>
</div>
