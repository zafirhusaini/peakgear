<main class="page-wrap operations-page danger-page">
<header class="admin-heading"><div><span class="rental-eyebrow">SYSTEM ADMINISTRATION</span><h1>Danger Zone</h1><p>Review and permanently remove selected eligible records.</p></div></header>
<section class="panel danger-panel dz-policy mb-3" aria-labelledby="deletion-policy">
<div class="dz-policy-heading">
<div class="dz-policy-icon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="M12 8v4m0 4h.01"/></svg></div>
<div><h2 id="deletion-policy" class="h5">Deletion policy</h2><p>Only selected, eligible records can be deleted. <strong>This action cannot be undone.</strong></p></div>
</div>
<ul class="dz-policy-list" role="list">
<li><svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m10 8 4 4-4 4"/></svg><span>Collected equipment must be returned and inspected before linked records can be deleted.</span></li>
<li><svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m10 8 4 4-4 4"/></svg><span>Only simulated payments and refunds may be removed in simulated payment mode. Real payment records remain protected.</span></li>
<li><svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m10 8 4 4-4 4"/></svg><span>Completed bookings must be deleted together with their payment history.</span></li>
<li><svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m10 8 4 4-4 4"/></svg><span>Outside simulated payment mode, only cancelled bookings without protected dependencies may be deleted.</span></li>
<li><svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m10 8 4 4-4 4"/></svg><span>Hikers and equipment with linked history, and all stock adjustment records, are protected.</span></li>
<li><svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m10 8 4 4-4 4"/></svg><span>Review linked rental items, simulated payments and refunds before confirming booking deletion.</span></li>
<li><svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m10 8 4 4-4 4"/></svg><span>Administrator password verification and typed confirmation are required. All deletions are audited.</span></li>
</ul>
</section>
<section class="panel danger-panel">
<form method="get" class="danger-search">
<div class="danger-field"><label for="danger-category">Data category</label><select id="danger-category" name="scope" class="form-select">
<?php foreach ($categories as $key=>$label): ?><option value="<?=esc($key)?>" <?=$scope===$key?'selected':''?>><?=esc($label)?></option><?php endforeach ?>
</select></div>
<div class="danger-field"><label for="danger-eligibility">Deletion eligibility</label><select class="form-select" id="danger-eligibility" name="eligibility"><?php foreach ([''=>'All records','eligible'=>'Eligible','protected'=>'Protected'] as $value=>$label): ?><option value="<?=esc($value)?>" <?=$eligibility===$value?'selected':''?>><?=esc($label)?></option><?php endforeach ?></select></div><div class="danger-field danger-query"><label for="danger-search">Search records</label><input id="danger-search" class="form-control" name="q" maxlength="150" placeholder="Search records" value="<?=esc($q)?>"></div><button class="btn btn-outline-green">Search</button>
</form>
<div class="dz-summary"><div><small>Total records</small><strong><?=number_format($total)?></strong></div><div><small>Eligible for deletion</small><strong><?=number_format($eligibleCount)?></strong></div><div><small>Protected records</small><strong><?=number_format($total-$eligibleCount)?></strong></div></div>
<form method="post" action="/management/danger-zone/preview" id="danger-selection">
<?=csrf_field()?><input type="hidden" name="scope" value="<?=esc($scope)?>">
<div class="danger-toolbar"><span><?=intval($count)?> of <?=intval($total)?> records · <span id="danger-count" aria-live="polite">0 selected</span></span><div class="danger-buttons"><button type="button" class="btn btn-outline-green" id="danger-clear" disabled>Clear selection</button><button class="btn btn-danger" id="danger-review" name="mode" value="selected" type="submit" disabled>Delete Selected</button></div></div>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th><input type="checkbox" id="danger-all" aria-label="Select eligible records on this page" title="Select eligible records on this page"></th><?=sortableHeading("Record","label")?><?=sortableHeading("Details","detail")?><th scope="col">Eligibility</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><input type="checkbox" name="selected[]" <?=$row['eligible']?'':'disabled'?> value="<?=esc($row['id'])?>" aria-label="Select <?=esc($row['label'])?>"></td><td><?=esc($row['label'])?></td><td><?=esc($row['detail'])?></td><td><?php if ($row['eligible']): ?><span class="dz-eligible">Eligible</span><?php else: ?><span class="dz-protected">Protected</span><small class="d-block muted"><?=esc($row['reason'])?></small><?php endif ?></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="4" class="text-center muted py-4">No records found.</td></tr><?php endif ?>
</tbody></table></div></form>
<?=view('includes/pages',['pages'=>max(1,(int)ceil($count/25)),'page'=>$page,'count'=>$count])?>
</section>


