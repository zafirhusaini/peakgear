<main class="page-wrap"><h1>Equipment condition</h1>
<p>Damaged stock is the current balance. Damage and repairs recorded are cumulative units across all adjustments.</p>
<form class="filters">
<label>Equipment<input class="form-control" name="q" maxlength="150" value="<?=esc(queryValue('q'))?>"></label>
<label><input name="damaged" type="checkbox" value="1" <?=queryValue('damaged')==='1'?'checked':''?>> Damaged stock only</label>
<button class="btn btn-green">Filter</button></form>
<section class="panel"><?=view('includes/table',['columns'=>['name','total_stock','damaged_stock','company_hold_stock','damage_recorded','repairs_recorded'],'rows'=>$rows,'link'=>'/management/equipment/'])?></section>
<?=view('includes/pages',compact('page','pages'))?></main>
