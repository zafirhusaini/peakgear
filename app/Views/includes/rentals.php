<?php if (!empty($bookingCards)): ?>
<style>
.booking-results .booking-card-polished{display:grid;grid-template-columns:minmax(0,1fr);gap:18px;align-items:stretch;padding:clamp(16px,2.4vw,24px)}
.booking-card-polished .booking-card-header{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap;border-bottom:1px solid var(--line);padding-bottom:14px}
.booking-card-polished .booking-card-ref{min-width:0;overflow-wrap:anywhere}
.booking-card-polished .booking-card-dates{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.booking-card-polished .booking-card-dates>div{display:flex;align-items:center;gap:12px;min-width:0}
.booking-card-polished .booking-card-dates i{font-size:1.35rem;color:#52665a}
.booking-card-polished .booking-card-total{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;background:#f4f6f2;border-radius:10px;padding:14px 16px}
.booking-card-polished .booking-card-total strong{font-size:1.35rem}
.booking-card-polished .payment-links{margin:0;gap:10px;justify-content:flex-end}
.booking-card-polished .payment-links .btn{min-height:42px}
.booking-card-polished .booking-card-footer{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:start;gap:12px;border-top:1px solid var(--line);padding-top:12px}
.booking-card-polished .booking-progress{grid-column:auto;border:0;margin:0;padding:0;min-width:0}
.booking-card-polished .booking-progress summary{padding:10px 0}
.booking-card-polished .booking-progress[open]{grid-column:1/-1}
.booking-card-polished .booking-card-footer>.btn{justify-self:end}
@media(max-width:540px){.booking-card-polished .booking-card-dates{grid-template-columns:1fr}.booking-card-polished .booking-card-footer{grid-template-columns:1fr}.booking-card-polished .booking-card-footer>.btn{justify-self:stretch}.booking-card-polished .payment-links{justify-content:flex-start}}
</style>
<?php foreach ($entries as $entry): ?>
<article class="panel booking-card booking-card-polished">
<header class="booking-card-header">
    <div class="booking-card-ref"><small>Booking reference</small><strong><?=esc($entry['rental_code'])?></strong></div>
    <?php if (\App\Libraries\PaymentService::payable($entry)): ?>
        <span class="rental-phase phase-awaiting">Awaiting payment</span>
    <?php else: ?>
        <?=view('includes/phase', ['phase'=>$entry['collection_status']])?>
    <?php endif ?>
</header>
<div class="booking-card-dates">
    <div><i class="bi bi-calendar-event" aria-hidden="true"></i><div><small>Pickup date</small><strong><?=esc(date('D, j M Y',strtotime($entry['pickup_date'])))?></strong></div></div>
    <div><i class="bi bi-calendar-check" aria-hidden="true"></i><div><small>Return date</small><strong><?=esc(date('D, j M Y',strtotime($entry['return_due_date'])))?></strong></div></div>
</div>
<div class="booking-card-total">
    <div><small>Rental total</small><strong><?=rm_currency($entry['total_amount'])?></strong></div>
    <?=view('payments/booking',compact('entry'))?>
</div>
<div class="booking-card-footer">
    <details class="booking-progress">
        <summary>Rental timeline</summary>
        <?=view('includes/timeline', ['booking'=>$entry])?>
    </details>
    <a class="btn btn-outline-green" href="<?=esc(base_url('bookings/'.intval($entry['id'])))?>" aria-label="View details for <?=esc($entry['rental_code'],'attr')?>">View details →</a>
</div>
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
