<?php
$status = 400;
$heading = lang('Errors.badRequest');
$help = ENVIRONMENT === 'production' ? lang('Errors.sorryBadRequest') : $message;
require __DIR__.'/problem.php';
