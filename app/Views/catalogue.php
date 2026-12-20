<main class="page-wrap catalogue-page">
<header class="catalogue-heading"><span class="eyebrow">Plan your trip</span><h1>Equipment catalogue</h1><p>Choose your gear and rental dates to check availability for your next adventure.</p></header>
<button class="btn btn-outline-green mobile-filter" type="button" aria-controls="filters" aria-expanded="true">Filters &amp; dates <i class="bi bi-sliders"></i></button>
<form id="filters" class="panel filters catalogue-filters" data-dates>
<div class="catalogue-filter-heading"><h2><i class="bi bi-sliders" aria-hidden="true"></i> Find your gear</h2><span>Filters update automatically</span></div><label>Category<select class="form-select" name="category"><option value="">All categories</option>
<?php foreach (\App\Controllers\Shop::CATEGORIES as $cat): ?><option <?=queryValue('category')===$cat?'selected':''?>><?=esc($cat)?></option><?php endforeach ?>
</select></label>
<?=view('includes/dates',compact('start','end'))?>
<details class="catalogue-more" <?=queryValue('min')!=='' || queryValue('max')!==''?'open':''?>><summary><i class="bi bi-sliders" aria-hidden="true"></i> More filters</summary><div class="catalogue-prices">
<?php foreach (['min','max'] as $field): ?>
<label><?=$field==='min'?'Minimum price (RM/day)':'Maximum price (RM/day)'?><input type="number" min="0" step=".01" max="99999999.99" class="form-control" name="<?=$field?>" value="<?=esc(queryValue($field))?>"></label>
<?php endforeach ?>
</div></details>
<div class="catalogue-reset"><a href="/equipment?pickup=<?=date('Y-m-d')?>&amp;due=<?=date('Y-m-d')?>"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Reset filters</a><button class="btn btn-green" type="submit">Apply filters</button></div>
</form>
<div class="catalogue-result-bar"><div class="catalogue-result-info"><h2><?=$count?> <?=$count===1?'item':'items'?> found</h2><p><i class="bi bi-calendar3" aria-hidden="true"></i> <?=esc(date('d M Y',strtotime($start)))?> – <?=esc(date('d M Y',strtotime($end)))?> <span class="catalogue-duration"><?=$days?> billable <?=$days===1?'day':'days'?></span></p></div><label>Sort by<select form="filters" class="form-select" name="sort">
<?php foreach ([''=>'Name','low'=>'Lowest price','high'=>'Highest price'] as $key=>$name): ?>
<option value="<?=$key?>" <?=queryValue('sort')===$key?'selected':''?>><?=$name?></option><?php endforeach ?>
</select></label>
</div>
<div class="chips">
<?php foreach (['category'=>'Category','min'=>'Min RM','max'=>'Max RM','sort'=>'Order'] as $key=>$label):
if (queryValue($key)==='') continue;
$params=service('request')->getGet();
unset($params[$key],$params['page'],$params['q']); ?>
<a href="/equipment?<?=esc(http_build_query($params))?>" aria-label="Remove <?=esc($label)?>"><?=esc($label.' · '.queryValue($key))?> ×</a>
<?php endforeach ?></div>
<?php if (!$items): ?><section class="catalogue-empty"><span class="catalogue-empty-icon"><i class="bi bi-backpack" aria-hidden="true"></i></span><h2>No equipment found</h2><p>Try another category or adjust your price filters to find suitable gear.</p><a class="btn btn-green" href="/equipment">Browse all equipment</a></section><?php endif ?>
<?=view('includes/cards',compact('items'))?>
<?=view('includes/pages',compact('pages','page'))?>
</main>
