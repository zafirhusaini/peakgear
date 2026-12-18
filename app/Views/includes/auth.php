<main class="wrap split my-5 auth">
<img src="/assets/images/shelter.webp" alt="View through a tent door" class="feature">
<section><span class="eyebrow">PeakGear Rent</span>
<h1><?=$login?'Welcome back':'Create your account'?></h1>
<p id="error" class="text-danger" role="alert"><?=esc($errors['form']??'')?></p>
<form <?=$login?'':'id="registration"'?> method="post" class="fields">
<?=csrf_field()?>
<?=view('includes/fields',['errors'=>$errors??session('errors'),'values'=>$values??[],'login'=>$login,'fields'=>$login?['email','password']:['fullname','email','phone','emergency','password','confirm']])?>
<?php if (!$login): ?><small>Use 8–72 characters for your password (72 bytes maximum).</small><?php endif ?>
<button class="btn btn-green"><?=$login?'Sign in':'Create account'?></button>
</form>
<p class="mt-3"><?=$login?'New here? <a href="/register">Create an account</a>':'Already registered? <a href="/login">Log in</a>'?></p></section>
</main>
