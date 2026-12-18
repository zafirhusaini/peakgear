<?php if (!empty($bookingCards)): ?>
<?php foreach ($entries as $entry): ?>
<article class="panel booking-card">
<div class="booking-card-ref"><small>Booking reference</small><strong><?=esc($entry['rental_code'])?></strong><span class="booking-status booking-status-<?=esc($entry['status'],'attr')?>"><?=esc($entry['status']==='picked_up'?'Collected':ucfirst(str_replace('_',' ',$entry['status'])))?></span><?php if ($entry['status']==='picked_up' && $entry['return_due_date']<date('Y-m-d')): ?><strong class="text-danger">Overdue</strong><?php endif ?></div>
<div><small>Pickup date</small><strong><?=esc(date('D, j M Y',strtotime($entry['pickup_date'])))?></strong></div>
<div><small>Return date</small><strong><?=esc(date('D, j M Y',strtotime($entry['return_due_date'])))?></strong></div>
<div class="booking-card-total"><small>Total rental cost</small><strong><?=rm_currency($entry['total_amount'])?></strong></div>
<a class="btn btn-outline-green" href="<?=esc(base_url('bookings/'.intval($entry['id'])))?>" aria-label="View details for <?=esc($entry['rental_code'],'attr')?>">View details →</a>
</article>
<?php endforeach; if (!$entries): ?><section class="panel booking-empty"><h2>No bookings found</h2><p>Try changing your filters or browse equipment to make a new booking.</p><a class="btn btn-outline-green" href="<?=esc(base_url('bookings'))?>">Clear filters</a> <a class="btn btn-green" href="<?=esc(base_url('equipment'))?>">Browse equipment</a></section><?php endif ?>
<?php else: ?>
<?php foreach ($entries as $entry): ?>
<a class="rental" href="/bookings/<?=intval($entry['id'])?>">
<strong><?=esc($entry['rental_code'])?></strong>
<span><?=esc(ucfirst(str_replace('_',' ',$entry['status'])))?>
<?php if ($entry['status']==='picked_up' && $entry['return_due_date']<date('Y-m-d')): ?><b class="text-danger">Overdue</b><?php endif ?></span>
<span>Pickup <?=esc($entry['pickup_date'])?> · Due <?=esc($entry['return_due_date'])?></span>
<strong>RM <?=esc($entry['total_amount'])?> →</strong></a>
<?php endforeach; if (!$entries): ?><p class="muted">No matching rentals.</p><?php endif ?>

<?php endif ?>
