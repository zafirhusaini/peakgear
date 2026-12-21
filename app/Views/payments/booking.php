<?php $staff=session('role')==='admin'; $root=$staff?'/management/payments/':'/payments/'; ?>
<div class="payment-links">
<?=view('payments/badge',['status'=>$entry['payment_status'],'mode'=>$entry['payment_environment']])?>
<?php if ($entry['status']==='cancelled' && $entry['payment_status']==='paid'): ?>
<small>Refund <?=esc($entry['refund_status']??'due')?></small>
<?php endif ?>
<?php if (!$staff && \App\Libraries\PaymentService::payable($entry)): ?>
<a class="btn btn-green btn-sm" href="/bookings/<?=intval($entry['id'])?>/pay"><?=$entry['payment_status']==='pending'?'Continue payment':'Pay now'?></a>
<?php endif ?>
<?php if ($entry['payment_id']): ?>
<a href="<?=$root.intval($entry['payment_id'])?>"><?=$entry['paid_at']?'View receipt':'Payment details'?></a>
<?php endif ?>
</div>
