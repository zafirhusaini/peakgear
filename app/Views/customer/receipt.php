<main class="page-wrap rental-flow receipt-page">
<a class="page-back" data-booking-back href="<?=esc(base_url('bookings'))?>">← Go back</a>
<?php if ($r['collection_status']==='awaiting' && $r['payment_status']==='paid'): ?><nav class="review-progress" aria-label="Booking progress"><span>1. Cart</span><span>2. Review booking</span><span aria-current="step">3. Payment</span></nav><?php endif ?>
<header class="review-heading"><h1><?=$r['collection_status']==='awaiting' && $r['payment_status']==='paid'?'Booking confirmed':'Booking receipt'?></h1><p><?= $r['collection_status']==='awaiting' && $r['payment_status']==='paid' ? 'Your equipment is reserved. Save your reference for collection.' : 'Keep this reference for your records.' ?></p></header>
<div class="review-grid">
<section class="panel review-details">
<h2>Rental dates</h2><div class="review-dates">
<div><small>Pickup date</small><strong><?=esc(date('D, j M Y',strtotime($r['pickup_date'])))?></strong></div>
<div><small>Return date</small><strong><?=esc(date('D, j M Y',strtotime($r['return_due_date'])))?></strong></div>
<div><small>Rental duration</small><strong><?=(int)$r['rental_days']?> <?=(int)$r['rental_days']===1?'day':'days'?></strong></div></div>
<h2>Rental equipment</h2>
<?php foreach ($rows as $line): ?>
<div class="booking-line"><div><strong><?=esc($line['equipment_name'])?></strong><small><?=(int)$line['quantity']?> × <?=rm_currency($line['daily_rate'])?> / day × <?=(int)$r['rental_days']?> <?=(int)$r['rental_days']===1?'day':'days'?></small></div><strong><?=rm_currency($line['subtotal'])?></strong></div>
<?php endforeach ?>
</section>
<aside class="panel review-summary">
<h2>Booking summary</h2><div class="booking-reference"><small>Booking reference</small><strong><?=esc($r['rental_code'])?></strong><?=view('includes/phase', ['phase'=>$r['collection_status']])?></div>
<h2>Customer details</h2><p class="booking-contact"><?=esc($r['customer_name'])?><br><?=esc($r['customer_email'])?><?php if (!empty($r['customer_phone'])): ?><br><?=esc($r['customer_phone'])?><?php endif ?></p>
<div class="review-total"><span>Total rental cost</span><strong><?=rm_currency($r['total_amount'])?></strong></div>
<?=view('payments/booking',['entry'=>$r])?>
<div class="booking-actions">
    <a class="btn btn-green" href="<?=esc(base_url('bookings/'.$r['id']))?>">Track booking</a>
    <a class="btn btn-outline-green" href="<?=esc(base_url('bookings/'.$r['id'].'/pdf'))?>">Download rental slip (PDF)</a>
    <a class="btn btn-outline-green d-inline-flex align-items-center justify-content-center gap-2" href="<?=esc(base_url())?>">
        <i class="bi bi-house" aria-hidden="true"></i> Back to Home
    </a>
</div>
</aside></div></main>
