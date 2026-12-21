<?php $returning = $r['status'] === 'picked_up';
$action = $returning ? 'return' : 'collect';
$prompt = $returning ? 'Confirm the full return and save the inspection for ' : 'Confirm handover of all equipment for ';
?>
<form id="verification" class="panel mt-4" method="post" action="<?=esc($base.'/'.$action.$context)?>"
      data-confirm="<?=esc($prompt.$r['rental_code'].' for '.$r['customer_name'].'?')?>">
    <?=csrf_field()?>
    <h2><?=$returning?'Return inspection':'Collection verification'?></h2>
    <p><strong><?=esc($r['customer_name'])?></strong> · <?=esc($r['rental_code'])?></p>
    <p class="muted"><?=$returning?'Check the quantity and condition of every item. Damaged units will be removed from available stock.':'Match the customer and booking reference, then check each item and quantity before handing over the full kit.'?></p>
    <?php foreach ($rows as $row):
        $id = (int)$row['equipment_id'];
        $qty = (int)$row['quantity'];
        $old = session('inspection')[$id] ?? [];
    ?>
    <div class="verify-line">
        <label class="kit-check">
            <input type="checkbox" required name="verified[<?=$id?>]" value="<?=$qty?>">
            <span><?=$qty?> × <?=esc($row['equipment_name'])?><small><?=esc($row['item_code'])?> · <?=$returning?'Received and inspected':'Quantity verified'?></small></span>
        </label>
        <?php if ($returning): ?>
        <label>Damaged units
            <input name="items[<?=$id?>][damaged_qty]" type="number" class="form-control" min="0" max="<?=$qty?>" value="<?=esc($old['damaged_qty']??'0')?>" required>
        </label>
        <label>Inspection notes
            <input class="form-control" maxlength="1000" value="<?=esc($old['notes']??'')?>" name="items[<?=$id?>][notes]" placeholder="Condition or damage observed">
        </label>
        <?php endif ?>
    </div>
    <?php endforeach ?>
    <button class="btn btn-green mt-3"><?=$returning?'Record return':'Record collection'?></button>
</form>
