<?php
$state = $booking['collection_status'];
$staff = session('role') === 'admin';
$events = [
    ['Booking created', 'created_at', ''],
    [$state==='cancelled'?'Payment received':'Booking confirmed', 'paid_at', ''],
    ['Collection', 'actual_pickup_date', 'Collected by'],
    ['Return', 'actual_return_date', 'Inspected by'],
];
if ($state === 'cancelled') {
    $events[] = ['Booking cancelled','cancelled_at',''];
}
$next = match ($state) {
    'awaiting'=>$booking['payment_due_at']?'paid_at':'actual_pickup_date',
    'missed'=>'actual_pickup_date',
    'collected','overdue'=>'actual_return_date',
    'cancelled'=>'cancelled_at',
    default=>'actual_return_date',
};
?>
<ol class="rental-timeline">
<?php foreach ($events as [$label,$field,$by]):
    $date = $booking[$field];
    if ($field==='paid_at' && !$date && !$booking['payment_due_at']) continue;
    $scheduledField = ['actual_pickup_date'=>'pickup_date','actual_return_date'=>'return_due_date'][$field] ?? null;
    $scheduledDate = $scheduledField ? ($booking[$scheduledField] ?? null) : null;
    $current = $field === $next;
    $adminName = $staff && $by ? $booking[$field==='actual_pickup_date'?'collected_by_name':'returned_by_name'] : null;
?>
    <li class="<?=$date?'recorded':'pending'?>" <?=$current?'aria-current="step"':''?>>
        <span><?=$label?></span>
        <?php if ($scheduledDate): ?>
        <small>Scheduled: <time datetime="<?=esc($scheduledDate,'attr')?>"><?=date('D, j M Y', strtotime($scheduledDate))?></time></small>
        <?php endif ?>
        <?php if ($date): ?>
        <time datetime="<?=esc(str_replace(' ', 'T', $date))?>"><?=$scheduledField?'Actual: ':''?><?=date('j M Y · g:i A', strtotime($date))?></time>
        <?php elseif ($current): ?>
        <span class="phase-<?=esc($state,'attr')?>"><?=$field==='paid_at'?'Awaiting payment':esc(\App\Libraries\Reports::COLLECTION_STATUSES[$state])?></span>
        <?php else: ?><span><?=$state==='cancelled'?'Not applicable':'Pending'?></span><?php endif ?>
        <?php if ($adminName): ?><small><?=esc($by.' '.$adminName)?></small><?php endif ?>
    </li>
<?php endforeach ?>
</ol>
