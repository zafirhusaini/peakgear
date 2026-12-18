<?php $labels=['rentals'=>'Rental report','inventory'=>'Inventory report','adjustments'=>'Stock adjustment report']; $params=['type'=>$type,'q'=>queryValue('q')]; if($type!=='inventory'){foreach(['from','until'] as $k)$params[$k]=queryValue($k);} if($type==='adjustments')$params['action']=queryValue('action'); ?>
<main class="page-wrap operations-page report-page"><header class="admin-heading"><div><h1>Reports</h1><p>View and download rental and inventory records.</p></div></header>
<form class="filters report-filter-panel" method="get" action="<?=esc(base_url('management/reports'))?>" data-manual-filters id="report-filters">
<label class="report-type">Report type<select class="form-select" name="type"><?php foreach($labels as $key=>$name): ?><option value="<?=$key?>" <?=$type===$key?'selected':''?>><?=esc($name)?></option><?php endforeach ?></select></label>
<label class="report-search">Search<input class="form-control" name="q" maxlength="150" placeholder="Search records" value="<?=esc(queryValue('q')??'')?>"></label>
<?php foreach(['from'=>'Start date','until'=>'End date'] as $k=>$label): ?><label data-report-date <?=$type==='inventory'?'hidden':''?>><?=$label?><input type="date" class="form-control" name="<?=$k?>" aria-describedby="report-date-error" <?=$type==='inventory'?'disabled':''?> value="<?=esc(queryValue($k)??'')?>"></label><?php endforeach ?>
<label data-report-action <?=$type!=='adjustments'?'hidden':''?>>Adjustment<select name="action" class="form-select" <?=$type!=='adjustments'?'disabled':''?>><option value="">All adjustments</option><?php foreach(\App\Controllers\Gear::TYPES as $action): ?><option value="<?=esc($action)?>" <?=queryValue('action')===$action?'selected':''?>><?=esc(ucfirst(str_replace('_',' ',$action)))?></option><?php endforeach ?></select></label>
<div class="report-actions"><button class="btn btn-green" type="submit">Apply filters</button><a class="btn btn-outline-green" href="<?=esc(base_url('management/reports'))?>">Reset</a></div>
<p class="admin-date-error text-danger" id="report-date-error" aria-live="polite" hidden></p></form>
<section class="panel admin-results"><div class="admin-heading"><div><h2><?=esc($labels[$type])?></h2><p class="admin-note"><?=esc($summary)?></p></div><?php if($rows): ?><a class="btn btn-outline-green" href="<?=esc(base_url('management/reports/pdf').'?'.http_build_query($params))?>"><i class="bi bi-download" aria-hidden="true"></i> Download PDF</a><?php endif ?></div>
<?=view('includes/table',compact('columns','rows'))?></section><?=view('includes/pages',compact('pages','page'))?></main>
<script>(()=>{const f=document.getElementById('report-filters'),t=f.elements.type,a=f.elements.from,b=f.elements.until,m=document.getElementById('report-date-error');function sync(){for(const l of f.querySelectorAll('[data-report-date],[data-report-action]')){const hide=l.hasAttribute('data-report-date')?t.value==='inventory':t.value!=='adjustments';l.hidden=hide;l.querySelector('input,select').disabled=hide;}b.min=a.disabled?'':a.value;const e=!b.disabled&&a.value&&b.value&&b.value<a.value?'End date must be on or after the start date.':'';b.setCustomValidity(e);b.classList.toggle('report-invalid',!!e);b.setAttribute('aria-invalid',e?'true':'false');m.textContent=e;m.hidden=!e;}f.addEventListener('change',sync);f.addEventListener('input',sync);f.addEventListener('submit',e=>{sync();if(!f.checkValidity()){e.preventDefault();f.reportValidity();}});sync();})();</script>

<style>
.layout .report-page .report-filter-panel{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 16px;align-items:end;padding:20px}
.report-filter-panel label{display:block;min-width:0;margin:0;font-size:14px;font-weight:600}
.report-filter-panel label[hidden],.report-filter-panel p[hidden]{display:none!important}
.report-filter-panel label input,.report-filter-panel label select{width:100%;margin-top:6px}
.report-filter-panel .report-actions{grid-column:1/-1;display:flex;justify-content:flex-end;gap:10px;align-items:center;border-top:1px solid #e1e5df;padding-top:14px}
.report-filter-panel .report-actions .btn{min-height:44px;white-space:nowrap}
.report-filter-panel .admin-date-error{grid-column:1/-1;grid-row:auto;margin:0;font-size:13px}
.report-filter-panel .report-invalid{border-color:#a32232!important}
@media(min-width:1200px){.layout .report-page .report-filter-panel{grid-template-columns:repeat(4,minmax(0,1fr))}.report-filter-panel .report-type,.report-filter-panel .report-search{grid-column:span 2}.report-filter-panel [data-report-date]{grid-column:span 1}.report-filter-panel [data-report-action]{grid-column:span 2}}
@media(max-width:600px){.layout .report-page .report-filter-panel{grid-template-columns:1fr;padding:14px}.report-filter-panel .report-actions .btn{flex:1}}
</style>
