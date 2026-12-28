<?php
$links = session('role') === 'admin'
    ? ['management'=>['grid', 'Management'], 'management/password'=>['lock', 'Change password']]
    : ['bookings'=>['calendar-check', 'My bookings'], 'payments'=>['credit-card','Payment History'], 'profile'=>['person', 'My profile'], 'password'=>['lock', 'Change password']];
?>
<div class="dropdown">
    <button aria-label="Account menu" class="btn dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
        <i class="bi bi-person-circle" aria-hidden="true"></i> <span class="user-name"><?=esc(session('name'))?></span>
    </button>
    <div class="dropdown-menu dropdown-menu-end p-2">
        <?php foreach ($links as $route=>[$icon,$label]): ?>
        <a class="dropdown-item" href="/<?=$route?>"><i class="bi bi-<?=$icon?>" aria-hidden="true"></i> <?=$label?></a>
        <?php endforeach ?>
        <hr class="dropdown-divider">
        <form method="post" action="/logout"><?=csrf_field()?><button class="dropdown-item"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Log out</button></form>
    </div>
</div>
