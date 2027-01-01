<?php $admin=session('role')==='admin'; ?>
<main class="page-wrap<?= $admin ? ' operations-page' : ' rental-flow bookings-page' ?>">
<?php if ($admin): ?>
<header class="admin-heading rental-heading"><div><span class="rental-eyebrow">BOOKING ARCHIVE</span><h1><?=esc($title)?></h1><p>Search all bookings, review rental history and access booking details.</p></div><a class="btn btn-outline-green" href="<?=esc(base_url('management/collections'))?>"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Pickup &amp; Return</a></header>
<?php else: ?>
<?=view('includes/landscape', ['label'=>'Hiker account', 'heading'=>$title, 'photo'=>'group.webp'])?>
<?php endif ?>
<?php if ($customer): ?>
<a href="/management/customers">← Customers</a><h2><?=esc($customer['name'])?></h2>
<p>All time · <?=$customer['bookings']?> bookings · <?=$customer['active']?> collected and out · <?=$customer['completed']?> returned</p>
<?php endif ?>
<form class="filters<?= $admin ? ' admin-unified-filters' : ' panel booking-filters' ?>" <?= $admin ? 'id="operations-rental-filters" data-manual-filters method="get" action="'.esc(base_url('management/rentals'),'attr').'"' : 'id="booking-filters"' ?>>
<label>Search<input class="form-control" name="q" maxlength="150" placeholder="<?= $admin ? 'Booking reference or customer' : 'Booking reference' ?>" value="<?=esc(queryValue('q'))?>"></label>
<label>Status<select class="form-select" name="status"><option value="">All statuses</option>
<?php foreach (\App\Libraries\Reports::COLLECTION_STATUSES as $s=>$label): ?>
<option value="<?=$s?>" <?=queryValue('status')===$s?'selected':''?>><?=esc($label)?></option>
<?php endforeach ?>
<?php foreach (['confirmed'=>'Confirmed (including missed)', 'picked_up'=>'Collected (including overdue)'] as $s=>$label): ?>
<?php if (queryValue('status')===$s): ?><option value="<?=$s?>" selected><?=esc($label)?></option><?php endif ?>
<?php endforeach ?></select></label>
<?php if ($admin): ?><details class="rental-more" <?= (queryValue('from') || queryValue('until') || queryValue('missed') || queryValue('overdue') || queryValue('due_today')) ? 'open' : '' ?>><summary>Advanced search</summary><div class="rental-more-grid"><div class="rental-date-group"><span class="rental-filter-caption">Pickup date range</span><div class="rental-date-fields admin-date-pair"><?php foreach (['from','until'] as $d): ?><label>Pickup <?=$d==='from'?'from':'until'?><input type="date" class="form-control" name="<?=$d?>" value="<?=esc(queryValue($d))?>"></label><?php endforeach; ?></div></div><?php endif ?>
<?php if ($admin): ?>

<?php if (queryValue('due_today')==='1'): ?><input type="hidden" name="due_today" value="1"><b>Due today</b><?php endif ?>

</div><p class="rental-date-error" id="rental-date-error" role="status"></p></details><?php if (ctype_digit(queryValue('customer'))): ?><input name="customer" type="hidden" value="<?=intval(queryValue('customer'))?>"><?php endif; endif ?>
<button type="submit" class="btn btn-green">Apply filters</button><a class="btn btn-outline-green" href="<?=esc(base_url($admin?'management/rentals':'bookings').($admin && ctype_digit(queryValue('customer'))?'?customer='.intval(queryValue('customer')):''))?>">Reset</a></form>
<?php if (!$admin): ?><div class="booking-history-heading"><h2>Booking history</h2><a href="/payments">Payment History →</a></div><?php endif ?>
<section class="<?= $admin ? 'panel admin-results' : 'booking-results' ?>" aria-label="Bookings">
<?php if ($admin): ?><h2>All booking records</h2><p class="muted">Includes active, completed and cancelled bookings.</p><?php endif ?>
<?=$admin?view('includes/table',['rows'=>$rows,'sortable'=>true,'columns'=>['rental_code','customer_name','pickup_date','return_due_date','status','payment_status','total_amount' ],'showCollection'=>true,'link'=>'/management/rentals/']):view('includes/rentals',['entries'=>$rows,'bookingCards'=>true])?>
</section>
<?=view('includes/pages',compact('pages','page'))?>
<?php if ($admin): ?><script>(()=>{const f=document.getElementById("operations-rental-filters"),a=f.elements.from,b=f.elements.until;function check(){b.min=a.value; const error=a.value&&b.value&&b.value<a.value?"Pickup until must be on or after pickup from.":"";b.setCustomValidity(error);document.getElementById("rental-date-error").textContent=error;}a.addEventListener("change",check);b.addEventListener("change",check);f.addEventListener("submit",check);check();})();</script><?php endif ?>
</main>

