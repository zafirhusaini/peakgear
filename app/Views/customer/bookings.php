<?php $admin=session('role')==='admin'; ?>
<main class="page-wrap<?= $admin ? ' operations-page' : ' rental-flow bookings-page' ?>"><header class="<?= $admin ? 'admin-heading' : 'review-heading' ?>"><div><h1><?=esc($title)?></h1><p><?= $admin ? 'View and manage customer rentals.' : 'View your booking history and track your rentals.' ?></p></div></header>
<?php if ($customer): ?>
<a href="/management/customers">← Customers</a><h2><?=esc($customer['name'])?></h2>
<p>All time · <?=$customer['bookings']?> bookings · <?=$customer['active']?> collected and out · <?=$customer['completed']?> returned</p>
<?php endif ?>
<form class="filters<?= $admin ? '' : ' panel booking-filters' ?>" <?= $admin ? 'id="operations-rental-filters" data-manual-filters method="get" action="'.esc(base_url('management/rentals'),'attr').'"' : 'id="booking-filters"' ?>>
<label>Search<input class="form-control" name="q" maxlength="150" placeholder="<?= $admin ? 'Booking reference or customer' : 'Booking reference' ?>" value="<?=esc(queryValue('q'))?>"></label>
<label>Status<select class="form-select" name="status"><option value="">All statuses</option>
<?php foreach (['confirmed','picked_up','returned','cancelled'] as $s): ?>
<option value="<?=$s?>" <?=queryValue('status')===$s?'selected':''?>><?=$s==='picked_up'?'Collected':ucfirst(str_replace('_',' ',$s))?></option>
<?php endforeach ?></select></label>
<?php if ($admin): ?><details style="flex:1 0 100%;order:2" <?= (queryValue('from') || queryValue('until') || queryValue('missed') || queryValue('overdue') || queryValue('due_today')) ? 'open' : '' ?>><summary>More filters</summary><div class="d-flex flex-wrap align-items-end gap-3 mt-3"><?php foreach (['from','until'] as $d): ?><label>Pickup <?=$d==='from'?'from':'until'?><input type="date" class="form-control" name="<?=$d?>" value="<?=esc(queryValue($d))?>"></label><?php endforeach; endif ?>
<?php if ($admin): ?>
<label><input type="checkbox" name="missed" value="1" <?=queryValue('missed')==='1'?'checked':''?>> Collection period ended</label>
<?php if (queryValue('due_today')==='1'): ?><input type="hidden" name="due_today" value="1"><b>Due today</b><?php endif ?>
<label><input type="checkbox" name="overdue" value="1" <?=queryValue('overdue')==='1'?'checked':''?>> Overdue only</label>
</div></details><?php if (ctype_digit(queryValue('customer'))): ?><input name="customer" type="hidden" value="<?=intval(queryValue('customer'))?>"><?php endif; endif ?>
<button type="submit" class="btn btn-green">Apply filters</button><a class="btn btn-outline-green" href="<?=esc(base_url($admin?'management/rentals':'bookings').($admin && ctype_digit(queryValue('customer'))?'?customer='.intval(queryValue('customer')):''))?>">Reset</a></form>
<?php if (!$admin): ?><div class="booking-history-heading"><h2>Booking history</h2><span>Newest first</span></div><?php endif ?>
<section class="<?= $admin ? 'panel admin-results' : 'booking-results' ?>" aria-label="Bookings">
<?php if ($admin): ?><h2>Rental records</h2><?php endif ?>
<?=$admin?view('includes/table',['rows'=>$rows,'columns'=>['rental_code','customer_name','pickup_date','return_due_date','status','total_amount','is_overdue'],'link'=>'/management/rentals/']):view('includes/rentals',['entries'=>$rows,'bookingCards'=>true])?>
</section>
<?=view('includes/pages',compact('pages','page'))?>
<?php if ($admin): ?><script>(()=>{const f=document.getElementById("operations-rental-filters"),a=f.elements.from,b=f.elements.until;function check(){b.min=a.value; b.setCustomValidity(a.value&&b.value&&b.value<a.value?"End date must be on or after the start date.":"");}a.addEventListener("change",check);b.addEventListener("change",check);f.addEventListener("submit",check);check();})();</script><?php endif ?>
</main>
