<?php
$labels = \App\Libraries\Reports::COLLECTION_STATUSES;
$icons = ['awaiting'=>'clock','collected'=>'box-seam','overdue'=>'exclamation-triangle','missed'=>'calendar-x','returned'=>'check-circle'];
$context = '?'.http_build_query(['source'=>'collections','page'=>$page] + $filters);
$cards = [
    ['Today’s pickups','box-arrow-up-right','awaiting',$daily['pickups'],['tab'=>'today','status'=>'awaiting','date'=>$today]],
    ['Today’s returns','box-arrow-in-down','collected',$daily['returns'],['tab'=>'today','status'=>'collected','due'=>$today]],
    ['Overdue returns','exclamation-triangle','overdue',$counts['overdue']??0,['tab'=>'ongoing','status'=>'overdue']],
    ['Missed collections','calendar-x','missed',$counts['missed']??0,['tab'=>'upcoming','status'=>'missed']],
];
?>
<main class="page-wrap operations-page collection-page">
<header class="admin-heading rental-heading"><div><span class="rental-eyebrow">DAILY OPERATIONS</span>
    <h1>Pickup &amp; Return</h1>
    <p>Process equipment handovers, inspect returns and resolve outstanding rentals.</p>
</div><div class="rental-date"><i class="bi bi-calendar3" aria-hidden="true"></i> <?=date('l, j M Y',strtotime($today))?></div></header>
<nav class="collection-counts daily-queue-cards" aria-label="Daily work queues">
<?php foreach ($cards as [$label,$icon,$phase,$number,$params]): ?>
<a class="phase-<?=$phase?>" href="?<?=esc(http_build_query($params))?>" <?=$filters['status']===$phase?'aria-current="true"':''?>><span><i class="bi bi-<?=$icon?>" aria-hidden="true"></i><?=esc($label)?></span><strong><?=intval($number)?></strong></a>
<?php endforeach ?>
</nav>
<nav class="rental-tabs" aria-label="Rental workflow">
<?php foreach (['today'=>['Today','calendar-check',$daily['pickups']+$daily['returns']+($counts['overdue']??0)+($counts['missed']??0)],'upcoming'=>['Upcoming','calendar-event',($counts['awaiting']??0)+($counts['missed']??0)],'ongoing'=>['Ongoing','arrow-left-right',($counts['collected']??0)+($counts['overdue']??0)]] as $key=>[$label,$icon,$number]): ?>
<a class="rental-tab <?=$filters['tab']===$key?'is-active':''?>" <?=$filters['tab']===$key?'aria-current="page"':''?> href="?tab=<?=$key?>"><i class="bi bi-<?=$icon?>" aria-hidden="true"></i> <?=esc($label)?> <span class="rental-tab-count"><?=intval($number)?></span></a>
<?php endforeach ?>
</nav>
<form class="filters admin-unified-filters" data-manual-filters method="get" action="/management/collections">
    <input type="hidden" name="tab" value="<?=esc($filters['tab'])?>">
    <label>Search<input class="form-control" name="q" maxlength="150" value="<?=esc($filters['q'])?>" placeholder="Booking reference or customer"></label>
    <details class="collection-date-advanced"><summary>Advanced search</summary><div class="admin-date-pair"><label>Scheduled collection<input class="form-control" type="date" name="date" value="<?=esc($filters['date'])?>"></label>
    <label>Return due<input class="form-control" type="date" name="due" value="<?=esc($filters['due'])?>"></label>
    </div></details>
    <label>Status<select class="form-select" name="status">
        <option value="">All statuses</option>
        <?php foreach ($labels as $key=>$label): if (!in_array($key, match($filters['tab']) {'ongoing'=>['collected','overdue'],'today'=>['awaiting','collected','overdue','missed'],default=>['awaiting','missed']},true)) continue; ?>
        <option value="<?=$key?>" <?=$filters['status']===$key?'selected':''?>><?=esc($label)?></option>
        <?php endforeach ?>
    </select></label>
    <div class="collection-buttons"><button class="btn btn-green" type="submit">Apply filters</button>
    <a class="btn btn-outline-green" href="?tab=<?=esc($filters['tab'])?>">Reset</a></div>
