<?php
$status = $statusCode ?? 500;
$heading = 'We couldn’t complete that request';
$help = 'Try again in a moment. If you were confirming a rental, check My bookings before submitting again.';
require __DIR__.'/problem.php';
