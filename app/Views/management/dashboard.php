<main class="page-wrap dashboard bi-dashboard">
<div class="dash-heading"><div><h1>Dashboard</h1><p>Business overview · <?=date('D, j M Y')?></p></div><a href="/management/reports" class="btn btn-outline-green">View reports →</a></div>
<div class="bi-metric-grid">
<?php foreach (['net_revenue'=>['Net revenue','All time · actual payments'],'confirmed_bookings'=>['Open reservations','Includes missed collections'],'active_rentals'=>['Active rentals','Includes overdue rentals'],'available_equipment_units'=>['Available units','Available today'],'total_equipment_types'=>['Equipment types','Active catalogue']] as $key=>[$label,$context]): ?>
<div class="bi-metric-card"><span><?=esc($label)?></span><strong><?=$key==='net_revenue'?rm_currency($summary[$key]):number_format((int)$summary[$key])?></strong><small><?=esc($context)?></small></div>
<?php endforeach ?></div>
<?php $today=date('Y-m-d');
$queues=['pickups'=>'tab=upcoming&status=awaiting&date='.$today,'returns_today'=>'tab=ongoing&status=collected&due='.$today,'overdue'=>'tab=ongoing&status=overdue','missed'=>'tab=upcoming&status=missed']; ?>
<section class="panel dash-section bi-operations"><div class="bi-operations-heading"><h2>Operational priorities</h2><a href="/management/collections">Open work queue <span aria-hidden="true">→</span></a></div><div class="bi-operations-grid">
<?php foreach (['overdue'=>'Overdue rentals','missed'=>'Missed collections','pickups'=>"Today's pickups",'returns_today'=>"Today's returns",'upcoming'=>'Next 7 days'] as $key=>$label): $urgent=in_array($key,['overdue','missed'],true)&&(int)($operations[$key]??0)>0; ?>
<a class="bi-operation <?=$urgent?'bi-operation-urgent':''?>" href="<?=$key==='upcoming'?'/management/rentals?status=confirmed&amp;from='.date('Y-m-d',strtotime('tomorrow')).'&amp;until='.date('Y-m-d',strtotime('+7 days')):'/management/collections?'.esc($queues[$key])?>"><span><?=esc($label)?></span><strong><?=number_format((int)($operations[$key]??0))?></strong><small><?=$urgent?'Needs attention':'View bookings'?> <span aria-hidden="true">→</span></small></a>
<?php endforeach ?></div></section>
<div class="dash-heading"><h2 class="dash-title">Rental analytics</h2>
<form id="trend-filter" class="d-flex align-items-center gap-2"><label for="months">Trends</label>
<select class="form-select w-auto" name="months" id="months">
<?php foreach (['all'=>'All time',36=>'3 years',24=>'2 years',12=>'1 year',6=>'6 months'] as $period=>$label): ?><option value="<?=$period?>" <?=$months===$period?'selected':''?>><?=esc($label)?></option><?php endforeach ?>
</select><span id="trend-feedback" role="status" class="small"></span><noscript><button class="btn btn-outline-green">Apply</button></noscript></form></div><div class="dash-analytics"><section class="panel dash-section"><h2>Monthly booking trends</h2><p class="chart-context">Bookings created by month · all statuses</p><div class="chart-box"><canvas id="monthly" role="img" aria-label="Monthly rental trends"></canvas></div></section><section class="panel dash-section"><h2>Rental status distribution</h2><p class="chart-context">All-time booking lifecycle</p><?php if (!array_sum(array_map('intval',[$summary['confirmed_bookings'],$summary['active_rentals'],$summary['completed_rentals'],$summary['cancelled_rentals']]))): ?><p>No bookings recorded yet.</p><?php endif ?>
<div class="chart-box"><canvas id="statuses" role="img" aria-label="Rental status distribution"></canvas></div></section></div>
<h2 class="dash-title">Inventory overview</h2><div class="dash-inventory"><section class="panel dash-section"><h2>Inventory summary</h2><p class="chart-context">Current stock · categories may overlap</p><?php foreach (['total_equipment_units'=>'Total units','available_equipment_units'=>'Available units','rented'=>'Rented units','company_held_units'=>'Company-held units','damaged_equipment_units'=>'Damaged units'] as $key=>$label): ?><div class="dash-row"><span><?=esc($label)?></span><strong><?=intval($key==='rented'?$rented:$summary[$key])?></strong></div><?php endforeach ?><?php $percent = $summary['total_equipment_units'] ? min(100, round(100*$summary['available_equipment_units']/$summary['total_equipment_units'])) : 0; ?><label for="stock-progress">Equipment availability · <?=$percent?>%</label><progress id="stock-progress" max="100" value="<?=$percent?>"></progress></section><section class="panel dash-section"><h2>Most booked equipment</h2><p class="chart-context">Top 5 by units booked · excluding cancellations</p><?php if (!$top): ?><p>No booked equipment yet.</p><?php endif ?>
<div class="chart-box"><canvas id="top-gear" role="img" aria-label="Most rented equipment"></canvas></div></section></div>
<section class="panel dash-section"><div class="dash-heading"><h2>Recent rentals</h2><a href="/management/rentals">View all rentals →</a></div><?=view('includes/table',['rows'=>$recent,'columns'=>['rental_code','customer_name','pickup_date','return_due_date','total_amount','status','payment_status'],'showCollection'=>true,'link'=>'/management/rentals/','dashboardFormatting'=>true])?></section>
<?php if ($shortages): ?><section class="panel"><h2 class="h5">Reservations above usable stock</h2>
<?=view('includes/table',['rows'=>array_slice($shortages,0,25),'columns'=>['day','name','usable','reserved'],'link'=>null])?>
<?php if (count($shortages)>25): ?><p>Showing the earliest 25 shortages.</p><?php endif ?>
<a href="/management/calendar">Check the availability calendar →</a></section><?php endif ?>
<div id="trend-data" hidden style="display:none">
<?php foreach ($series as $month=>$count): ?><span class="me-3"><?=esc($month)?> · <?=$count?></span><?php endforeach ?></div>

