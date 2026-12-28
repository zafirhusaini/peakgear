<div class="table-responsive" tabindex="0" role="region" aria-label="Results"><table class="table align-middle"><thead><tr><?php foreach($columns as $col): ?><?php if (!empty($sortable)): ?><?=sortableHeading(ucwords(str_replace('_',' ',$col)),$col,$sortDefault??'')?><?php else: ?><th scope="col"><?=esc(ucwords(str_replace('_',' ',$col)))?></th><?php endif ?><?php endforeach; if(isset($link)): ?><th>Details</th><?php endif ?></tr></thead><tbody><?php foreach($rows as $row): ?><tr><?php foreach($columns as $col): ?><td><?php $value = (string) ($row[$col] ?? ''); ?>
<?php if ($col==='status' && !empty($showCollection) && isset($row['collection_status'])): ?>
    <?=view('includes/phase', ['phase'=>$row['collection_status']])?>
<?php elseif ($col==='payment_status'): ?>
    <?=view('payments/badge',['status'=>$value,'mode'=>$row['payment_environment']??''])?>
<?php elseif (in_array($col, ['status','equipment_status'], true)): ?>
    <?php $statuses = ['confirmed'=>'Confirmed','picked_up'=>'Picked up','returned'=>'Returned','cancelled'=>'Cancelled','Available'=>'Available','Unavailable'=>'Unavailable','Inactive'=>'Inactive']; ?>
    <span class="dash-status dash-status-<?=esc(isset($statuses[$value]) ? $value : 'other')?>"><?=esc($statuses[$value] ?? $value)?></span>
<?php elseif (in_array($col, ['pickup_date','return_due_date'], true) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value) && ($date = DateTimeImmutable::createFromFormat('!Y-m-d', $value)) && $date->format('Y-m-d') === $value): ?>
    <?=esc($date->format('d M Y'))?>
<?php else: ?>
    <?=in_array($col, ['daily_rate','subtotal','total_amount','net_revenue','amount'], true) && isset($row[$col]) ? rm_currency($value) : esc($value)?>
<?php endif ?></td><?php endforeach; if(isset($link)): ?><td><a class="btn btn-outline-green btn-sm" href="<?=esc($link).intval($row['id'])?>"><i class="bi bi-eye" aria-hidden="true"></i> View</a></td><?php endif ?></tr><?php endforeach ?></tbody></table><?php if(!$rows): ?><p>No matching records. Try changing your filters.</p><?php endif ?></div>
