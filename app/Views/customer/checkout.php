<main class="page-wrap rental-flow review-page">
<a class="page-back" href="<?=esc(base_url('cart'))?>">← Back to cart</a>
<nav class="review-progress" aria-label="Booking progress"><a href="<?=esc(base_url('cart'))?>">1. Cart</a><span aria-current="step">2. Review booking</span><span>3. Payment</span></nav>
<header class="review-heading"><h1>Review your booking</h1><p>Check your equipment, rental dates and total before payment.</p></header>
<div class="review-grid">
<section class="panel review-details" aria-labelledby="review-dates">
<h2 id="review-dates">Rental dates</h2>
<div class="review-dates">
<div><small>Pickup date</small><strong><?=esc(date('D, j M Y', strtotime($start)))?></strong></div>
<div><small>Return date</small><strong><?=esc(date('D, j M Y', strtotime($end)))?></strong></div>
<div><small>Rental duration</small><strong><?= (int)$days ?> <?= $days == 1 ? 'day' : 'days' ?></strong></div>
</div>
<div class="review-section-heading"><h2>Rental equipment</h2><a href="<?=esc(base_url('cart'))?>">Edit cart</a></div>
<?php foreach($rows as $row): ?>
<article class="review-item">
<img width="56" height="56" src="<?=esc(base_url(equipment_image($row['item'])))?>" alt="">
<div class="review-item-info"><strong><?=esc($row['item']['name'])?></strong><small><?= (int)$row['quantity'] ?> × <?=rm_currency($row['item']['daily_rate'])?> / day × <?= (int)$days ?> <?= $days == 1 ? 'day' : 'days' ?></small></div>
<strong class="review-price"><?=rm_currency($row['subtotal'])?></strong>
</article>
<?php endforeach ?>
</section>
<aside class="panel review-summary" aria-labelledby="review-summary-title">
<h2 id="review-summary-title">Booking summary</h2>
<dl><div><dt>Total quantity</dt><dd><?php $units=array_sum(array_column($rows,'quantity')); ?><?=$units?> <?=$units===1?'item':'items'?></dd></div><div><dt>Rental duration</dt><dd><?= (int)$days ?> <?= $days == 1 ? 'day' : 'days' ?></dd></div></dl>
<div class="review-total"><span>Total rental cost</span><strong><?=rm_currency($total)?></strong></div>
<p class="review-note">Rental charges are based on the days between pickup and return, with a minimum of one day. Equipment is reserved through the return date. <a href="<?=esc(base_url('rental-policy?source=review'))?>">Rental policy</a></p>
<?php if ($gateway->methods()): ?>
<?php if ($gateway->mode==='test'): ?><p class="alert alert-warning">Test payments only. No real funds will be transferred.</p><?php endif ?>
<form id="review-confirm" method="post" action="<?=esc(base_url('checkout/confirm'))?>" data-confirm="Hold this equipment for one hour and proceed to payment of <?=esc(rm_currency($total),'attr')?>?">
<?=csrf_field()?><input type="hidden" name="token" value="<?=esc($token)?>">
<button type="submit" class="btn btn-green">Continue to payment</button>
<a class="btn btn-outline-green" href="<?=esc(base_url('cart'))?>">Back to cart</a>
<p class="review-submit-status" role="status"></p>
</form>
<?php else: ?><p class="alert alert-warning" role="status">Online payments are unavailable. Your cart has been saved.</p>
<a class="btn btn-outline-green" href="/cart">Back to cart</a><?php endif ?>
</aside>
</div></main>
