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
<div class="account-field">
<label for="<?=$key?>"><?=$label?> <span aria-hidden="true">*</span></label>
<div class="input-group account-input">
<?php if ($type==='tel'): ?><span class="input-group-text account-country" aria-hidden="true">+60</span><?php endif ?>
<input class="form-control" id="<?=$key?>" name="<?=$key?>" type="<?=$type?>" autocomplete="<?=$autocomplete?>" required
<?php if ($type!=='password'): ?>value="<?=esc($values[$key]??'')?>"<?php elseif ($autocomplete==='new-password'): ?>minlength="8" maxlength="72"<?php elseif ($login): ?>placeholder="Enter your password" maxlength="72"<?php endif ?>
aria-invalid="<?=isset($errors[$key])?'true':'false'?>" aria-describedby="<?=$key?>-error<?php if (($type==='tel'||$type==='email'||$key==='fullname'||($key==='password'&&!$login)||$key==='confirm')): ?> <?=$key?>-hint<?php endif ?>"
<?php if ($type==='tel'): ?>placeholder="12 345 6789" inputmode="tel" maxlength="20" pattern="[+0-9 \(\)\-]{7,20}"<?php elseif ($type==='email'): ?>placeholder="name@example.com" maxlength="191"<?php elseif ($key==='fullname'): ?>placeholder="Your full name" minlength="2" maxlength="100"<?php endif ?>>
<?php if ($type==='password'): ?><button type="button" class="btn btn-outline-secondary" data-show="<?=$key?>" aria-controls="<?=$key?>">Show</button><?php endif ?>
</div>
<?php if ($type==='tel'): ?><small class="text-muted" id="<?=$key?>-hint">Mobile or landline, without the leading 0.</small><?php elseif ($type==='email'): ?><small class="text-muted" id="<?=$key?>-hint"><?= $login ? 'Example: name@example.com' : '' ?></small><?php elseif ($key==='fullname'): ?><small class="text-muted" id="<?=$key?>-hint"></small><?php elseif ($key==='password'&&!$login): ?><small class="text-muted" id="<?=$key?>-hint">At least 8 characters.</small><?php elseif ($key==='confirm'): ?><small class="text-muted" id="<?=$key?>-hint"></small><?php endif ?>
<small class="text-danger d-block" aria-live="polite" id="<?=$key?>-error"><?=esc($errors[$key]??'')?></small>
</div>
<?php endforeach ?>
