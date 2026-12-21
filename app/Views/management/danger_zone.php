<main class="page-wrap operations-page danger-page">
<header class="admin-heading"><div><span class="rental-eyebrow">SYSTEM ADMINISTRATION</span><h1>Danger Zone</h1><p>Manage permanent record removal and operational cleanup.</p></div></header>
<section class="panel danger-panel">
<form method="get" class="danger-search">
<div class="danger-field"><label for="danger-category">Data category</label><select id="danger-category" name="scope" class="form-select">
<?php foreach ($categories as $key=>$label): ?><option value="<?=esc($key)?>" <?=$scope===$key?'selected':''?>><?=esc($label)?></option><?php endforeach ?>
</select></div>
<div class="danger-field danger-query"><label for="danger-search">Search records</label><input id="danger-search" class="form-control" name="q" maxlength="150" placeholder="Search records" value="<?=esc($q)?>"></div><button class="btn btn-outline-green">Search</button>
</form>
<form method="post" action="/management/danger-zone/preview" id="danger-selection">
<?=csrf_field()?><input type="hidden" name="scope" value="<?=esc($scope)?>">
<div class="danger-toolbar"><span><?=intval($count)?> of <?=intval($total)?> records · <span id="danger-count" aria-live="polite">0 selected</span></span><div class="danger-buttons"><button type="button" class="btn btn-outline-green" id="danger-clear" disabled>Clear selection</button><button class="btn btn-outline-danger" name="mode" value="clear" <?=$total===0?'disabled':''?>>Clear Category</button><button class="btn btn-danger" id="danger-review" name="mode" value="selected" type="submit" disabled>Delete Selected</button></div></div>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th><input type="checkbox" id="danger-all" aria-label="Select all on this page"></th><th>Record</th><th>Details</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><input type="checkbox" name="selected[]" value="<?=esc($row['id'])?>" aria-label="Select <?=esc($row['label'])?>"></td><td><?=esc($row['label'])?></td><td><?=esc($row['detail'])?></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="3" class="text-center muted py-4">No records found.</td></tr><?php endif ?>
</tbody></table></div></form>
<?=view('includes/pages',['pages'=>max(1,(int)ceil($count/25)),'page'=>$page,'count'=>$count])?>
</section>
<section class="panel danger-panel mt-3" aria-labelledby="deletion-policy">
<h2 id="deletion-policy" class="h5">Deletion policy</h2>
<p class="muted mb-2">Permanent deletion is intended for controlled maintenance, not routine rental operations.</p>
<ul class="mb-0">
<li>Collected equipment must be returned and inspected before linked records can be deleted.</li>
<li>Simulated payment mode permits demonstration cleanup, including linked payments and refunds. Real payment records remain protected.</li>
<li>Delete completed bookings with their payment history rather than removing their payments separately.</li>
<li>Outside simulated payment mode, only cancelled bookings without protected dependencies can be removed; stock adjustment history and full reset are protected.</li>
</ul>
</section>
<div class="danger-reset"><form method="post" action="/management/danger-zone/preview"><?=csrf_field()?><input type="hidden" name="scope" value="reset"><button class="btn btn-outline-danger" name="mode" value="reset">Reset All Data</button></form></div>
<?php if ($review): ?>
<dialog id="danger-confirm" class="danger-dialog" aria-labelledby="danger-title"><form method="post" action="/management/danger-zone/delete">
<?=csrf_field()?><input type="hidden" name="token" value="<?=esc($review['token'])?>">
<h2 id="danger-title"><?=esc(match($review['mode']??'selected'){'clear'=>'Confirm category deletion','reset'=>'Confirm full reset',default=>'Confirm selected deletion'})?></h2><?php if (($review['mode']??'selected')==='selected'): ?><p><?=count($review['ids'])?> selected records, including linked dependencies where applicable.</p><?php endif ?><p><?=array_sum(array_map('count',$review['plan']))?> database records will be permanently removed.</p>
<ul><?php foreach ($review['plan'] as $table=>$ids): ?><li><?=esc(ucwords(str_replace('_',' ',$table)))?>: <?=count($ids)?></li><?php endforeach ?></ul>
<p class="muted"><?=esc(match($review['scope']){'reset'=>'All operational data will be removed, including equipment and hikers. Available only in simulated payment mode and after all collected rentals are returned. Administrator accounts, configuration and deletion audit logs remain.','equipment'=>'Entire linked bookings, including other equipment lines, and stock adjustment history will be removed.','hikers'=>'Linked bookings and rental lines will also be removed.','collections','returns','inspections','lines'=>'Entire associated bookings and all their rental lines will be removed.','payments'=>'Related refunds will also be removed. Bookings remain, and their payment status may become unpaid.','adjustments'=>'Adjustment history will be removed; current stock quantities remain unchanged.',default=>'Associated rental lines, simulated payments and refunds will also be removed.'})?></p>
<?php if (isset($review['plan']['rentals'])): ?><p class="muted">Uncollected reservations will be released. Collected rentals must be returned first. Retained stock damage and hold quantities remain unchanged.</p><?php endif ?>
<p class="muted">This cannot be undone. Confirmation expires in five minutes.</p>
<label>Administrator password<input class="form-control" type="password" name="password" autocomplete="current-password" maxlength="72" required></label>
<label>Type DELETE to confirm<input class="form-control" name="confirm" autocomplete="off" pattern="DELETE" required></label>
<div class="danger-dialog-actions"><a id="danger-cancel" class="btn btn-outline-green" href="<?=esc(base_url('management/danger-zone').'?'.http_build_query(['dismiss'=>'1','scope'=>$scope]))?>">Cancel</a><button class="btn btn-danger">Permanently delete</button></div>
</form></dialog>
<?php endif ?>
</main>
<script>
(()=>{
const form=document.getElementById('danger-selection'),all=document.getElementById('danger-all'),boxes=[...form.querySelectorAll('[name="selected[]"]')],button=document.getElementById('danger-review'),clear=document.getElementById('danger-clear'),category=document.getElementById('danger-category');
const key='peakgear:danger:selection',scope=form.elements.scope.value;
let selected=new Set();
try {
 const saved=JSON.parse(sessionStorage.getItem(key)||'null');
 if(saved?.scope===scope && Array.isArray(saved.ids)) selected=new Set(saved.ids.filter(id=>typeof id==='string' && /^[1-9][0-9]{0,17}$/.test(id)));
}catch(e){}
function persist(){try{sessionStorage.setItem(key,JSON.stringify({scope,ids:[...selected]}))}catch(e){}}
function update(){
 boxes.forEach(x=>x.checked=selected.has(x.value));
 const visible=boxes.filter(x=>x.checked).length;
 document.getElementById('danger-count').textContent=selected.size+' selected across pages';
 button.disabled=!selected.size||selected.size>5000;clear.disabled=!selected.size;
 all.disabled=!boxes.length;all.checked=!!boxes.length&&visible===boxes.length;all.indeterminate=visible>0&&visible<boxes.length;
 persist();
}
all.addEventListener('change',()=>{boxes.forEach(x=>all.checked?selected.add(x.value):selected.delete(x.value));update()});
boxes.forEach(x=>x.addEventListener('change',()=>{x.checked?selected.add(x.value):selected.delete(x.value);update()}));
clear.addEventListener('click',()=>{selected.clear();update()});
category.addEventListener('change',()=>{selected.clear();persist();document.getElementById('danger-search').value='';category.form.submit()});
form.addEventListener('submit',event=>{
 if(event.submitter?.value!=='selected')return;
 if(!selected.size||selected.size>5000){event.preventDefault();return}
 boxes.forEach(x=>x.disabled=true);
 for(const id of selected){const input=document.createElement('input');input.type='hidden';input.name='selected[]';input.value=id;form.append(input)}
});
const dialog=document.getElementById('danger-confirm');
if(dialog){
 dialog.querySelector('form').addEventListener('submit',()=>{try{sessionStorage.removeItem(key)}catch(e){}});
 dialog.addEventListener('cancel',event=>{event.preventDefault();window.location.assign(document.getElementById('danger-cancel').href)});
 dialog.showModal();
}
update();
window.addEventListener('pageshow',event=>{if(event.persisted)location.reload()});
})();
</script>
