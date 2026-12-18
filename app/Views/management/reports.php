<?php $labels=['rentals'=>'Rental report','inventory'=>'Inventory report','adjustments'=>'Stock adjustment report']; ?>
<main class="page-wrap operations-page report-page"><header class="admin-heading"><div><h1>Reports</h1><p>View and download rental and inventory records.</p></div></header>
<form data-report-type="<?=esc($type)?>" data-custom="<?=$period==='custom'?'true':'false'?>" class="filters report-filter-panel" method="get" action="<?=esc(base_url('management/reports'))?>" data-manual-filters id="report-filters">
<label class="report-type">Report type<select class="form-select" name="type"><?php foreach($labels as $key=>$name): ?><option value="<?=$key?>" <?=$type===$key?'selected':''?>><?=esc($name)?></option><?php endforeach ?></select></label>
<label class="report-search">Search<input class="form-control" name="q" maxlength="150" placeholder="<?=esc($type==='adjustments'?'Equipment, item code or reason':'Search records')?>" value="<?=esc(queryValue('q')??'')?>"></label>
<label data-report-period <?=$type==='inventory'?'hidden':''?>>Reporting period<select class="form-select" name="period" <?=$type==='inventory'?'disabled':''?>><?php foreach($periods as $key=>$label): ?><option value="<?=esc($key)?>" <?=$period===$key?'selected':''?>><?=esc($label)?></option><?php endforeach ?></select></label>
<label data-report-action <?=$type!=='adjustments'?'hidden':''?>>Adjustment<select name="action" class="form-select" <?=$type!=='adjustments'?'disabled':''?>><option value="">All adjustments</option><?php foreach(\App\Controllers\Gear::TYPES as $action): ?><option value="<?=esc($action)?>" <?=queryValue('action')===$action?'selected':''?>><?=esc(['stock_in'=>'Stock in','stock_out'=>'Stock out','company_hold'=>'Place on hold','company_release'=>'Release from hold','damaged'=>'Damage recorded','repaired'=>'Repair recorded'][$action]??$action)?></option><?php endforeach ?></select></label>
<label data-report-sort <?=$type!=='adjustments'?'hidden':''?>>Sort by<select class="form-select" name="sort" <?=$type!=='adjustments'?'disabled':''?>><?php foreach(['newest'=>'Newest first','oldest'=>'Oldest first','equipment_az'=>'Equipment (A–Z)','quantity_high'=>'Quantity (high to low)','quantity_low'=>'Quantity (low to high)','adjustment_type'=>'Adjustment type'] as $key=>$label): ?><option value="<?=esc($key)?>" <?=($params['sort']??'newest')===$key?'selected':''?>><?=esc($label)?></option><?php endforeach ?></select></label>
<?php foreach(['from'=>'Start date','until'=>'End date'] as $k=>$label): ?><label data-report-date <?=$type==='inventory'||$period!=='custom'?'hidden':''?>><?=$label?><input type="date" class="form-control" name="<?=$k?>" aria-describedby="report-date-error" <?=$type==='inventory'||$period!=='custom'?'disabled':'required'?> value="<?=esc($period==='custom'?($k==='from'?$from:$until):'')?>"></label><?php endforeach ?>
<button class="btn btn-green" type="submit">Apply filters</button><a class="btn btn-outline-green" href="<?=esc(base_url('management/reports'))?>">Reset filters</a>
<p class="admin-date-error text-danger" id="report-date-error" aria-live="polite" <?=$error?'':'hidden'?>><?=esc($error)?></p></form>
<section class="panel admin-results"><div class="admin-heading"><div><h2><?=esc($labels[$type])?></h2><p class="admin-note"><?=esc($summary)?></p></div><?php if($count && !$error): ?><div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-green" href="<?=esc(base_url('management/reports/pdf').'?'.http_build_query($params))?>"><i class="bi bi-download" aria-hidden="true"></i> Download PDF</a></div><?php endif ?></div>
<?=view('includes/table',compact('columns','rows'))?></section><?=view('includes/pages',compact('pages','page'))?></main>
<script>(()=>{const f=document.getElementById('report-filters'),t=f.elements.type,p=f.elements.period,a=f.elements.from,b=f.elements.until,m=document.getElementById('report-date-error');function sync(){const inventory=t.value==='inventory',custom=!inventory&&p.value==='custom';for(const l of f.querySelectorAll('[data-report-date],[data-report-action],[data-report-period],[data-report-sort]')){const hide=l.hasAttribute('data-report-date')?!custom:l.hasAttribute('data-report-period')?inventory:t.value!=='adjustments';l.hidden=hide;l.querySelector('input,select').disabled=hide;}a.required=b.required=custom;b.min=custom?a.value:'';const e=custom&&(!a.value||!b.value)?'Select both start and end dates.':custom&&b.value<a.value?'End date must be on or after the start date.':'';b.setCustomValidity(e);b.classList.toggle('report-invalid',!!e);b.setAttribute('aria-invalid',String(!!e));m.textContent=e;m.hidden=!e;f.dataset.reportType=t.value;f.dataset.custom=String(custom);return !e;}t.addEventListener('change',()=>{p.value='all';a.value=b.value='';f.elements.action.value='';f.elements.sort.value='newest';f.elements.q.value='';sync();f.requestSubmit();});p.addEventListener('change',()=>{if(p.value!=='custom')a.value=b.value='';sync();});f.addEventListener('change',sync);f.addEventListener('input',sync);f.addEventListener('submit',e=>{if(!sync()||!f.checkValidity()){e.preventDefault();f.reportValidity();}});sync();})();</script>

