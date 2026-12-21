<main class="page-wrap rental-flow review-page payment-page">
<a class="page-back" href="/bookings/<?=intval($r['id'])?>">← Booking details</a>
<nav class="review-progress" aria-label="Booking progress"><span>1. Cart</span><span>2. Review booking</span><span aria-current="step">3. Payment</span></nav>
<header class="review-heading"><h1>Checkout</h1><p>Booking <?=esc($r['rental_code'])?></p></header>
<div class="review-grid">
<section class="panel review-details">
<h2>Rental summary</h2>
<div class="review-dates">
<?php foreach (['pickup_date'=>'Pickup','return_due_date'=>'Return'] as $key=>$label): ?>
<div><small><?=$label?></small><strong><?=date('D, j M Y',strtotime($r[$key]))?></strong></div>
<?php endforeach ?>
<div><small>Duration</small><strong><?=(int)$r['rental_days']?> day<?=$r['rental_days']==1?'':'s'?></strong></div>
</div>
<?php foreach ($rows as $line): ?>
<div class="booking-line"><div><strong><?=esc($line['equipment_name'])?></strong>
<small><?=intval($line['quantity'])?> × <?=rm_currency($line['daily_rate'])?> / day</small></div>
<strong><?=rm_currency($line['subtotal'])?></strong></div>
<?php endforeach ?>
</section>
<aside class="panel review-summary">
<?php $simulated = \App\Libraries\StripeCheckout::simulated(); ?>
<?php if ($mode==='test'): ?><p class="alert alert-warning">Test checkout · No real funds will be transferred.</p><?php endif ?>
<?php if ($methods): ?>
<form data-payment <?= $simulated ? 'data-confirm="Confirm this simulated payment? No real funds will be transferred."' : '' ?> method="post" action="/bookings/<?=intval($r['id'])?>/pay">
<?=csrf_field()?>
<?php if ($simulated): ?><input type="hidden" name="method" value="card"><?php else: ?>
<fieldset><legend class="h5">Payment method</legend>
<?php foreach ($methods as $key=>$name): ?>
<label class="pay-method"><input type="radio" name="method" required value="<?=$key?>" <?=$key===array_key_first($methods)?'checked':''?>>
<i aria-hidden="true" class="bi bi-<?=['card'=>'credit-card','fpx'=>'bank','grabpay'=>'wallet2'][$key]?>"></i><?=esc($name)?></label>
<?php endforeach ?>
</fieldset><?php endif ?>
<div class="review-total"><span>Total payable</span><strong><?=rm_currency($r['total_amount'])?></strong></div>
<?php if ($r['payment_due_at']): ?><p>Pay by <?=date('j M, g:i A',strtotime($r['payment_due_at']))?> MYT to keep your reservation.</p><?php endif ?>
<button class="btn btn-green w-100"><i class="bi bi-lock" aria-hidden="true"></i> Pay now</button>
<small class="d-block mt-2 text-center"><?=$simulated?'Simulated payment · No real charge':'Secure checkout with Stripe'?></small>
</form>
<?php else: ?><p role="alert">Payments are temporarily unavailable. Please contact the rental team.</p><?php endif ?>
</aside></div></main>
