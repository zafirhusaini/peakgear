<?php
$admin = session('role') === 'admin';
$list = $admin ? '/management/rentals' : '/bookings';
$base = $list.'/'.$r['id'];
$inWindow = $r['pickup_date'] <= date('Y-m-d') && date('Y-m-d') <= $r['return_due_date'];
?>
<main class="page-wrap<?= $admin ? '' : ' rental-flow detail-page' ?>">
<a class="page-back" <?= $admin ? '' : 'data-booking-back' ?> href="<?=esc(base_url(ltrim($list,'/')))?>">← <?= $admin ? 'All bookings' : 'Go back' ?></a>
<header class="review-heading"><h1><?=esc($title)?></h1><p>View your rental information and booking status.</p></header>
<?php if (!empty($confirmed)): ?>
<p>Your equipment is reserved. Save your slip for collection. No online payment was taken.</p>
<?php endif ?>
<div class="<?= $admin ? 'basket' : 'review-grid' ?>">
<section class="panel">
<span class="booking-status"><?=esc(ucfirst(str_replace('_',' ',$r['status'])))?></span>
<h2 class="booking-code"><?=esc($r['rental_code'])?></h2>
<p><?=esc($r['customer_name'])?> · <?=esc($r['customer_email'])?> · <?=esc($r['customer_phone']??'')?></p>
<div class="review-dates"><div><small>Pickup date</small><strong><?=esc(date('D, j M Y',strtotime($r['pickup_date'])))?></strong></div><div><small>Return date</small><strong><?=esc(date('D, j M Y',strtotime($r['return_due_date'])))?></strong></div><div><small>Rental duration</small><strong><?=(int)$r['rental_days']?> <?=(int)$r['rental_days']===1?'day':'days'?></strong></div></div><h2>Rental equipment</h2>
<?php foreach ($rows as $row): ?>
<div class="py-3 border-top">
<h3 class="h6"><?=esc($row['equipment_name'])?></h3>
<div class="d-flex flex-wrap justify-content-between gap-2">
<span><?=$row['quantity']?> × <?=rm_currency($row['daily_rate'])?> / day</span>
<strong><?=rm_currency($row['subtotal'])?></strong>
</div>
<?php if ($r['status']==='returned'): ?>
<p><?=$row['returned_qty']?> returned · <?=$row['damaged_qty']?> damaged<br><?=esc($row['inspection_notes']??'')?></p>
<?php endif ?>
</div>
<?php endforeach ?>
<div class="review-total"><span>Total rental cost</span><strong><?=rm_currency($r['total_amount'])?></strong></div>
<div class="d-flex flex-wrap align-items-center gap-2">
<a class="btn btn-green" href="<?=$base?>/pdf">Download rental slip (PDF)</a>
<?php if (!$admin): ?>
<a class="btn btn-outline-green d-inline-flex align-items-center justify-content-center gap-2" href="<?=esc(base_url('/'))?>"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M9 21v-8h6v8"/></svg>Back to Home</a>
<?php endif ?>
</div>
</section>
<aside class="panel review-summary mt-3 mt-md-0">
<?php if (!$admin): ?><a href="<?=$base?>/receipt">Booking receipt →</a><?php endif ?>
<h2 class="h4">Rental timeline</h2>
<?php foreach (['created_at'=>'Booked','actual_pickup_date'=>'Collected','actual_return_date'=>'Returned','cancelled_at'=>'Cancelled'] as $field=>$event): ?>
<?php if ($r[$field]): ?><p><strong><?=$event?></strong> · <?=esc($r[$field])?></p><?php endif; endforeach ?>
<?php if ($admin): ?>
<?php if ($r['collected_by_name']): ?><p>Collected by <?=esc($r['collected_by_name'])?></p><?php endif ?>
<?php if ($r['returned_by_name']): ?><p>Inspected by <?=esc($r['returned_by_name'])?></p><?php endif ?>
<?php if (!empty($r['staffNotes'])): ?><p>Staff notes<br><?=nl2br(esc($r['staffNotes']))?></p><?php endif ?>
<?php endif ?>
<?php if ($r['status']==='confirmed'): ?>
<?php if ($r['return_due_date'] < date('Y-m-d')): ?>
<p>The pickup period has ended. Contact the rental team or cancel this reservation.</p>
<?php else: ?>
<p><?=$admin ? 'Verify the booking and physical stock before collection.' : 'Confirm arrangements with staff and bring your slip during the rental period.'?></p>
<?php endif ?>
<?php if (!$admin || $inWindow): ?>
<form method="post" action="<?=$base?>/<?=$admin?'collect':'cancel'?>" data-confirm="<?=$admin?'Confirm equipment collection?':'Cancel this booking?'?>">
<?=csrf_field()?><button class="btn <?= $admin ? 'btn-outline-green' : 'btn-outline-danger' ?>"><?=$admin?'Record collection':'Cancel booking'?></button></form>
<?php else: ?><p>Outside the collection period.</p><?php endif ?>
<?php if ($admin): ?>
<details class="mt-3" <?=isset(session('errors')['reason'])?'open':''?>><summary>Cancel booking</summary>
<form method="post" action="<?=$base?>/cancel" data-confirm="Cancel this booking and release the reservation?">
<?=csrf_field()?>
<label class="w-100">Reason for cancellation
<textarea name="reason" class="form-control" required maxlength="1000"><?=esc(session('safe')['reason']??'')?></textarea></label>
<button class="btn btn-outline-danger mt-2">Confirm cancellation</button>
</form></details>
<?php endif ?>
<?php elseif ($r['status']==='picked_up'): ?>
<p>Return all items together for inspection by <?=esc($r['return_due_date'])?>. <?=$r['is_overdue']==='Yes'?'Overdue. Please return promptly.':''?></p>
<?php endif ?>
</aside></div>
<?php if ($admin && $r['status']==='picked_up'): ?>
<form class="panel mt-4" method="post" action="<?=$base?>/return" data-confirm="Complete the return for all items?">
<?=csrf_field()?><h2 class="h4">Return inspection</h2>
<?php foreach ($rows as $row): ?>
<fieldset class="filters">
<legend class="h6"><?=esc($row['equipment_name'])?> · Returning all <?=$row['quantity']?> units</legend>
<label>Damaged units<input name="items[<?=$row['equipment_id']?>][damaged_qty]" type="number" class="form-control" min="0" max="<?=$row['quantity']?>" value="<?=esc(session('inspection')[$row['equipment_id']]['damaged_qty']??'0')?>" required></label>
<label>Inspection notes<input class="form-control" maxlength="1000" value="<?=esc(session('inspection')[$row['equipment_id']]['notes']??'')?>" name="items[<?=$row['equipment_id']?>][notes]"></label>
</fieldset>
<?php endforeach ?>
<button class="btn btn-green">Complete return</button></form>
<?php endif ?>
</main>
