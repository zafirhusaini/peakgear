<main class="page-wrap operations-page danger-page">
<header class="admin-heading"><div><span class="rental-eyebrow">SYSTEM ADMINISTRATION</span><h1>Danger Zone</h1><p>Review and permanently remove selected eligible records.</p></div></header>
<section class="panel danger-panel dz-policy mb-3" aria-labelledby="deletion-policy">
<h2 id="deletion-policy" class="h5"><span class="dz-policy-symbol"><svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11z"/><path d="M12 8v4m0 4h.01"/></svg></span>Deletion policy</h2>
<p class="dz-policy-warning">Only selected, eligible records can be deleted. <strong>This action cannot be undone.</strong></p>
<details class="dz-policy-details">
<summary><svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg><span class="dz-policy-view">View deletion policy</span><span class="dz-policy-hide">Hide deletion policy</span></summary>
<div class="dz-policy-content">
<section><h3><span class="dz-policy-symbol"><svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18m-13 5 2 2 4-4"/></svg></span>Bookings</h3><p>Collected equipment must be returned and inspected before linked records can be deleted. Outside simulated payment mode, only cancelled bookings without protected dependencies may be deleted.</p></section>
<section><h3><span class="dz-policy-symbol"><svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/></svg></span>Payments and refunds</h3><p>Only simulated payments and refunds may be removed in simulated payment mode. Real payment records remain protected. Completed bookings must be deleted together with their payment history.</p></section>
<section><h3><span class="dz-policy-symbol"><svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4m-4 4v2"/></svg></span>Protected records</h3><p>Hikers and equipment with linked history, and all stock adjustment records, are protected.</p></section>
<section><h3><span class="dz-policy-symbol"><svg aria-hidden="true" focusable="false" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 3H5v18h14V3h-4"/><rect x="9" y="2" width="6" height="4" rx="1"/><path d="m8 13 3 3 5-6"/></svg></span>Verification and review</h3><p>Review linked rental items, simulated payments and refunds before confirming booking deletion. Administrator password verification and typed confirmation are required. All deletions are audited.</p></section>
</div>
</details>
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
<div class="table-responsive"><table class="table align-middle dz-record-table"><thead><tr><th scope="col" class="dz-select-col"><input type="checkbox" id="danger-all" aria-label="Select eligible records on this page" title="Select eligible records on this page"></th><?=sortableHeading("Record","label")?><?=sortableHeading("Details","detail")?><th scope="col" class="dz-eligibility-col">Eligibility</th><th scope="col" class="dz-action-col">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $row): $displayDetail=$scope==='bookings'?ucwords(str_replace('_',' ',$row['detail'])):$row['detail']; ?><tr><td><input type="checkbox" name="selected[]" <?=$row['eligible']?'':'disabled'?> value="<?=esc($row['id'])?>" aria-label="Select <?=esc($row['label'])?>"></td><td><?=esc($row['label'])?></td><td><?=esc($displayDetail)?></td><td><span class="dz-status-pill <?=$row['eligible']?'dz-eligible':'dz-protected'?>"><span aria-hidden="true" class="dz-status-dot"></span><?=$row['eligible']?'Eligible':'Protected'?></span></td><td class="dz-action-col"><button type="button" class="btn btn-outline-green dz-view" data-dz-view data-label="<?=esc($row['label'],'attr')?>" data-detail="<?=esc($displayDetail,'attr')?>" data-eligible="<?=$row['eligible']?'1':'0'?>" data-reason="<?=esc($row['reason'],'attr')?>" aria-haspopup="dialog" aria-label="View deletion eligibility for <?=esc($row['label'],'attr')?>"><svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg> View</button></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="5" class="text-center muted py-4">No records found.</td></tr><?php endif ?>
</tbody></table></div></form>
<?=view('includes/pages',['pages'=>max(1,(int)ceil($count/25)),'page'=>$page,'count'=>$count])?>
</section>