</form>
<?php if ($error): ?><p class="alert alert-danger" role="alert"><?=esc($error)?></p><?php endif ?>
<section class="panel admin-results">
    <header class="admin-heading"><div><h2><?=esc(match($filters['tab']) {'ongoing'=>'Ongoing rentals','today'=>'Today’s work queue',default=>'Upcoming collections'})?></h2>
    <p><?=intval($count)?> <?=$count===1?'booking':'bookings'?> · Process pickups, returns and outstanding bookings.</p></div></header>
    <?php if (!$rows): ?><div class="rental-empty"><i class="bi bi-calendar-check" aria-hidden="true"></i><h3>No matching bookings</h3><p>Try a different date, name or status.</p><a class="btn btn-outline-green" href="?tab=<?=esc($filters['tab'])?>">Clear filters</a></div>
    <?php else: ?>
    <div class="table-responsive" tabindex="0" role="region" aria-label="Collection and return log">
    <table class="table align-middle collection-table queue-table">
        <thead><tr>
        <?php foreach (['Reference','Customer','Equipment','Collection','Return due','Rental status','Payment','Action'] as $col): ?>
            <th scope="col"><?=$col?></th>
        <?php endforeach ?>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r):
            $id = (int)$r['id'];
            $url = base_url('management/rentals/'.$id).$context;
            $phase = $r['collection_status'];
            [$action,$anchor] = match ($phase) {
                'awaiting' => $r['pickup_date'] <= $today && \App\Libraries\PaymentService::cleared($r) ? ['Record pickup','#verification'] : ['View details',''],
                'collected','overdue' => ['Record return','#verification'],
                'missed' => ['Cancel booking','#cancellation'],
                'returned' => ['View inspection','#inspection'],
                default => ['View details',''],
            };
            $items = $equipment[$id] ?? [];
        ?>
        <tr>
            <td data-label="Reference"><a class="queue-reference" href="<?=esc($url)?>" title="<?=esc($r['rental_code'],'attr')?>" aria-label="<?=esc($r['rental_code'],'attr')?>"><?=esc(strlen($r['rental_code'])>19?substr($r['rental_code'],0,8).'…'.substr($r['rental_code'],-6):$r['rental_code'])?></a></td>
            <td data-label="Customer"><?=esc($r['customer_name'])?></td>
            <td data-label="Equipment">
                <?php foreach ($items as $i=>$item): ?>
                    <?php if ($i===1): ?><details><summary>+ <?=count($items)-1?> more</summary><?php endif ?>
                    <div><?=intval($item['quantity'])?> × <?=esc($item['equipment_name'])?></div>
                <?php endforeach ?>
                <?php if (count($items)>1): ?></details><?php endif ?>
            </td>
            <td data-label="Collection"><?=date('j M Y', strtotime($r['pickup_date']))?></td>
            <td data-label="Return due"><?=date('j M Y', strtotime($r['return_due_date']))?></td>
            <td data-label="Rental status"><?=view('includes/phase', ['phase'=>$phase])?></td>
            <td data-label="Payment"><?=view('payments/badge',['status'=>$r['payment_status'],'mode'=>$r['payment_environment']])?></td>
            <td data-label="Action"><a class="btn <?=$phase==='missed'?'btn-outline-danger':($anchor==='#verification'?'btn-green':'btn-outline-green')?>"
                href="<?=esc($url.$anchor)?>" aria-label="<?=esc($action.' for '.$r['rental_code'])?>"><?=$action?></a></td>
        </tr>
        <?php endforeach ?>
        </tbody>
    </table>
    </div>
    <?php endif ?>
</section>
<?=view('includes/pages', compact('pages','page'))?>
<style>
.collection-page .queue-table{table-layout:auto;width:100%;margin-bottom:0}
.collection-page .queue-table th{font-size:.72rem;letter-spacing:.035em;white-space:nowrap}
.collection-page .queue-table td{padding:13px 10px;vertical-align:middle;font-size:.875rem}
.collection-page .queue-table .queue-reference{white-space:nowrap;font-weight:600;font-variant-numeric:tabular-nums}
.collection-page .queue-table td[data-label="Equipment"]{min-width:160px;line-height:1.45}
.collection-page .queue-table details summary{font-size:.8rem;margin-top:4px}
.collection-page .queue-table td[data-label="Collection"],.collection-page .queue-table td[data-label="Return due"]{white-space:nowrap;font-variant-numeric:tabular-nums}
.collection-page .queue-table .rental-phase{white-space:nowrap;font-size:.75rem}
.collection-page .queue-table td[data-label="Action"] .btn{min-height:36px;padding:7px 11px;font-size:.8rem;white-space:nowrap}
.collection-page .queue-table tbody tr:hover{background:#f3f6f1}
.collection-page .queue-table a:focus-visible,.collection-page .queue-table summary:focus-visible{outline:2px solid #245b40;outline-offset:3px}
@media(max-width:1100px){.collection-page .queue-table{min-width:960px}}
</style>
</main>
<style>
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
</style>
<style>
.operations-page form.admin-unified-filters .admin-date-pair{display:grid!important;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;width:100%;max-width:none;margin-top:12px;align-items:end}
.operations-page form.admin-unified-filters .admin-date-pair>label{display:grid;gap:6px;width:100%;min-width:0;max-width:none;margin:0}
.operations-page form.admin-unified-filters .admin-date-pair input{width:100%;min-width:0;margin:0;box-sizing:border-box}
@media(max-width:600px){.operations-page form.admin-unified-filters .admin-date-pair{grid-template-columns:minmax(0,1fr)}}
</style>