<style>
.bi-dashboard{padding-top:1.25rem;padding-bottom:2rem}
.bi-dashboard > .dash-heading{margin-bottom:1rem}
.bi-dashboard .dash-kpis{grid-template-columns:repeat(5,minmax(0,1fr));gap:.75rem;margin-bottom:1rem}
.bi-dashboard .dash-kpi{min-height:0;padding:.85rem 1rem!important;gap:.35rem}
.bi-dashboard .dash-kpi strong{font-size:clamp(1.15rem,1.8vw,1.65rem);font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
.bi-dashboard .dash-kpi small,.bi-dashboard .chart-context{font-size:.75rem;color:#61736a}
.bi-dashboard .dash-section{padding:1rem!important;margin-bottom:1rem!important}
.bi-dashboard .dash-section h2{margin:0 0 .5rem}
.bi-dashboard .dash-operations{grid-template-columns:repeat(5,minmax(0,1fr));gap:.6rem}
.bi-dashboard .operation-tile{display:flex;flex-direction:column;gap:.25rem;padding:.65rem .8rem;border-left:2px solid #dce5dc;text-decoration:none;color:inherit;min-width:0}
.bi-dashboard .operation-tile strong{font-size:1.55rem;margin:0;font-variant-numeric:tabular-nums}
.bi-dashboard .operation-tile small{font-size:.72rem;color:#52685b}
.bi-dashboard .operation-urgent{border-color:#a64238;background:#fbefeb;color:#923b32}
.bi-dashboard .operation-urgent small{color:inherit}
.bi-dashboard .operation-tile:hover{background:#eef3ed}
.bi-dashboard a:focus-visible{outline:2px solid #245b40;outline-offset:3px}
.bi-dashboard .dash-analytics,.bi-dashboard .dash-inventory{gap:.75rem;margin-bottom:1rem}
.bi-dashboard .dash-analytics{grid-template-columns:minmax(0,1.65fr) minmax(0,1fr)}
.bi-dashboard .dash-inventory{grid-template-columns:minmax(0,1fr) minmax(0,1.65fr)}
.bi-dashboard .chart-box{height:210px;position:relative}
.bi-dashboard .chart-context{margin:0 0 .65rem}
.bi-dashboard .dash-title{margin:.7rem 0}
.bi-dashboard .dash-row{padding:.35rem 0}
@media(max-width:1100px){.bi-dashboard .dash-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}.bi-dashboard .dash-operations{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:700px){.bi-dashboard .dash-kpis,.bi-dashboard .dash-operations{grid-template-columns:repeat(2,minmax(0,1fr))}.bi-dashboard .dash-analytics,.bi-dashboard .dash-inventory{grid-template-columns:minmax(0,1fr)}}

/* Independent KPI layout avoids legacy dashboard strip selectors. */
.bi-dashboard .bi-metric-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin:0 0 16px;container-type:inline-size}
.bi-dashboard .bi-metric-card{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;min-width:0;gap:7px;padding:16px 18px;background:#fff;border:1px solid #dce2d9;border-radius:12px;color:#153c2e;box-sizing:border-box}
.bi-dashboard .bi-metric-card:first-child{border-top:3px solid #bd943e;padding-top:14px}
.bi-dashboard .bi-metric-card span{font-size:.85rem;font-weight:600;color:#40594d;line-height:1.35}
.bi-dashboard .bi-metric-card strong{font-size:clamp(1.35rem,2vw,2rem);font-weight:700;line-height:1.15;letter-spacing:-.035em;font-variant-numeric:tabular-nums;overflow-wrap:anywhere;max-width:100%;color:#153c2e}
.bi-dashboard .bi-metric-card small{font-size:.75rem;color:#52685b;line-height:1.4}
@media(max-width:1100px){.bi-dashboard .bi-metric-grid{grid-template-columns:repeat(6,minmax(0,1fr))}.bi-dashboard .bi-metric-card{grid-column:span 2}.bi-dashboard .bi-metric-card:nth-child(n+4){grid-column:span 3}}
@media(max-width:600px){.bi-dashboard .bi-metric-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.bi-dashboard .bi-metric-card,.bi-dashboard .bi-metric-card:nth-child(n+4){grid-column:span 1;padding:12px}.bi-dashboard .bi-metric-card:first-child{grid-column:1/-1}}

.bi-dashboard .bi-operations{container-type:inline-size}
.bi-dashboard .bi-operations-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px;flex-wrap:wrap}
.bi-dashboard .bi-operations-heading h2{margin:0;font-size:1.1rem}
.bi-dashboard .bi-operations-heading a{font-size:.85rem;font-weight:600;text-decoration:none;color:#245b40}
.bi-dashboard .bi-operations-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px}
.bi-dashboard .bi-operations-grid a.bi-operation{display:flex;flex-direction:column;align-items:flex-start;justify-content:center;gap:6px;min-width:0;padding:12px 14px;border:1px solid #dce2d9;border-radius:9px;background:#f8faf7;color:#153c2e;text-decoration:none;transition:background-color .15s,border-color .15s}
.bi-dashboard .bi-operations-grid a.bi-operation>span{font-size:.82rem;font-weight:600;line-height:1.35}
.bi-dashboard .bi-operations-grid a.bi-operation strong{font-size:1.65rem;line-height:1.1;font-variant-numeric:tabular-nums;color:inherit}
.bi-dashboard .bi-operations-grid a.bi-operation small{font-size:.75rem;color:#52685b;line-height:1.4}
.bi-dashboard .bi-operations-grid a.bi-operation:hover{background:#edf3ed;border-color:#9fb5a5;text-decoration:none}
.bi-dashboard .bi-operations-grid a.bi-operation:hover small{text-decoration:underline}
.bi-dashboard .bi-operations-grid a.bi-operation-urgent{background:#fff3ee;border-color:#e6b9aa;color:#923b32}
.bi-dashboard .bi-operations-grid a.bi-operation-urgent small{color:#923b32}
.bi-dashboard .bi-operations-grid a.bi-operation-urgent:hover{background:#fbe8df;border-color:#c98b78;color:#923b32}
@container (max-width:900px){.bi-dashboard .bi-operations-grid{grid-template-columns:repeat(6,minmax(0,1fr))}.bi-dashboard .bi-operations-grid a.bi-operation{grid-column:span 2}.bi-dashboard .bi-operations-grid a.bi-operation:nth-child(n+4){grid-column:span 3}}
@container (max-width:480px){.bi-dashboard .bi-operations-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.bi-dashboard .bi-operations-grid a.bi-operation,.bi-dashboard .bi-operations-grid a.bi-operation:nth-child(n+4){grid-column:span 1}.bi-dashboard .bi-operations-grid a.bi-operation:last-child{grid-column:1/-1}}
</style>
<script src="/assets/vendor/chart.umd.min.js"></script><script>
const monthlyChart = new Chart(document.getElementById('monthly'),{type:'line',data:{labels:<?=json_encode(array_map(static fn ($month) => (new DateTimeImmutable($month.'-01'))->format('M Y'), array_keys($series)))?>,datasets:[{label:'Bookings',data:<?=json_encode(array_values($series))?>,borderColor:'#245b40',backgroundColor:'#dce9df',tension:.2,pointRadius:2,pointHoverRadius:5,fill:true}]},options:{maintainAspectRatio:false,interaction:{mode:'index',intersect:false},plugins:{legend:{display:false}},scales:{x:{grid:{display:false},ticks:{maxTicksLimit:8}},y:{beginAtZero:true,ticks:{precision:0}}}}});
new Chart(document.getElementById('statuses'),{type:'doughnut',data:{labels:['Reserved','Active','Completed','Cancelled'],datasets:[{data:<?=json_encode(array_map('intval',[$summary['confirmed_bookings'],$summary['active_rentals'],$summary['completed_rentals'],$summary['cancelled_rentals']]))?>,backgroundColor:['#8ba99a','#c58a38','#244737','#aaa89c'],borderWidth:2}]},options:{maintainAspectRatio:false,cutout:'68%',plugins:{legend:{position:'bottom',labels:{boxWidth:10,usePointStyle:true,padding:12}}}}});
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
