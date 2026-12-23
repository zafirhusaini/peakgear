<main class="page-wrap">
<a class="detail-back" href="/equipment?<?=esc(session('catalogue')??'')?>">← Back to equipment</a>
<div class="gear-detail">
<div class="gear-image"><img src="<?=esc(base_url(equipment_image($item)))?>" alt="<?=esc($item['name'])?>">
</div>
<section class="gear-info"><span class="eyebrow"><?=esc($item['category'])?></span>
<h1><?=esc($item['name'])?></h1><p><?=esc($item['description']??'')?></p>
<p class="gear-price"><strong><?=rm_currency($item['daily_rate'])?></strong> / day</p>
<form method="post" action="/equipment/<?=intval($item['id'])?>" class="filters gear-options" data-dates data-estimate="<?=str_replace('.','',$item['daily_rate'])?>">
<?=csrf_field()?>
<?=view('includes/dates',compact('start','end'))?>
<label>Quantity<input type="number" min="1" max="999999999" value="<?=max(1,(int)queryValue('quantity'))?>" required name="quantity" class="form-control"></label>
<button class="btn btn-outline-green">Check availability</button>
<p class="w-100" data-stock><?=$available?> available for these dates · <?=(int)$item['total_stock']?> total units</p>
<output class="h4 w-100" aria-live="polite"></output>
<?php if (session('role')==='hiker'): ?>
<button class="btn btn-green" type="submit" name="action" value="add" formaction="/cart/<?=intval($item['id'])?>" data-add>Add to cart</button>
<?php elseif (!session('uid')): ?><button class="btn btn-green" name="action" value="login">Log in to add to cart</button><?php endif ?>
<small role="status"></small></form>
<p class="gear-dates">One day minimum. Dates apply to your whole cart.</p></section></div>
<?php if ($related): ?><h2>Similar gear</h2><?=view('includes/cards',['items'=>$related])?><?php endif ?>
</main>