<dialog id="dz-eligibility-dialog" class="danger-dialog dz-eligibility-dialog" aria-labelledby="dz-eligibility-title">
<div class="dz-dialog-header"><h2 id="dz-eligibility-title">Deletion eligibility</h2><button type="button" class="dz-dialog-close" aria-label="Close eligibility details" data-dz-close autofocus>×</button></div>
<dl class="dz-record-info"><div><dt>Record</dt><dd id="dz-record-label"></dd></div><div><dt>Details</dt><dd id="dz-record-detail"></dd></div><div><dt>Status</dt><dd id="dz-record-status"></dd></div></dl>
<div class="dz-reason-panel"><h3 id="dz-reason-title"></h3><p id="dz-record-reason"></p></div>
<p class="dz-dialog-note" id="dz-record-note"></p>
<div class="danger-dialog-actions"><button type="button" class="btn btn-outline-green" data-dz-close>Close</button></div>
</dialog>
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
.danger-page .dz-policy{padding:16px 20px;border-left:3px solid #b77938}
.danger-page .dz-policy h2{margin:0 0 5px;font-size:1.05rem}
.danger-page .dz-policy-warning{margin:0;color:#52685b;font-size:.9rem;line-height:1.5}
.danger-page .dz-policy-warning strong{color:#875019;font-weight:600}
.danger-page .dz-policy-details{margin-top:8px}
.danger-page .dz-policy-details summary{display:inline-flex;align-items:center;min-height:32px;cursor:pointer;color:#245b40;font-size:.88rem;font-weight:600;text-decoration:underline;text-underline-offset:3px;list-style:none}
.danger-page .dz-policy-details summary::-webkit-details-marker{display:none}
.danger-page .dz-policy-details summary::marker{content:""}
.danger-page .dz-policy-details summary:focus-visible{outline:2px solid #245b40;outline-offset:3px;border-radius:3px}
.danger-page .dz-policy-hide,.danger-page .dz-policy-details[open] .dz-policy-view{display:none}
.danger-page .dz-policy-details[open] .dz-policy-hide{display:inline}
.danger-page .dz-policy-content{border-top:1px solid #e1e6de;margin-top:8px;padding-top:14px;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px 24px}
.danger-page .dz-policy-content h3{font-size:.9rem;font-weight:600;color:#153c2e;margin:0 0 4px}
.danger-page .dz-policy-content p{font-size:.88rem;line-height:1.55;color:#52685b;margin:0}
.danger-page .dz-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin:16px 0}
.danger-page .dz-summary>div{background:#f5f7f3;border:1px solid #dce2d9;border-radius:9px;padding:12px 16px;display:grid;gap:4px}
.danger-page .dz-summary strong{font-size:1.6rem;color:#153c2e;font-variant-numeric:tabular-nums}
.danger-page .dz-eligible{color:#245b40;font-weight:600}.danger-page .dz-protected{color:#52685b;font-weight:600}
@media(max-width:600px){.danger-page .dz-policy{padding:14px 16px}.danger-page .dz-policy-content{grid-template-columns:1fr;gap:12px}.danger-page .dz-summary{gap:6px}.danger-page .dz-summary>div{padding:8px}}
.danger-page .dz-policy h2,.danger-page .dz-policy-content h3{display:flex;align-items:center;gap:9px}
.danger-page .dz-policy-symbol{display:inline-flex;align-items:center;justify-content:center;flex:0 0 30px;width:30px;height:30px;border-radius:7px;background:#edf3ed;color:#245b40}
.danger-page .dz-policy h2 .dz-policy-symbol{background:#fbf2e6;color:#945a20}
.danger-page .dz-policy-details summary{gap:7px}
.danger-page .dz-policy-details summary svg{flex-shrink:0}
.danger-page .dz-policy-content section{min-width:0}
.danger-page .dz-policy-content h3{margin-bottom:7px}
.danger-page .dz-status-cell{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.danger-page .dz-view{display:inline-flex;align-items:center;gap:6px;font-size:.82rem;padding:5px 10px;white-space:nowrap}
.dz-eligibility-dialog{width:min(480px,calc(100% - 32px));max-height:calc(100dvh - 32px);overflow:auto;padding:24px;border:1px solid #dce2d9;border-radius:12px}
.dz-eligibility-dialog .dz-dialog-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px}
.dz-eligibility-dialog h2{font-size:1.2rem;margin:0;color:#153c2e}
.dz-dialog-close{border:0;background:transparent;color:#52685b;font-size:1.6rem;line-height:1;min-width:36px;min-height:36px;cursor:pointer}
.dz-record-info{display:grid;gap:10px;margin:0 0 16px}
.dz-record-info>div{display:grid;grid-template-columns:80px minmax(0,1fr);gap:12px}
.dz-record-info dt{font-size:.85rem;color:#52685b;font-weight:500}
.dz-record-info dd{margin:0;overflow-wrap:anywhere}
.dz-reason-panel{padding:14px;border:1px solid #dce2d9;border-radius:8px;background:#f5f7f3}
.dz-reason-panel h3{font-size:.95rem;margin:0 0 6px}
.dz-reason-panel p,.dz-dialog-note{font-size:.88rem;line-height:1.55;margin:0}
.dz-dialog-note{margin:12px 0;color:#52685b}
.dz-eligibility-dialog[data-protected="1"] .dz-reason-panel{background:#fbf2e6;border-color:#ead9c1}
.dz-eligibility-dialog button:focus-visible,.dz-view:focus-visible{outline:2px solid #245b40;outline-offset:3px}
.danger-page .dz-record-table{width:100%;min-width:620px}
.danger-page .dz-record-table th,.danger-page .dz-record-table td{vertical-align:middle;padding:10px 14px}
.danger-page .dz-record-table .dz-select-col{width:48px}
.danger-page .dz-record-table .dz-eligibility-col{width:22%}
.danger-page .dz-record-table .dz-action-col{width:112px;text-align:right;white-space:nowrap}
.danger-page .dz-record-table td:nth-child(2){font-weight:550;font-variant-numeric:tabular-nums}
.danger-page .dz-record-table tbody tr:hover{background:#f7f9f6}
.danger-page .dz-status-pill{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:4px 9px;font-size:.8rem;line-height:1.4;white-space:nowrap}
.danger-page .dz-status-pill.dz-eligible{background:#e8f3eb;color:#245b40}
.danger-page .dz-status-pill.dz-protected{background:#f0f1ee;color:#52685b}
.danger-page .dz-status-dot{width:6px;height:6px;border-radius:50%;background:currentColor}
.danger-page .dz-record-table .dz-view{min-height:34px;padding:5px 10px;font-weight:500}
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
const eligibilityDialog=document.getElementById('dz-eligibility-dialog');
let eligibilityTrigger=null;
const eligibleReasons={
 bookings:'This booking meets the current deletion eligibility rules: no active collection or protected payment dependency prevents deletion.',
 payments:'This simulated payment meets the current payment deletion rules.',
 hikers:'No rental or stock adjustment history covered by the current eligibility rules is linked to this hiker.',
 equipment:'No rental item or stock adjustment history is linked to this equipment.'
};
form.addEventListener('click',event=>{
 const trigger=event.target.closest('[data-dz-view]');
 if(!trigger)return;
 eligibilityTrigger=trigger;
 const eligible=trigger.dataset.eligible==='1';
 const put=(id,value)=>{document.getElementById(id).textContent=value};
 put('dz-record-label',trigger.dataset.label);
 put('dz-record-detail',trigger.dataset.detail);
 put('dz-record-status',eligible?'Eligible':'Protected');
 document.getElementById('dz-record-status').className=eligible?'dz-eligible':'dz-protected';
 put('dz-reason-title',eligible?'Why this record is eligible':'Why this record is protected');
 put('dz-record-reason',eligible?(eligibleReasons[scope]||'This record meets the current deletion eligibility rules.'):trigger.dataset.reason);
 put('dz-record-note',eligible?'You may select this record for deletion. Dependencies will be checked again during review and final confirmation.':'This record cannot be selected for deletion under the current policy.');
 eligibilityDialog.dataset.protected=eligible?'0':'1';
 eligibilityDialog.showModal();
});
eligibilityDialog.querySelectorAll('[data-dz-close]').forEach(control=>control.addEventListener('click',()=>eligibilityDialog.close()));
eligibilityDialog.addEventListener('close',()=>eligibilityTrigger?.focus());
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
