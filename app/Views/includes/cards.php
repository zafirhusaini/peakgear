<div class="products">
<?php foreach ($items as $item): ?>
<article class="gear-card-body">
<a class="product" href="/equipment/<?=intval($item['id'])?>">
<img loading="lazy" src="<?=esc(base_url(equipment_image($item)))?>" alt="">
<small><?=esc($item['category'])?></small>
<h3><?=esc($item['name'])?></h3></a>
<span><strong><?=rm_currency($item['daily_rate'])?></strong> / day</span>
<?php if (isset($item['available'])): ?><div class="stock"><?=$item['available']?> available for your dates</div><?php endif ?>
<div class="card-actions d-grid gap-2 mt-3">
<a class="btn btn-outline-green" href="/equipment/<?=intval($item['id'])?>">View Details</a>
<?php if (isset($item['available']) && !$item['available']): ?>
<?php if (session('role') === 'hiker' || !session('uid')): ?>
<button type="button" class="btn btn-green" disabled>Unavailable for your dates</button>
<?php endif ?>
<?php elseif (session('role') === 'hiker'): ?>
<form class="d-grid gap-1" data-cart-add method="post" action="/cart/<?= intval($item['id']) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <input type="hidden" name="quantity" value="1">
    <button class="btn btn-green"><i class="bi bi-bag-plus" aria-hidden="true"></i> Add to Cart</button>
    <small class="d-block" role="status"></small>
</form>
<?php elseif (!session('uid')): ?>
<a class="btn btn-green" href="/login?item=<?= intval($item['id']) ?>">Add to Cart</a>
<?php endif ?>
</div></article>
<?php endforeach ?></div>
