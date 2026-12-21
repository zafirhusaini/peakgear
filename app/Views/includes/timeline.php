<?php
$state = $booking['collection_status'];
$staff = session('role') === 'admin';
$events = [
    ['Booking created', 'created_at', ''],
    [$state==='cancelled'?'Payment received':'Booking confirmed', 'paid_at', ''],
    ['Scheduled collection', 'pickup_date', ''],
    ['Actual collection', 'actual_pickup_date', 'Collected by'],
    ['Expected return', 'return_due_date', ''],
    ['Completed return', 'actual_return_date', 'Inspected by'],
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
    $scheduled = in_array($field, ['pickup_date','return_due_date'], true);
    $current = $field === $next;
    $adminName = $staff && $by ? $booking[$field==='actual_pickup_date'?'collected_by_name':'returned_by_name'] : null;
?>
    <li class="<?=$scheduled?'scheduled':($date?'recorded':'pending')?>" <?=$current?'aria-current="step"':''?>>
        <span><?=$label?></span>
        <?php if ($date): ?>
        <time datetime="<?=esc(str_replace(' ', 'T', $date))?>"><?=date($scheduled?'D, j M Y':'j M Y · g:i A', strtotime($date))?></time>
        <?php elseif ($current): ?>
        <span class="phase-<?=esc($state,'attr')?>"><?=$field==='paid_at'?'Awaiting payment':esc(\App\Libraries\Reports::COLLECTION_STATUSES[$state])?></span>
        <?php else: ?><span><?=$state==='cancelled'?'Not applicable':'Pending'?></span><?php endif ?>
        <?php if ($adminName): ?><small><?=esc($by.' '.$adminName)?></small><?php endif ?>
    </li>
<?php endforeach ?>
</ol>
