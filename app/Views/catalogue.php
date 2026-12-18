<main class="page-wrap">
<span class="eyebrow">Plan your trip</span><h1>Equipment catalogue</h1>
<button class="btn btn-outline-green mobile-filter" type="button" aria-controls="filters" aria-expanded="true">Filters &amp; dates <i class="bi bi-sliders"></i></button>
<form id="filters" class="panel filters catalogue-filters" data-dates>
<label>Search<input class="form-control" name="q" value="<?=esc(queryValue('q'))?>" placeholder="Tent, stove…"></label>
<label>Category<select class="form-select" name="category"><option value="">All categories</option>
<?php foreach (\App\Controllers\Shop::CATEGORIES as $cat): ?><option <?=queryValue('category')===$cat?'selected':''?>><?=esc($cat)?></option><?php endforeach ?>
</select></label>
<?=view('includes/dates',compact('start','end'))?>
<details class="catalogue-more" <?=queryValue('min')!=='' || queryValue('max')!==''?'open':''?>><summary><i class="bi bi-sliders" aria-hidden="true"></i> More filters</summary><div class="catalogue-prices">
<?php foreach (['min','max'] as $field): ?>
<label><?=ucfirst($field)?> RM/day<input type="number" min="0" step=".01" max="99999999.99" class="form-control" name="<?=$field?>" value="<?=esc(queryValue($field))?>"></label>
<?php endforeach ?>
</div></details>
<div class="catalogue-reset"><a href="/equipment?pickup=<?=date('Y-m-d')?>&amp;due=<?=date('Y-m-d')?>"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Reset</a><button class="btn btn-green" type="submit">Apply filters</button></div>
</form>
<div class="catalogue-result-bar"><p><?=$count?> results · <?=esc($start)?> to <?=esc($end)?> · <?=$days?> billable day(s)</p><label>Sort by<select form="filters" class="form-select" name="sort">
<?php foreach ([''=>'Name','low'=>'Lowest price','high'=>'Highest price'] as $key=>$name): ?>
<option value="<?=$key?>" <?=queryValue('sort')===$key?'selected':''?>><?=$name?></option><?php endforeach ?>
</select></label>
</div>
<div class="chips">
<?php foreach (['q'=>'Search','category'=>'Category','min'=>'Min RM','max'=>'Max RM','sort'=>'Order'] as $key=>$label):
if (queryValue($key)==='') continue;
$params=service('request')->getGet();
unset($params[$key],$params['page']); ?>
<a href="/equipment?<?=esc(http_build_query($params))?>" aria-label="Remove <?=esc($label)?>"><?=esc($label.' · '.queryValue($key))?> ×</a>
<?php endforeach ?></div>
<?php if (!$items): ?><h2>No gear matches these filters.</h2><a href="/equipment">Browse all equipment</a><?php endif ?>
<?=view('includes/cards',compact('items'))?>
<?=view('includes/pages',compact('pages','page'))?>
</main>
