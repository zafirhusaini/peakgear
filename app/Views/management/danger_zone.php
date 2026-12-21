<main class="page-wrap operations-page danger-page">
<header class="admin-heading"><div><span class="rental-eyebrow">SYSTEM ADMINISTRATION</span><h1>Danger Zone</h1><p>Manage permanent record removal and operational cleanup.</p></div></header>
<div class="danger-note"><i class="bi bi-shield-exclamation" aria-hidden="true"></i><div><strong>Permanent changes</strong><p>Back up your database before deleting records. Active rentals and linked records can be deleted. Administrator accounts remain protected.</p></div></div>
<section class="panel danger-panel">
<header><h2>Record management</h2><p>Select records to review before deletion.</p></header>
<nav class="rental-tabs" aria-label="Record category">
<?php foreach (['bookings'=>'Bookings','inspections'=>'Collection & inspection','hikers'=>'Hiker accounts','equipment'=>'Inventory'] as $key=>$label): ?>
<a class="rental-tab <?=$scope===$key?'is-active':''?>" href="?scope=<?=$key?>" <?=$scope===$key?'aria-current="page"':''?>><?=esc($label)?></a>
<?php endforeach ?>
</nav>
<p class="muted"><?=esc(match($scope){'inspections'=>'Inspection and collection data belong to the booking. Deleting here removes the entire booking and its line items.','hikers'=>'Deleting a hiker also removes their linked bookings and rental line items.','equipment'=>'Deleting equipment also removes entire linked bookings (including other equipment on those bookings) and its stock adjustment history.',default=>'All booking statuses can be deleted. Related rental line items are deleted together.'})?></p>
<form method="get" class="danger-search"><input type="hidden" name="scope" value="<?=esc($scope)?>"><label class="visually-hidden" for="danger-search">Search records</label><input id="danger-search" class="form-control" name="q" maxlength="150" placeholder="Search reference, name or status" value="<?=esc($q)?>"><button class="btn btn-outline-green">Search</button><a class="btn btn-outline-green" href="?scope=<?=esc($scope)?>">Reset</a></form>
<form method="post" action="/management/danger-zone/preview" id="danger-selection">
<?=csrf_field()?><input type="hidden" name="scope" value="<?=esc($scope)?>">
<div class="danger-toolbar"><span><?=intval($count)?> records · <span id="danger-count" aria-live="polite">0 selected</span></span><button class="btn btn-outline-danger" id="danger-review" type="submit" disabled>Review deletion</button></div>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th><input type="checkbox" id="danger-all" aria-label="Select all on this page"></th><th>Record</th><th>Details</th></tr></thead><tbody>
<?php foreach ($rows as $row): ?><tr><td><input type="checkbox" name="selected[]" value="<?=esc($row['id'])?>" aria-label="Select <?=esc($row['label'])?>"></td><td><?=esc($row['label'])?></td><td><?=esc($row['detail'])?></td></tr><?php endforeach ?>
<?php if (!$rows): ?><tr><td colspan="3" class="text-center muted py-4">No records found.</td></tr><?php endif ?>
</tbody></table></div></form>
<div class="danger-pagination"><?php if ($page>1): ?><a href="?<?=esc(http_build_query(['scope'=>$scope,'q'=>$q,'page'=>$page-1]))?>">Previous</a><?php endif ?><span>Page <?=intval($page)?> of <?=max(1,(int)ceil($count/25))?></span><?php if ($page*25<$count): ?><a href="?<?=esc(http_build_query(['scope'=>$scope,'q'=>$q,'page'=>$page+1]))?>">Next</a><?php endif ?></div>
</section>
<section class="panel danger-panel"><header><h2>Payments & transactions</h2><p>PeakGear currently records booking values, not payment transactions. No financial records are available for deletion.</p></header></section>
<section class="panel danger-panel"><header><h2>Operational cleanup</h2><p>Review affected records before applying a batch operation.</p></header>
<?php foreach (['demo'=>['Clear demonstration bookings','Remove all PGDEMO bookings and their line items, including active rentals.','Review demo cleanup'],'reset'=>['Reset operational data','Remove all bookings, hiker accounts, equipment and stock adjustment history. Administrator accounts and system configuration remain intact.','Review reset']] as $key=>[$label,$description,$button]): ?>
<div class="danger-action"><div><h3><?=esc($label)?></h3><p><?=esc($description)?></p></div><form method="post" action="/management/danger-zone/preview"><?=csrf_field()?><input type="hidden" name="scope" value="<?=$key?>"><button class="btn btn-outline-danger"><?=esc($button)?></button></form></div>
<?php endforeach ?></section>
<?php if ($review): ?>
<dialog id="danger-confirm" class="danger-dialog" aria-labelledby="danger-title"><form method="post" action="/management/danger-zone/delete">
<?=csrf_field()?><input type="hidden" name="token" value="<?=esc($review['token'])?>">
<h2 id="danger-title">Confirm permanent deletion</h2><p><?=array_sum(array_map('count',$review['plan']))?> database records will be permanently removed.</p>
<ul><?php foreach ($review['plan'] as $table=>$ids): ?><li><?=esc(ucwords(str_replace('_',' ',$table)))?>: <?=count($ids)?></li><?php endforeach ?></ul>
<p class="muted">This cannot be undone. Deleting active rentals releases their reservations; verify physical equipment has been recovered first. Existing damage and hold quantities on retained equipment are unchanged. The selection expires in five minutes.</p>
<label>Administrator password<input class="form-control" type="password" name="password" autocomplete="current-password" maxlength="72" required></label>
<label>Type DELETE to confirm<input class="form-control" name="confirm" autocomplete="off" pattern="DELETE" required></label>
<div class="danger-dialog-actions"><a class="btn btn-outline-green" href="/management/danger-zone">Cancel</a><button class="btn btn-danger">Permanently delete</button></div>
</form></dialog>
<?php endif ?>
</main>
<script>
(()=>{const form=document.getElementById('danger-selection'),all=document.getElementById('danger-all'),boxes=[...form.querySelectorAll('[name="selected[]"]')],button=document.getElementById('danger-review');function update(){const n=boxes.filter(x=>x.checked).length;document.getElementById('danger-count').textContent=n+' selected';button.disabled=!n;all.checked=!!n&&n===boxes.length;all.indeterminate=n>0&&n<boxes.length;}all.addEventListener('change',()=>{boxes.forEach(x=>x.checked=all.checked);update()});boxes.forEach(x=>x.addEventListener('change',update));update();const dialog=document.getElementById('danger-confirm');if(dialog)dialog.showModal();})();
</script>
