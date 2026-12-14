<div class="kpis">
  <div class="kpi"><small>مجموع فروش کارت هدیه</small><strong><?= money($sum['sold'], false) ?></strong> <em>تومان</em></div>
  <div class="kpi"><small>اعتبار استفاده‌نشده</small><strong><?= money($sum['open'], false) ?></strong> <em>تومان</em></div>
</div>
<div class="cols">
  <div class="c-8">
    <div class="tbl-wrap"><table class="tbl">
      <thead><tr><th>کد</th><th class="num">مبلغ</th><th>از / برای</th><th>تاریخ</th><th>وضعیت</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($rows as $g): ?>
        <tr>
          <td class="ltr"><?= e($g['code']) ?></td>
          <td class="num"><?= money($g['amount'], false) ?></td>
          <td><?= e(($g['sender_name'] ?: '—') . ' ← ' . ($g['recipient_name'] ?: '—')) ?><?= $g['recipient_mobile'] ? '<br><span class="hint-s ltr">' . e(fa_digits($g['recipient_mobile'])) . '</span>' : '' ?></td>
          <td><?= e(jdate($g['created_at'], 'Y/m/d')) ?></td>
          <td><span class="badge badge--<?= status_tone($g['status']) ?>"><?= e(status_label($g['status'])) ?></span><?= $g['rmobile'] ? '<br><span class="hint-s ltr">' . e(fa_digits($g['rmobile'])) . '</span>' : '' ?></td>
          <td><?php if (in_array($g['status'], ['active', 'awaiting_payment'], true)): ?><form method="post" class="inline" action="<?= url('admin/giftcards') ?>" data-confirm="این کارت باطل شود؟"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$g['id'] ?>"><button class="btn btn--xs btn--ghost" name="act" value="void">ابطال</button></form><?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6" class="center muted" style="padding:32px">هنوز کارتی صادر نشده.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <?= page_links($pg) ?>
  </div>
  <div class="c-4">
    <section class="box">
      <div class="box__head"><h2>صدور در سالن</h2></div>
      <p class="hint-s" style="margin-bottom:12px">برای کارت‌هایی که مشتری حضوری پرداخت کرده. خرید آنلاین از صفحه «کارت هدیه» سایت انجام می‌شود.</p>
      <form method="post" action="<?= url('admin/giftcards') ?>" class="stack-3" data-confirm="کارت هدیه صادر شود؟ مبلغ باید قبلا دریافت شده باشد."><?= csrf_field() ?><input type="hidden" name="act" value="issue">
        <div class="field"><label for="ga">مبلغ (تومان)</label><input class="input ltr" id="ga" name="amount" inputmode="numeric" data-money required></div>
        <div class="field"><label for="gs">از طرف</label><input class="input" id="gs" name="sender_name" maxlength="100"></div>
        <div class="field"><label for="gr">برای</label><input class="input" id="gr" name="recipient_name" maxlength="100"></div>
        <div class="field"><label for="gm">موبایل گیرنده (برای پیامک)</label><input class="input ltr" id="gm" name="recipient_mobile" inputmode="tel" maxlength="15"></div>
        <div class="field"><label for="gt">پیام</label><textarea class="textarea" id="gt" name="message" maxlength="300" style="min-height:60px"></textarea></div>
        <button class="btn btn--sm">صدور کارت</button>
      </form>
    </section>
  </div>
</div>
