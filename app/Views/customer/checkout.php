<main class="page-wrap">
<section class="panel mx-auto" style="max-width:48rem">
<span class="eyebrow">02 / Check your dates</span><h1>Review your booking</h1>
<p>Pickup <?=esc($start)?> · Return <?=esc($end)?> · <?=$days?> billing day(s)</p>
<?php foreach($rows as $row): ?><div class="d-flex justify-content-between border-top py-3 gap-3"><div><strong><?=esc($row['item']['name'])?></strong><br><?=$row['quantity']?> × <?= rm_currency($row['item']['daily_rate']) ?> / day</div><strong><?= rm_currency($row['subtotal']) ?></strong></div><?php endforeach ?>
<p class="h4 border-top pt-3">Total <?= rm_currency($total) ?></p>
<p>The return day reserves stock. Billing uses the difference between dates, with a one-day minimum. <a href="/rental-policy">Rental policy</a></p>
<form method="post" action="/checkout/confirm" data-confirm="Confirm your rental for these dates?">
<?=csrf_field()?><input type="hidden" name="token" value="<?=esc($token)?>">
<button class="btn btn-green">Confirm rental booking</button> <a class="btn btn-outline-green" href="/cart">Back to cart</a>
</form></section></main>
