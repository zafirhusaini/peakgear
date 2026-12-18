<main class="page-wrap dashboard">
<div class="dash-heading"><div><h1>Dashboard</h1><p>Monitor your equipment and rental operations.</p></div><nav><a class="btn btn-green" href="/management/rentals">Manage Rentals</a> <a class="btn btn-outline-green" href="/management/equipment/new">Add Equipment</a></nav></div>
<div class="dash-kpis">
<?php foreach (['total_equipment_types'=>['Equipment types','box-seam'],'confirmed_bookings'=>['Confirmed bookings','calendar-check'],'active_rentals'=>['Active rentals','box-arrow-up-right'],'available_equipment_units'=>['Available Units','check-circle']] as $key=>[$label,$icon]): ?>
<div class="panel dash-kpi"><span><i class="bi bi-<?=$icon?>" aria-hidden="true"></i> <?=esc($label)?></span><strong><?=intval($summary[$key])?></strong></div><?php endforeach ?></div>
<?php $today=date('Y-m-d');
$queues=['pickups'=>'status=confirmed&from='.$today.'&until='.$today,'returns_today'=>'due_today=1',
'overdue'=>'overdue=1','upcoming'=>'status=confirmed&from='.date('Y-m-d',strtotime('tomorrow')).'&until='.date('Y-m-d',strtotime('+7 days'))]; ?>
<section class="panel dash-section"><h2>Today's operations</h2><div class="dash-operations"><?php foreach (['pickups'=>"Today's Pickups",'returns_today'=>"Today's Returns",'overdue'=>'Overdue Rentals','upcoming'=>'Next 7 days'] as $key=>$label): ?><div class="<?=$key==='overdue' && (int) ($operations[$key] ?? 0)>0?'text-danger':''?>"><a href="/management/rentals?<?=esc($queues[$key])?>"><?=esc($label)?> →</a><strong><?=intval($operations[$key]??0)?></strong></div><?php endforeach ?></div></section>
<?php if ($operations['missed']): ?>
<p class="panel"><a href="/management/rentals?missed=1">Review missed collections (<?=intval($operations['missed'])?>) →</a> · The collection period has ended.</p>
<?php endif ?>
<div class="dash-heading"><h2 class="dash-title">Rental Analytics</h2>
<form id="trend-filter" class="d-flex align-items-center gap-2"><label for="months">Trends</label>
<select class="form-select w-auto" name="months" id="months">
<?php foreach (['all'=>'All time',36=>'3 years',24=>'2 years',12=>'1 year',6=>'6 months',1=>'1 month'] as $period=>$label): ?><option value="<?=$period?>" <?=$months===$period?'selected':''?>><?=esc($label)?></option><?php endforeach ?>
</select><span id="trend-feedback" role="status" class="small"></span><noscript><button class="btn btn-outline-green">Apply</button></noscript></form></div><div class="dash-analytics"><section class="panel dash-section"><h2>Monthly Rental Trends</h2><div class="chart-box"><canvas id="monthly" role="img" aria-label="Monthly rental trends"></canvas></div></section><section class="panel dash-section"><h2>Rental Status Distribution</h2><?php if (!array_sum($series) && !$recent): ?><p>No bookings recorded yet.</p><?php endif ?>
<div class="chart-box"><canvas id="statuses" role="img" aria-label="Rental status distribution"></canvas></div></section></div>
<h2 class="dash-title">Inventory Overview</h2><div class="dash-inventory"><section class="panel dash-section"><h2>Inventory Summary</h2><?php foreach (['total_equipment_units'=>'Total units','available_equipment_units'=>'Available units','rented'=>'Rented units','company_held_units'=>'Company-held units','damaged_equipment_units'=>'Damaged units'] as $key=>$label): ?><div class="dash-row"><span><?=esc($label)?></span><strong><?=intval($key==='rented'?$rented:$summary[$key])?></strong></div><?php endforeach ?><?php $percent = $summary['total_equipment_units'] ? min(100, round(100*$summary['available_equipment_units']/$summary['total_equipment_units'])) : 0; ?><label for="stock-progress">Equipment availability · <?=$percent?>%</label><progress id="stock-progress" max="100" value="<?=$percent?>"></progress></section><section class="panel dash-section"><h2>Most booked equipment</h2><?php if (!$top): ?><p>No booked equipment yet.</p><?php endif ?>
<div class="chart-box"><canvas id="top-gear" role="img" aria-label="Most rented equipment"></canvas></div></section></div>
<section class="panel dash-section"><div class="dash-heading"><h2>Recent rentals</h2><a href="/management/rentals">View All Rentals →</a></div><?=view('includes/table',['rows'=>$recent,'columns'=>['rental_code','customer_name','pickup_date','return_due_date','total_amount','status'],'link'=>'/management/rentals/','dashboardFormatting'=>true])?></section>
<?php if ($shortages): ?><section class="panel"><h2 class="h5">Reservations above usable stock</h2>
<?=view('includes/table',['rows'=>array_slice($shortages,0,25),'columns'=>['day','name','usable','reserved'],'link'=>null])?>
<?php if (count($shortages)>25): ?><p>Showing the earliest 25 shortages.</p><?php endif ?>
<a href="/management/calendar">Check the availability calendar →</a></section><?php endif ?>
<details><summary>Chart data and definitions (optional)</summary>
<p>Bookings created per month, including cancellations</p><div id="trend-data">
<?php foreach ($series as $month=>$count): ?><span class="me-3"><?=esc($month)?> · <?=$count?></span><?php endforeach ?></div>
<p class="mt-3">Current status counts appear above. Top items count units booked across the full history, excluding cancellations.</p>
<?=view('includes/table',['columns'=>['name','units'],'rows'=>$top,'link'=>null])?></details>
<script src="/assets/vendor/chart.umd.min.js"></script><script>
const monthlyChart = new Chart(document.getElementById('monthly'),{type:'line',data:{labels:<?=json_encode(array_map(static fn ($month) => (new DateTimeImmutable($month.'-01'))->format('M Y'), array_keys($series)))?>,datasets:[{label:'Bookings',data:<?=json_encode(array_values($series))?>,borderColor:'#245b40',backgroundColor:'#dce9df',tension:.25}]},options:{maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}}}}});
new Chart(document.getElementById('statuses'),{type:'doughnut',data:{labels:['Confirmed','Active','Completed','Cancelled'],datasets:[{data:<?=json_encode(array_map('intval',[$summary['confirmed_bookings'],$summary['active_rentals'],$summary['completed_rentals'],$summary['cancelled_rentals']]))?>,backgroundColor:['#587c68','#c58a38','#244737','#aaa89c']}]},options:{maintainAspectRatio:false}});
new Chart(document.getElementById('top-gear'),{type:'bar',data:{labels:<?=json_encode(array_column($top,'name'),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>,datasets:[{label:'Units booked',data:<?=json_encode(array_map('intval',array_column($top,'units')))?>,backgroundColor:'#587c68'}]},options:{indexAxis:'y',maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{x:{beginAtZero:true,ticks:{precision:0}}}}});
const trendSelect = document.getElementById('months');
const trendFeedback = document.getElementById('trend-feedback');
let trendRequest, savedPeriod = trendSelect.value;
document.getElementById('trend-filter').addEventListener('submit', e => e.preventDefault());
trendSelect.addEventListener('change', async () => {
    if (trendRequest) trendRequest.abort();
    const request = new AbortController(); trendRequest = request;
    const period = trendSelect.value;
    const url = new URL(location.href); url.searchParams.set('months', period);
    trendFeedback.textContent = 'Updating…';
    try {
        const response = await fetch(url, {signal:request.signal, credentials:'same-origin'});
        if (!response.ok) throw new Error('Request failed');
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const data = page.getElementById('trend-data');
        if (!data) throw new Error('Missing data');
        const entries = Array.from(data.querySelectorAll('span')).map(el => el.textContent.trim().split(' · '));
        if (request.signal.aborted) return;
        monthlyChart.data.labels = entries.map(([month]) => new Date(month+'-01T00:00:00').toLocaleDateString('en-GB',{month:'short',year:'numeric'}));
        monthlyChart.data.datasets[0].data = entries.map(([,count]) => Number(count));
        monthlyChart.update('none');
        document.getElementById('trend-data').replaceChildren(...Array.from(data.children));
        history.replaceState(history.state,'',url);
        savedPeriod = period; trendFeedback.textContent = '';
    } catch(error) {
        if (request.signal.aborted) return;
        trendSelect.value = savedPeriod;
        trendFeedback.textContent = 'Could not update. Please try again.';
    }
});
</script></main>
