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
<div class="danger-toolbar"><span><?=intval($count)?> of <?=intval($total)?> records · <span id="danger-count" aria-live="polite">0 selected</span></span><div class="danger-buttons"><button class="btn btn-outline-danger" name="mode" value="clear" <?=$total===0?'disabled':''?>>Clear Category</button><button class="btn btn-danger" id="danger-review" name="mode" value="selected" type="submit" disabled>Delete Selected</button></div></div>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th><input type="checkbox" id="danger-all" aria-label="Select all on this page"></th><th>Record</th><th>Details</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><input type="checkbox" name="selected[]" value="<?=esc($row['id'])?>" aria-label="Select <?=esc($row['label'])?>"></td><td><?=esc($row['label'])?></td><td><?=esc($row['detail'])?></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="3" class="text-center muted py-4">No records found.</td></tr><?php endif ?>
</tbody></table></div></form>
<div class="danger-pagination"><?php if ($page>1): ?><a href="?<?=esc(http_build_query(['scope'=>$scope,'q'=>$q,'page'=>$page-1]))?>">Previous</a><?php endif ?><span>Page <?=intval($page)?> of <?=max(1,(int)ceil($count/25))?></span><?php if ($page*25<$count): ?><a href="?<?=esc(http_build_query(['scope'=>$scope,'q'=>$q,'page'=>$page+1]))?>">Next</a><?php endif ?></div>
</section>
<p class="muted">Bookings with payment history and their linked hikers and equipment are protected. Deletions or resets that include them are blocked.</p>
<div class="danger-reset"><form method="post" action="/management/danger-zone/preview"><?=csrf_field()?><input type="hidden" name="scope" value="reset"><button class="btn btn-outline-danger" name="mode" value="reset">Reset All Data</button></form></div>
<?php if ($review): ?>
<dialog id="danger-confirm" class="danger-dialog" aria-labelledby="danger-title"><form method="post" action="/management/danger-zone/delete">
<?=csrf_field()?><input type="hidden" name="token" value="<?=esc($review['token'])?>">
<h2 id="danger-title"><?=esc(match($review['mode']??'selected'){'clear'=>'Confirm category deletion','reset'=>'Confirm full reset',default=>'Confirm selected deletion'})?></h2><p><?=array_sum(array_map('count',$review['plan']))?> database records will be permanently removed.</p>
<ul><?php foreach ($review['plan'] as $table=>$ids): ?><li><?=esc(ucwords(str_replace('_',' ',$table)))?>: <?=count($ids)?></li><?php endforeach ?></ul>
<p class="muted"><?=esc(match($review['scope']){'reset'=>'All operational data will be removed. Administrator accounts, configuration and deletion audit logs remain.','equipment'=>'Entire linked bookings, including other equipment lines, and stock adjustment history will be removed.','hikers'=>'Linked bookings and rental lines will also be removed.','collections','returns','inspections','lines'=>'Entire associated bookings and all their rental lines will be removed.','adjustments'=>'Adjustment history will be removed; current stock quantities remain unchanged.',default=>'Associated rental lines will also be removed.'})?></p>
<?php if (isset($review['plan']['rentals'])): ?><p class="muted">Active reservations will be released. Verify physical equipment recovery first. Retained stock damage and hold quantities remain unchanged.</p><?php endif ?>
<p class="muted">This cannot be undone. Confirmation expires in five minutes.</p>
<label>Administrator password<input class="form-control" type="password" name="password" autocomplete="current-password" maxlength="72" required></label>
<label>Type DELETE to confirm<input class="form-control" name="confirm" autocomplete="off" pattern="DELETE" required></label>
<div class="danger-dialog-actions"><a id="danger-cancel" class="btn btn-outline-green" href="<?=esc(base_url('management/danger-zone').'?'.http_build_query(['dismiss'=>'1','scope'=>$scope]))?>">Cancel</a><button class="btn btn-danger">Permanently delete</button></div>
</form></dialog>
<?php endif ?>
</main>
<script>
(()=>{const form=document.getElementById('danger-selection'),all=document.getElementById('danger-all'),boxes=[...form.querySelectorAll('[name="selected[]"]')],button=document.getElementById('danger-review');function update(){const n=boxes.filter(x=>x.checked).length;document.getElementById('danger-count').textContent=n+' selected';button.disabled=!n;all.checked=!!n&&n===boxes.length;all.indeterminate=n>0&&n<boxes.length;}all.addEventListener('change',()=>{boxes.forEach(x=>x.checked=all.checked);update()});boxes.forEach(x=>x.addEventListener('change',update));update();const category=document.getElementById('danger-category');category.addEventListener('change',()=>{document.getElementById('danger-search').value='';category.form.submit()});const dialog=document.getElementById('danger-confirm');if(dialog){dialog.addEventListener('cancel',event=>{event.preventDefault();window.location.assign(document.getElementById('danger-cancel').href)});dialog.showModal();}})();
</script>
