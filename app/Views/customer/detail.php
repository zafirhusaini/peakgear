<?php
$admin = session('role') === 'admin';
$list = $admin ? '/management/rentals' : '/bookings';
$base = $list.'/'.$r['id'];
$context = $context ?? '';
$back = $context ? '/management/collections'.$context : $list;
$phase = $r['collection_status'];
$inWindow = \App\Libraries\PaymentService::cleared($r) && $r['pickup_date'] <= date('Y-m-d') && date('Y-m-d') <= $r['return_due_date'];
?>
<main class="page-wrap<?= $admin ? '' : ' rental-flow detail-page' ?>">
<a class="page-back" <?= $admin ? '' : 'data-booking-back' ?> href="<?=esc(base_url(ltrim($back,'/')))?>">← <?= $context ? 'Equipment Collection' : ($admin ? 'All bookings' : 'Go back') ?></a>
<header class="review-heading"><h1><?=esc($title)?></h1><p>View your rental information and booking status.</p></header>
<?php if (!empty($confirmed)): ?>
<p>Your equipment is reserved. Save your slip for collection.</p>
<?php endif ?>
<div class="<?= $admin ? 'basket' : 'review-grid' ?>">
<section class="panel">
<?=view('includes/phase', compact('phase'))?>
<h2 class="booking-code"><?=esc($r['rental_code'])?></h2>
<p><?=esc($r['customer_name'])?> · <?=esc($r['customer_email'])?> · <?=esc($r['customer_phone']??'')?></p>
<div class="review-dates"><div><small>Pickup date</small><strong><?=esc(date('D, j M Y',strtotime($r['pickup_date'])))?></strong></div><div><small>Return date</small><strong><?=esc(date('D, j M Y',strtotime($r['return_due_date'])))?></strong></div><div><small>Rental duration</small><strong><?=(int)$r['rental_days']?> <?=(int)$r['rental_days']===1?'day':'days'?></strong></div></div><h2 id="inspection"><?=$admin && $phase==='returned'?'Return inspection':'Rental equipment'?></h2>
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
<h2>Payment</h2>
<?=view('payments/booking',['entry'=>$r])?>
<?php if ($phase==='awaiting' && !$inWindow && $r['payment_status']!=='paid'): ?><p>Payment is required before collection.</p><?php endif ?>
<h2 class="h4">Rental timeline</h2>
<?=view('includes/timeline', ['booking'=>$r])?>
<?php if ($admin && !empty($r['staffNotes'])): ?><p>Staff notes<br><?=nl2br(esc($r['staffNotes']))?></p><?php endif ?>
<?php if ($admin && (($phase==='awaiting' && $inWindow) || $r['status']==='picked_up')): ?>
    <a class="btn btn-green w-100 mb-3" href="#verification"><?=$phase==='awaiting'?'Verify collection':'Inspect return'?> <i class="bi bi-arrow-down" aria-hidden="true"></i></a>
<?php endif ?>
<?php if ($r['status']==='confirmed'): ?>
    <?php if ($phase==='missed'): ?>
    <p>The collection period has ended. <?=$admin?'Cancel the missed booking with a reason.':'Contact the rental team or cancel this reservation.'?></p>
    <?php elseif (!$admin && $r['payment_status']==='paid'): ?>
    <p>Confirm arrangements with staff and bring your slip during the rental period.</p>
    <?php elseif (!$inWindow && $r['payment_status']==='paid'): ?>
    <p>Collection opens on <?=date('j M Y', strtotime($r['pickup_date']))?>.</p>
    <?php endif ?>
    <?php if (!$admin): ?>
    <form method="post" action="<?=$base?>/cancel" data-confirm="Cancel this booking?<?=$r['payment_status']==='paid'?' The rental team will review your refund.':''?>">
        <?=csrf_field()?><button class="btn btn-outline-danger">Cancel booking</button>
    </form>
    <?php else: ?>
    <details class="mt-3" id="cancellation" <?=$phase==='missed' || isset(session('errors')['reason'])?'open':''?>>
        <summary>Cancel booking</summary>
        <form method="post" action="<?=esc($base.'/cancel'.$context)?>" data-confirm="Cancel <?=esc($r['rental_code'])?> and release the reservation?">
            <?=csrf_field()?>
            <label>Reason for cancellation
                <textarea name="reason" class="form-control" required maxlength="1000"><?=esc(session('safe')['reason']??'')?></textarea>
            </label>
            <button class="btn btn-outline-danger mt-2">Confirm cancellation</button>
        </form>
    </details>
    <?php endif ?>
<?php elseif ($phase==='overdue'): ?>
    <p class="text-danger"><?=$admin?'Return overdue. Inspect the full kit when received.':'Your return is overdue. Please return all equipment promptly.'?></p>
<?php elseif ($phase==='collected'): ?>
    <p>Return all items together for inspection by <?=date('j M Y', strtotime($r['return_due_date']))?>.</p>
<?php endif ?>
</aside></div>
<?php if ($admin && (($phase==='awaiting' && $inWindow) || $r['status']==='picked_up')): ?>
    <?=view('management/verification', compact('r','rows','base','context'))?>
<?php endif ?>
</main>
