<main class="page-wrap">
<section class="panel mx-auto" style="max-width:48rem">
<h1>Review your booking</h1>
<p>Pickup <?=esc($start)?> · Return <?=esc($end)?> · <?=$days?> billing day(s)</p>
<?php foreach($rows as $row): ?><div class="d-flex justify-content-between border-top py-3 gap-3"><div><strong><?=esc($row['item']['name'])?></strong><br><?=$row['quantity']?> × <?= rm_currency($row['item']['daily_rate']) ?> / day</div><strong><?= rm_currency($row['subtotal']) ?></strong></div><?php endforeach ?>
<p class="h4 border-top pt-3">Total <?= rm_currency($total) ?></p>
<p>Availability is checked again when you confirm your booking.</p>
<form method="post" action="/checkout/confirm">
<?=csrf_field()?><input type="hidden" name="pickup" value="<?=esc($start)?>"><input type="hidden" name="due" value="<?=esc($end)?>">
<?php foreach($rows as $row): $id=(int)$row['item']['id']; ?><input type="hidden" name="selected[]" value="<?=$id?>"><input type="hidden" name="quantities[<?=$id?>]" value="<?=$row['quantity']?>"><?php endforeach ?>
<button class="btn btn-green">Confirm rental booking</button> <a class="btn btn-outline-green" href="/cart">Back to cart</a>
</form></section></main>