<style>
.layout .report-page>.report-filter-panel{display:grid;grid-template-columns:minmax(180px,1.3fr) minmax(150px,1fr) repeat(2,minmax(125px,1fr)) auto auto;align-items:end;gap:12px}
.layout .report-page>.report-filter-panel[data-report-type="inventory"]{grid-template-columns:repeat(2,minmax(150px,1fr)) auto auto}
.layout .report-page>.report-filter-panel[data-report-type="adjustments"]{grid-template-columns:minmax(180px,1.3fr) minmax(150px,1fr) repeat(2,minmax(125px,1fr)) minmax(150px,1fr) auto auto}
.report-filter-panel label{min-width:0;margin:0}
.report-filter-panel label[hidden],.report-filter-panel p[hidden]{display:none!important}
.report-filter-panel label input,.report-filter-panel label select{width:100%;margin-top:6px}
.report-filter-panel .btn{white-space:nowrap}
.report-filter-panel .admin-date-error{grid-column:1/-1;margin:0;font-size:13px}
.report-filter-panel .report-invalid{border-color:#a32232!important}
@media(max-width:1450px){.layout .report-page>.report-filter-panel[data-report-type="adjustments"]{grid-template-columns:repeat(3,minmax(0,1fr)) auto auto}}
@media(max-width:1200px){.layout .report-page>.report-filter-panel:not([data-report-type="inventory"]){grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:900px){.layout .report-page>.report-filter-panel[data-report-type="inventory"]{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:550px){.layout .report-page>.report-filter-panel[data-report-type]{grid-template-columns:1fr}}
.layout .report-page>.report-filter-panel:not([data-report-type="inventory"]){grid-template-columns:repeat(3,minmax(0,1fr)) auto auto}
@media(max-width:1200px){.layout .report-page>.report-filter-panel:not([data-report-type="inventory"]){grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:550px){.layout .report-page>.report-filter-panel[data-report-type]{grid-template-columns:1fr}}

/* Stock adjustment filters: stable rows, no unused date columns. */
.layout .report-page>.report-filter-panel[data-report-type="adjustments"]{grid-template-columns:repeat(6,minmax(0,1fr));gap:12px;align-items:end}
.report-filter-panel[data-report-type="adjustments"] .report-type,.report-filter-panel[data-report-type="adjustments"] .report-search,.report-filter-panel[data-report-type="adjustments"] [data-report-period]{grid-column:span 2}
.report-filter-panel[data-report-type="adjustments"] [data-report-action],.report-filter-panel[data-report-type="adjustments"] [data-report-sort]{grid-column:span 2}
.report-filter-panel[data-report-type="adjustments"] [data-report-date]{grid-column:span 3}
.report-filter-panel[data-report-type="adjustments"] .btn{grid-column:span 1;min-width:0;white-space:normal}
.report-filter-panel[data-report-type="adjustments"][data-custom="true"] button{grid-column:5}
@media(max-width:1100px){.layout .report-page>.report-filter-panel[data-report-type="adjustments"]{grid-template-columns:repeat(2,minmax(0,1fr))}.report-filter-panel[data-report-type="adjustments"] label:not([hidden]),.report-filter-panel[data-report-type="adjustments"][data-custom="true"] button{grid-column:auto}.report-filter-panel[data-report-type="adjustments"] [data-report-sort]{grid-column:1/-1}}
@media(max-width:550px){.layout .report-page>.report-filter-panel[data-report-type="adjustments"]{grid-template-columns:1fr}}
</style>
