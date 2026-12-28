<main class="page-wrap dashboard bi-dashboard">
<div class="dash-heading"><div><h1>Dashboard</h1><p>Business overview · <?=date('D, j M Y')?></p></div><a href="/management/reports" class="btn btn-outline-green">View reports →</a></div>
<form id="dashboard-filters" class="panel dash-section" method="get">
<div class="bi-filter-grid" data-period="<?=esc($period)?>">
<label>Period<select class="form-select" name="period"><?php foreach(['all'=>'All time','year'=>'Year','month'=>'Month'] as $k=>$v): ?><option value="<?=$k?>" <?=$period===$k?'selected':''?>><?=$v?></option><?php endforeach ?></select></label>
<label data-period-year <?=$period==='all'?'hidden':''?>>Year<select class="form-select" name="year" <?=$period==='all'?'disabled':''?>><?php foreach($years?:[date('Y')] as $y): ?><option value="<?=esc($y)?>" <?=(string)$y===$year?'selected':''?>><?=esc($y)?></option><?php endforeach ?></select></label>
<label data-period-month <?=$period!=='month'?'hidden':''?>>Month<select class="form-select" name="month" <?=$period!=='month'?'disabled':''?>><?php for($m=1;$m<=12;$m++): $v=sprintf('%02d',$m); ?><option value="<?=$v?>" <?=$v===($month?:date('m'))?'selected':''?>><?=date('F',mktime(0,0,0,$m,1,2024))?></option><?php endfor ?></select></label>
<label>Category<select class="form-select" name="category"><option value="">All categories</option><?php foreach($categories as $cat): ?><option <?= $cat===$category?'selected':''?>><?=esc($cat)?></option><?php endforeach ?></select></label>
<label>Rental status<select class="form-select" name="status"><option value="">All statuses</option><?php foreach(['confirmed'=>'Confirmed','picked_up'=>'Collected','returned'=>'Returned','cancelled'=>'Cancelled'] as $k=>$v): ?><option value="<?=$k?>" <?=$k===$status?'selected':''?>><?=esc($v)?></option><?php endforeach ?></select></label>
<div class="bi-filter-actions"><button class="btn btn-green">Apply filters</button><a class="btn btn-outline-green" href="<?=esc(base_url('management'))?>">Reset</a></div></div>
<p class="chart-context mt-2 mb-0">Performance by pickup date · Category matches whole bookings containing selected equipment.</p>
<?php if($error): ?><p class="text-danger"><?=esc($error)?></p><?php endif ?>
<span id="dashboard-feedback" role="status"></span></form>
<div id="dashboard-performance">
<h2 class="dash-title">Business performance</h2>
<div class="bi-metric-grid bi-performance-grid">
<?php foreach(['revenue'=>'Net revenue','bookings'=>'Total bookings','completed'=>'Completed rentals','average_value'=>'Average booking value'] as $k=>$label): ?>
<div class="bi-metric-card"><span><?=esc($label)?></span><strong><?=in_array($k,['revenue','average_value'],true)?rm_currency($performance[$k]):number_format((int)$performance[$k])?></strong><small>Selected period</small></div><?php endforeach ?></div>
<div class="dash-analytics"><section class="panel dash-section"><h2>Booking trends</h2><p class="chart-context">Bookings by pickup date</p><div class="chart-box"><canvas id="monthly"></canvas></div></section><section class="panel dash-section"><h2>Rental status distribution</h2><p class="chart-context">Matching bookings</p><div class="chart-box"><canvas id="statuses"></canvas></div></section></div>
<div class="dash-analytics"><section class="panel dash-section"><h2>Revenue trends</h2><p class="chart-context">Net payments by rental pickup date</p><div class="chart-box"><canvas id="revenue"></canvas></div></section><section class="panel dash-section"><h2>Most booked equipment</h2><p class="chart-context">Top 5 · excluding cancellations</p><div class="chart-box"><canvas id="top-gear"></canvas></div></section></div>
<script type="application/json" id="performance-data"><?=json_encode(['labels'=>array_keys($series),'bookings'=>array_values($series),'revenue'=>array_values($revenueSeries),'statuses'=>array_values($statusCounts),'gear'=>array_column($top,'name'),'units'=>array_map('intval',array_column($top,'units'))],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?></script></div>
<h2 class="dash-title">Current operations</h2>
<div class="bi-metric-grid">
<?php foreach (['confirmed_bookings'=>['Open reservations','Includes missed collections'],'active_rentals'=>['Active rentals','Includes overdue rentals'],'available_equipment_units'=>['Available units','Available today'],'total_equipment_types'=>['Equipment types','Active catalogue']] as $key=>[$label,$context]): ?>
<div class="bi-metric-card"><span><?=esc($label)?></span><strong><?=number_format((int)$summary[$key])?></strong><small><?=esc($context)?></small></div>
<?php endforeach ?></div>
<?php $today=date('Y-m-d');
$queues=['pickups'=>'tab=upcoming&status=awaiting&date='.$today,'returns_today'=>'tab=ongoing&status=collected&due='.$today,'overdue'=>'tab=ongoing&status=overdue','missed'=>'tab=upcoming&status=missed']; ?>
<section class="panel dash-section bi-operations"><div class="bi-operations-heading"><h2>Operational priorities</h2><a href="/management/collections">Open work queue <span aria-hidden="true">→</span></a></div><div class="bi-operations-grid">
<?php foreach (['overdue'=>'Overdue rentals','missed'=>'Missed collections','pickups'=>"Today's pickups",'returns_today'=>"Today's returns",'upcoming'=>'Next 7 days'] as $key=>$label): $urgent=in_array($key,['overdue','missed'],true)&&(int)($operations[$key]??0)>0; ?>
<a class="bi-operation <?=$urgent?'bi-operation-urgent':''?>" href="<?=$key==='upcoming'?'/management/rentals?status=confirmed&amp;from='.date('Y-m-d',strtotime('tomorrow')).'&amp;until='.date('Y-m-d',strtotime('+7 days')):'/management/collections?'.esc($queues[$key])?>"><span><?=esc($label)?></span><strong><?=number_format((int)($operations[$key]??0))?></strong><small><?=$urgent?'Needs attention':'View bookings'?> <span aria-hidden="true">→</span></small></a>
<?php endforeach ?></div></section>
<h2 class="dash-title">Inventory overview</h2><div class="dash-inventory"><section class="panel dash-section"><h2>Inventory summary</h2><p class="chart-context">Current stock · categories may overlap</p><?php foreach (['total_equipment_units'=>'Total units','available_equipment_units'=>'Available units','rented'=>'Rented units','company_held_units'=>'Company-held units','damaged_equipment_units'=>'Damaged units'] as $key=>$label): ?><div class="dash-row"><span><?=esc($label)?></span><strong><?=intval($key==='rented'?$rented:$summary[$key])?></strong></div><?php endforeach ?><?php $percent = $summary['total_equipment_units'] ? min(100, round(100*$summary['available_equipment_units']/$summary['total_equipment_units'])) : 0; ?><label for="stock-progress">Equipment availability · <?=$percent?>%</label><progress id="stock-progress" max="100" value="<?=$percent?>"></progress></section></div>
<section class="panel dash-section"><div class="dash-heading"><h2>Recent rentals</h2><a href="/management/rentals">View all rentals →</a></div><?=view('includes/table',['rows'=>$recent,'columns'=>['rental_code','customer_name','pickup_date','return_due_date','total_amount','status','payment_status'],'showCollection'=>true,'link'=>'/management/rentals/','dashboardFormatting'=>true])?></section>
<?php if ($shortages): ?><section class="panel"><h2 class="h5">Reservations above usable stock</h2>
<?=view('includes/table',['rows'=>array_slice($shortages,0,25),'columns'=>['day','name','usable','reserved'],'link'=>null])?>
<?php if (count($shortages)>25): ?><p>Showing the earliest 25 shortages.</p><?php endif ?>
<a href="/management/calendar">Check the availability calendar →</a></section><?php endif ?>
<style>
.bi-dashboard .bi-filter-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr)) auto;gap:12px;align-items:end}.bi-filter-grid label{min-width:0;font-size:.85rem}.bi-filter-grid label[hidden]{display:none!important}.bi-dashboard .bi-filter-grid{grid-template-columns:repeat(3,minmax(0,1fr)) auto}.bi-dashboard .bi-filter-grid[data-period="year"]{grid-template-columns:repeat(4,minmax(0,1fr)) auto}.bi-dashboard .bi-filter-grid[data-period="month"]{grid-template-columns:repeat(5,minmax(0,1fr)) auto}.bi-filter-actions{display:flex;gap:8px;align-items:center}.bi-filter-actions .btn{white-space:nowrap;min-width:0;min-height:42px;padding:9px 14px}@media(max-width:1200px){.bi-dashboard .bi-filter-grid,.bi-dashboard .bi-filter-grid[data-period]{grid-template-columns:repeat(3,minmax(0,1fr))}.bi-filter-actions{justify-content:flex-end;grid-column:1/-1}}@media(max-width:600px){.bi-dashboard .bi-filter-grid,.bi-dashboard .bi-filter-grid[data-period]{grid-template-columns:repeat(2,minmax(0,1fr))}}.bi-filter-grid .form-control,.bi-filter-grid .form-select{margin-top:5px}.bi-dashboard .dash-inventory{grid-template-columns:1fr!important}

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
.bi-dashboard .bi-metric-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));width:100%;gap:12px;margin:0 0 16px;container-type:inline-size}
.bi-dashboard .bi-metric-card{display:flex;flex-direction:column;align-items:flex-start;justify-content:flex-start;min-width:0;gap:7px;padding:16px 18px;background:#fff;border:1px solid #dce2d9;border-radius:12px;color:#153c2e;box-sizing:border-box}
.bi-dashboard .bi-metric-card span{font-size:.85rem;font-weight:600;color:#40594d;line-height:1.35}
.bi-dashboard .bi-metric-card strong{font-size:clamp(1.35rem,2vw,2rem);font-weight:700;line-height:1.15;letter-spacing:-.035em;font-variant-numeric:tabular-nums;overflow-wrap:anywhere;max-width:100%;color:#153c2e}
.bi-dashboard .bi-metric-card small{font-size:.75rem;color:#52685b;line-height:1.4}
@media(max-width:1100px){.bi-dashboard .bi-metric-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.bi-dashboard .bi-metric-grid{gap:8px}.bi-dashboard .bi-metric-card{padding:12px}}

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
(()=>{const form=document.getElementById('dashboard-filters'),feedback=document.getElementById('dashboard-feedback');let charts=[],request;
function render(){charts.forEach(c=>c.destroy());const d=JSON.parse(document.getElementById('performance-data').textContent);const opts={maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}};
const make=(id,type,labels,data,color,options)=>new Chart(document.getElementById(id),{type,data:{labels,datasets:[{data,backgroundColor:color,borderColor:typeof color==='string'?color:undefined,tension:.2}]},options});
charts=[make('monthly','bar',d.labels,d.bookings,'#8ba99a',opts),make('revenue','line',d.labels,d.revenue,'#245b40',opts),make('statuses','doughnut',['Confirmed','Collected','Returned','Cancelled'],d.statuses,['#8ba99a','#c59a4e','#245b40','#b76d60'],{maintainAspectRatio:false,cutout:'65%',plugins:{legend:{position:'bottom'}}}),make('top-gear','bar',d.gear,d.units,'#587c68',{maintainAspectRatio:false,indexAxis:'y',plugins:{legend:{display:false}},scales:{x:{beginAtZero:true}}})];}
render();function syncPeriod(){const p=form.elements.period.value;form.querySelector('.bi-filter-grid').dataset.period=p;for(const [key,show] of [['year',p!=='all'],['month',p==='month']]){form.querySelector('[data-period-'+key+']').hidden=!show;form.elements[key].disabled=!show;}}form.elements.period.addEventListener('change',syncPeriod);syncPeriod();
form.addEventListener('submit',async e=>{e.preventDefault();if(request)request.abort();const current=new AbortController();request=current;const url=new URL(location.href);url.search=new URLSearchParams(new FormData(form)).toString();feedback.textContent='Updating…';try{const res=await fetch(url,{signal:current.signal,credentials:'same-origin'});if(!res.ok)throw Error();const doc=new DOMParser().parseFromString(await res.text(),'text/html');const next=doc.getElementById('dashboard-performance');if(!next)throw Error();charts.forEach(c=>c.destroy());charts=[];document.getElementById('dashboard-performance').replaceWith(next);render();history.replaceState(null,'',url);feedback.textContent=doc.querySelector('#dashboard-filters .text-danger')?.textContent||'';}catch(err){if(!current.signal.aborted)feedback.textContent='Unable to update. Please try again.';}});
})();
</script></main>