<?php if ($admin): ?><style>
#operations-rental-filters .rental-more{flex:1 0 100%;order:2;width:100%;margin:0;padding:0;border:0;border-top:1px solid #e1e5df}
#operations-rental-filters .rental-more summary{display:flex;align-items:center;justify-content:space-between;cursor:pointer;padding:12px 0 4px;font-weight:600;list-style:none;margin:0}
#operations-rental-filters .rental-more summary::-webkit-details-marker{display:none}
#operations-rental-filters .rental-more summary::after{content:"";width:8px;height:8px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:rotate(45deg);margin-right:5px}
#operations-rental-filters .rental-more[open] summary::after{transform:rotate(225deg)}
#operations-rental-filters .rental-more-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;margin-top:12px;padding:14px;background:#f4f6f2;border-radius:8px;align-items:start}
#operations-rental-filters .rental-filter-caption{display:block;font-size:13px;font-weight:600;margin:0 0 8px;color:#52665a;float:none;width:auto}
#operations-rental-filters .rental-date-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
#operations-rental-filters .rental-date-fields label{min-width:0;margin:0;font-size:14px}
#operations-rental-filters .rental-date-fields input{width:100%;margin-top:5px}
#operations-rental-filters .rental-flags{min-width:0;border:0;margin:0;padding:0}
#operations-rental-filters .rental-check{display:flex;align-items:center;gap:9px;min-height:32px;margin:0;font-size:14px;cursor:pointer}
#operations-rental-filters .rental-check input{width:17px;height:17px;accent-color:#173e30;margin:0;flex:none}
#operations-rental-filters .rental-date-error{color:#a32232;font-size:13px;margin:8px 0 0}
#operations-rental-filters .rental-date-error:empty{display:none}
@media(max-width:950px){#operations-rental-filters .rental-more-grid{grid-template-columns:1fr}}
@media(max-width:480px){#operations-rental-filters .rental-date-fields{grid-template-columns:1fr}}
</style><?php endif ?>

<?php if ($admin): ?><style>
.operations-page form.admin-unified-filters.filters{display:flex;flex-wrap:wrap;align-items:flex-end;gap:12px;padding:16px;background:#edf1eb;border:1px solid #dce2d9;border-radius:12px}
.operations-page form.admin-unified-filters.filters>label{flex:1 1 180px;min-width:0;max-width:none;width:auto;margin:0;display:grid;gap:6px}
.operations-page form.admin-unified-filters.filters>.collection-buttons,.operations-page form.admin-unified-filters.filters>.d-flex{display:flex;flex:0 0 auto;gap:8px;margin:0;align-items:center}
.operations-page form.admin-unified-filters.filters>.btn{flex:0 0 auto;margin:0}
.operations-page form.admin-unified-filters.filters :is(.form-control,.form-select,.btn){min-height:44px}
.operations-page form.admin-unified-filters.filters>details{flex:0 0 100%;width:100%;max-width:none;order:2;margin:0;padding:0;border:0;border-top:1px solid #dce2d9;background:transparent}
.operations-page form.admin-unified-filters.filters>details>summary{display:flex;align-items:center;justify-content:space-between;cursor:pointer;list-style:none;font-weight:600;color:#173e30;padding:12px 0 2px;margin:0}
.operations-page form.admin-unified-filters.filters>details>summary::-webkit-details-marker{display:none}
.operations-page form.admin-unified-filters.filters>details>summary::after{content:"";width:8px;height:8px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:rotate(45deg);margin-right:5px}
.operations-page form.admin-unified-filters.filters>details[open]>summary::after{transform:rotate(225deg)}
.operations-page form.admin-unified-filters.filters>details>p:empty{display:none}
@media(max-width:600px){.operations-page form.admin-unified-filters.filters>label{flex-basis:100%}}
</style><?php endif ?>
<?php if ($admin): ?>
<style>
.operations-page form.admin-unified-filters .admin-date-pair{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;width:100%;max-width:none;margin-top:12px;align-items:end}
.operations-page form.admin-unified-filters .admin-date-pair>label{display:grid;gap:6px;width:100%;min-width:0;max-width:none;margin:0}
.operations-page form.admin-unified-filters .admin-date-pair input{width:100%;min-width:0;margin:0;box-sizing:border-box}
@media(max-width:600px){.operations-page form.admin-unified-filters .admin-date-pair{grid-template-columns:minmax(0,1fr)}}
</style><?php endif ?>