<main class="page-wrap rental-flow receipt-page">
    <a class="page-back" href="<?=esc(base_url('bookings'))?>">← Back to bookings</a>
    <?php if ($r['status']==='confirmed'): ?><nav class="review-progress" aria-label="Booking progress"><span>1. Cart</span><span>2. Review booking</span><span aria-current="step">3. Confirmation</span></nav><?php endif ?>
    <article class="panel receipt-panel">
        <h1><?=$r['status']==='confirmed'?'Booking confirmed':'Booking receipt'?></h1>
        <p><?= $r['status']==='confirmed' ? 'Save your reference for collection.' : 'Keep this reference for your records.' ?> No online payment was taken.</p>
        <a class="btn btn-green" href="/bookings/<?=$r['id']?>">Track booking</a>
        <a class="btn btn-outline-green" href="/bookings/<?=$r['id']?>/pdf">Download slip (PDF)</a>
        <p>Reference <strong><?= esc($r['rental_code']) ?></strong> · <?= esc(ucfirst(str_replace('_', ' ', $r['status']))) ?></p>
        <h2 class="h5 mt-4">Customer details</h2>
        <p><?= esc($r['customer_name']) ?><br><?= esc($r['customer_email']) ?>
            <?php if (!empty($r['customer_phone'])): ?><br><?= esc($r['customer_phone']) ?><?php endif ?>
        </p>
        <h2 class="h5">Rental period</h2>
        <dl class="row">
            <dt class="col-sm-4">Pickup date</dt><dd class="col-sm-8"><?= esc($r['pickup_date']) ?></dd>
            <dt class="col-sm-4">Return date</dt><dd class="col-sm-8"><?= esc($r['return_due_date']) ?></dd>
            <dt class="col-sm-4">Billing days</dt><dd class="col-sm-8"><?= (int) $r['rental_days'] ?></dd>
        </dl>
        <?php foreach ($rows as $line): ?>
            <div class="d-flex justify-content-between flex-wrap gap-2 border-top py-3">
                <div><strong><?= esc($line['equipment_name']) ?></strong><br>
                    <?= (int) $line['quantity'] ?> × <?= rm_currency($line['daily_rate']) ?> per day
                </div>
                <strong><?= rm_currency($line['subtotal']) ?></strong>
            </div>
        <?php endforeach ?>
        <p class="h4 border-top pt-3">Booking total <?= rm_currency($r['total_amount']) ?></p>
        <div class="d-flex flex-wrap gap-2 mt-4">
            <?php if ($r['status'] === 'confirmed'): ?>
                <a class="btn btn-green" href="/contact">Arrange collection</a>
            <?php endif ?>
            <a class="btn btn-outline-green" href="/cart">Return to cart</a>
        </div>
    </article>
</main>
