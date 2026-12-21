<?php
use App\Models\PaymentModel;
$path = $admin?'/management/payments':'/payments';
$headings = ['Transaction','Booking',...($admin?['Hiker']:[]),'Amount','Method','Paid on','Status','Actions'];
?>
<main class="page-wrap payment-page <?=$admin?'operations-page':'rental-flow bookings-page'?>">
<?php if ($admin): ?>
<header class="admin-heading"><h1>Payments</h1>
<a class="btn btn-outline-green" href="/management/payments/pdf?<?=esc(http_build_query($params))?>"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i> Export PDF</a></header>
<?php else: ?>
<?=view('includes/landscape',['label'=>'Hiker account','heading'=>'Payment History','photo'=>'group.webp'])?>
<a class="page-back" href="/bookings">← My bookings</a>
<?php endif ?>
<form class="filters payment-filters <?=$admin?'':'panel'?>" data-manual-filters method="get" action="<?=$path?>">
<label>Search<input type="search" name="q" maxlength="150" class="form-control" placeholder="<?=$admin?'Reference or hiker':'Transaction or booking'?>" value="<?=esc($params['q'])?>"></label>
<label>Payment status<select class="form-select" name="status"><option value="">All statuses</option>
<?php foreach (PaymentModel::STATUSES as $value=>$label): ?><option value="<?=$value?>" <?=$value===$params['status']?'selected':''?>><?=$label?></option><?php endforeach ?>
<?php if ($admin): ?><option value="refund_due" <?=$params['status']==='refund_due'?'selected':''?>>Refund due</option><?php endif ?>
</select></label>
<div class="d-flex gap-2"><button type="submit" class="btn btn-green">Apply filters</button><a class="btn btn-outline-green" href="<?=$path?>">Reset</a></div>
</form>
<section class="panel admin-results">
<h2 class="h5">Transactions (<?=intval($count)?>)</h2>
<?php if (!$rows): ?><p class="muted">No transactions found. Payments will appear here after checkout starts.</p>
<?php else: ?>
<div class="table-responsive" role="region" aria-label="Transactions" tabindex="0">
<table class="table align-middle payment-table">
<thead><tr><?php foreach ($headings as $label): ?><th scope="col"><?=$label?></th><?php endforeach ?></tr></thead>
<tbody>
<?php foreach ($rows as $p): $url=$path.'/'.intval($p['id']); ?>
<tr>
<td data-label="Transaction"><a href="<?=$url?>"><?=esc($p['transaction_reference'])?></a></td>
<td data-label="Booking"><a href="<?=$admin?'/management/rentals/':'/bookings/'?><?=intval($p['rental_id'])?>"><?=esc($p['rental_code'])?></a></td>
<?php if ($admin): ?><td data-label="Hiker"><?=esc($p['hiker'])?></td><?php endif ?>
<td data-label="Amount"><?=rm_currency($p['amount'])?></td>
<td data-label="Method"><?=esc(PaymentModel::METHODS[$p['payment_method']])?></td>
<td data-label="Paid on"><?=$p['paid_at']?date('j M Y, g:i A',strtotime($p['paid_at'])):'—'?></td>
<td data-label="Status"><div><?=view('payments/badge',['status'=>$p['status'],'mode'=>$p['environment']])?>
<?php if ($p['status']==='paid' && $p['rental_status']==='cancelled'): ?><small class="d-block">Refund <?=esc($p['refund_status']??'due')?></small><?php endif ?></div></td>
<td data-label="Actions"><div class="d-flex gap-2 flex-wrap"><a class="btn btn-sm btn-outline-green" href="<?=$url?>">Details</a>
<?php if ($p['paid_at']): ?><a class="btn btn-sm btn-outline-green" href="<?=$url?>/receipt" aria-label="Receipt PDF for <?=esc($p['transaction_reference'])?>">PDF</a><?php endif ?></div></td>
</tr>
<?php endforeach ?>
</tbody></table></div>
<?php endif ?>
</section>
<?=view('includes/pages',compact('page','pages'))?>
</main>
