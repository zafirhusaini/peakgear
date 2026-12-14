<main class="page-wrap">
    <section class="panel mx-auto" style="max-width:38rem">
        <span class="eyebrow">Payment simulation</span>
        <h1>Demo payment complete</h1>
        <p>No money was charged. Your rental booking is confirmed.</p>
        <dl>
            <dt>Booking reference</dt><dd><?= esc($r['rental_code']) ?></dd>
            <dt>Demo amount</dt><dd class="h4"><?= rm_currency($r['total_amount']) ?></dd>
        </dl>
        <div class="d-flex flex-wrap gap-2 mt-4">
            <a class="btn btn-outline-green" href="/bookings/<?= (int) $r['id'] ?>/pdf"><i class="bi bi-download" aria-hidden="true"></i> Download rental slip (PDF)</a>
            <a class="btn btn-green" href="/bookings">My bookings</a>
            <a class="btn btn-outline-green" href="/cart">Return to cart</a>
        </div>
    </section>
</main>