<?php if ($review): ?>
<dialog id="danger-confirm" class="danger-dialog" aria-labelledby="danger-title"><form method="post" action="/management/danger-zone/delete">
<?=csrf_field()?><input type="hidden" name="token" value="<?=esc($review['token'])?>">
<h2 id="danger-title">Confirm selected deletion</h2><p><?=count($review['ids'])?> selected records, including linked dependencies where applicable.</p><p><?=array_sum(array_map('count',$review['plan']))?> database records will be permanently removed.</p>
<ul><?php foreach ($review['plan'] as $table=>$ids): ?><li><?=esc(ucwords(str_replace('_',' ',$table)))?>: <?=count($ids)?></li><?php endforeach ?></ul>
<p class="muted"><?=esc(match($review['scope']){'equipment'=>'Only equipment without linked rental or adjustment history may be deleted.','hikers'=>'Only hikers without linked history may be deleted.','collections','returns','inspections','lines'=>'Entire associated bookings and all their rental lines will be removed.','payments'=>'Related refunds will also be removed. Bookings remain, and their payment status may become unpaid.','adjustments'=>'Adjustment history will be removed; current stock quantities remain unchanged.',default=>'Associated rental lines, simulated payments and refunds will also be removed.'})?></p>
<?php if (isset($review['plan']['rentals'])): ?><p class="muted">Uncollected reservations will be released. Collected rentals must be returned first. Retained stock damage and hold quantities remain unchanged.</p><?php endif ?>
<p class="muted">This cannot be undone. Confirmation expires in five minutes.</p>
<label>Administrator password<input class="form-control" type="password" name="password" autocomplete="current-password" maxlength="72" required></label>
<label>Type DELETE to confirm<input class="form-control" name="confirm" autocomplete="off" pattern="DELETE" required></label>
<div class="danger-dialog-actions"><a id="danger-cancel" class="btn btn-outline-green" href="<?=esc(base_url('management/danger-zone').'?'.http_build_query(['dismiss'=>'1','scope'=>$scope]))?>">Cancel</a><button class="btn btn-danger">Permanently delete</button></div>
</form></dialog>
<?php endif ?>
<style>
.danger-page .dz-policy{padding:20px 24px;border-left:3px solid #b77938}
.danger-page .dz-policy-heading{display:flex;align-items:flex-start;gap:12px;margin-bottom:16px}
.danger-page .dz-policy-icon{display:grid;place-items:center;width:40px;height:40px;flex:0 0 40px;border-radius:9px;background:#fbf2e6;color:#945a20}
.danger-page .dz-policy-heading h2{margin:0 0 4px;font-size:1.15rem}
.danger-page .dz-policy-heading p{margin:0;color:#52685b;font-size:.9rem;line-height:1.5}
.danger-page .dz-policy-heading strong{color:#945a20;font-weight:600}
@media(max-width:850px){
.danger-page .dz-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:16px 0}
.danger-page .dz-summary>div{background:#f5f7f3;border:1px solid #dce2d9;border-radius:9px;padding:12px 16px;display:grid;gap:4px}
.danger-page .dz-summary strong{font-size:1.6rem;color:#153c2e;font-variant-numeric:tabular-nums}
.danger-page .dz-eligible{color:#245b40;font-weight:600}.danger-page .dz-protected{color:#52685b;font-weight:600}
@media(max-width:600px){.danger-page .dz-summary{gap:6px}.danger-page .dz-summary>div{padding:8px}}
.danger-page .dz-policy-list{list-style:none;margin:0;padding:12px 0 0;border-top:1px solid #e1e6de;display:grid;gap:8px}
.danger-page .dz-policy-list li{display:flex;align-items:flex-start;gap:10px;font-size:.88rem;line-height:1.5;color:#345347}
.danger-page .dz-policy-list svg{flex:0 0 17px;margin-top:2px;color:#945a20}
</style></main>
<script>
(()=>{
const form=document.getElementById('danger-selection'),all=document.getElementById('danger-all'),boxes=[...form.querySelectorAll('[name="selected[]"]:not(:disabled)')],button=document.getElementById('danger-review'),clear=document.getElementById('danger-clear'),category=document.getElementById('danger-category');
const key='peakgear:danger:selection',scope=form.elements.scope.value;
const eligibleIds=<?=json_encode($eligibleIds??[],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>,eligibleSet=new Set(eligibleIds);
const filter=<?=json_encode([$q,$eligibility],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>.join('\u001f');
let selected=new Set();
try {
 const saved=JSON.parse(sessionStorage.getItem(key)||'null');
 if(saved?.scope===scope && saved.filter===filter && Array.isArray(saved.ids)) selected=new Set(saved.ids.filter(id=>typeof id==='string' && eligibleSet.has(id)));
}catch(e){}
function persist(){try{sessionStorage.setItem(key,JSON.stringify({scope,filter,ids:[...selected]}))}catch(e){}}
function update(){
 form.querySelectorAll('[name="selected[]"]:disabled').forEach(x=>selected.delete(x.value));
 boxes.forEach(x=>x.checked=selected.has(x.value));
 const matching=boxes.filter(x=>selected.has(x.value)).length;
 document.getElementById('danger-count').textContent=selected.size+' selected across pages';
 button.disabled=!selected.size||selected.size>5000;clear.disabled=!selected.size;
 all.disabled=!boxes.length;all.checked=!!boxes.length&&matching===boxes.length;all.indeterminate=matching>0&&matching<boxes.length;
 persist();
}
all.addEventListener('change',()=>{for(const box of boxes){if(all.checked)selected.add(box.value);else selected.delete(box.value)}update()});
boxes.forEach(x=>x.addEventListener('change',()=>{x.checked?selected.add(x.value):selected.delete(x.value);update()}));
clear.addEventListener('click',()=>{selected.clear();update()});
category.addEventListener('change',()=>{selected.clear();persist();document.getElementById('danger-search').value='';category.form.submit()});
form.addEventListener('submit',event=>{
 if(event.submitter?.value!=='selected')return;
 if(!selected.size||selected.size>5000){event.preventDefault();return}
 form.querySelectorAll('[name="selected[]"]').forEach(x=>x.disabled=true);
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
