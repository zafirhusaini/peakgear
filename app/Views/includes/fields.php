<?php
$definitions = [
 'fullname'=>['Full name','text','name'], 'email'=>['Email address','email','email'],
 'phone'=>['Phone number','tel','tel'], 'emergency'=>['Emergency contact number','tel','off'],
 'current'=>['Current password','password','current-password'],
 'password'=>[$login?'Password':'New password','password',$login?'current-password':'new-password'],
 'confirm'=>['Confirm password','password','new-password'],
];
$values=(session('safe')??[])+($values??[]);
$errors=$errors??session()->getFlashdata('errors')??[];
foreach ($fields as $key):
    [$label,$type,$autocomplete]=$definitions[$key];
?>
<div>
<label for="<?=$key?>"><?=$label?></label>
<div class="input-group">
<input class="form-control" id="<?=$key?>" name="<?=$key?>" type="<?=$type?>" autocomplete="<?=$autocomplete?>" required
<?php if ($type!=='password'): ?>value="<?=esc($values[$key]??'')?>"<?php elseif ($autocomplete==='new-password'): ?>minlength="8" maxlength="72"<?php endif ?>
aria-invalid="<?=isset($errors[$key])?'true':'false'?>" aria-describedby="<?=$key?>-error"
<?php if ($type==='tel'): ?>maxlength="20" pattern="[+0-9 \(\)\-]{7,20}"<?php elseif ($type==='email'): ?>maxlength="191"<?php elseif ($key==='fullname'): ?>minlength="2" maxlength="100"<?php endif ?>>
<?php if ($type==='password'): ?><button type="button" class="btn btn-outline-secondary" data-show="<?=$key?>" aria-controls="<?=$key?>">Show</button><?php endif ?>
</div>
<small class="text-danger" id="<?=$key?>-error"><?=esc($errors[$key]??'')?></small>
</div>
<?php endforeach ?>
