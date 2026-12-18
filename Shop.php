<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

class Shop extends Site
{
    public const CATEGORIES = ['Camping Tents','Hiking Backpacks','Sleeping Equipment','Trekking Poles','Cooking Equipment','Lighting Equipment','Outdoor Accessories','Safety Equipment'];
    public function home()
    {
        return $this->page('More adventure. Less baggage.', 'home', ['items' => db_connect()->table('equipment_items')->where('is_active', 1)->limit(3)->get()->getResultArray()]);
    }
    public function catalogue()
    {
        $q = db_connect()->table('equipment_items')->where('is_active', 1);
        if ($search = $this->request->getGet('q')) {
            $q->like('name', $search);
        }
        if ($cat = $this->request->getGet('category')) {
            $q->where('category', $cat);
        }
        return $this->page('Equipment catalogue', 'catalogue', ['items' => $q->orderBy('name')->get()->getResultArray()]);
    }
    public function item($id)
    {
        $item = $this->record('equipment_items', $id);
        if (!$item['is_active']) {
            throw PageNotFoundException::forPageNotFound();
        }
        if (!session('uid')) {
            session()->set('pending_item', (int)$id);
        }
        $today = date('Y-m-d');
        $available = max(0, (new \App\Libraries\RentalService())->available($item, $today, $today));
        $quantity = session()->getFlashdata('requested_quantity') ?? 1;
        return $this->page($item['name'], 'item', compact('item', 'available', 'quantity'));
    }
    public function change($id)
    {
        $adding = $this->request->getPost('action') === 'add';
        $quantityRule = $adding ? 'is_natural_no_zero' : 'is_natural';
        $cart = session('cart') ?? [];
        $destination = $adding ? '/equipment' : '/cart';
        if ($adding && $this->request->getPost('from') === 'detail') {
            $destination .= '/' . (int) $id;
        }
        if (!$this->validateData($this->request->getPost(), ['quantity' => "required|{$quantityRule}|less_than[1000000000]"])) {
            return $this->cartFeedback($destination, 'Enter a valid whole quantity.', $cart, 422);
        }
        $item = $this->record('equipment_items', $id);
        $qty = (int) $this->request->getPost('quantity');
        if ($adding) {
            $qty += $cart[$id] ?? 0;
        }
        $usable = $item['total_stock'] - $item['company_hold_stock'] - $item['damaged_stock'];
        if ($qty && (!$item['is_active'] || $qty > $usable)) {
            return $this->cartFeedback($destination, 'Requested quantity exceeds rentable stock. Your cart is unchanged.', $cart, 422);
        }
        if ($qty) {
            $cart[$id] = $qty;
        } else {
            unset($cart[$id]);
        }
        session()->set('cart', $cart);
        return $this->cartFeedback($destination, $adding ? $item['name'] . ' added to cart.' : 'Cart updated.', $cart);
    }

    private function cartFeedback(string $destination, string $message, array $cart, int $status = 200)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode($status)->setJSON([
                'message' => $message, 'count' => array_sum($cart),
                'csrfName' => csrf_token(), 'csrfHash' => csrf_hash(),
            ]);
        }
        return $this->done($destination, $message);
    }
    public function cart()
    {
        $items = [];
        $today = date('Y-m-d');
        $start = max($today, session('pickup') ?? $today);
        $end = max($start, session('due') ?? $start);
        foreach (session('cart') ?? [] as $id => $qty) {
            $item = db_connect()->table('equipment_items')->where('id', $id)->get()->getRowArray();
            if (!$item) {
                $cart = session('cart') ?? [];
                unset($cart[$id]);
                session()->set('cart', $cart);
                continue;
            }
            $item['quantity'] = $qty;
            $items[] = $item;
        }
        return $this->page('Your rental cart', 'customer/cart', compact('items', 'today', 'start', 'end'));
    }
    public function availability()
    {
        $start = $this->request->getGet('pickup');
        $end = $this->request->getGet('due');
        if (!$this->validDates($start, $end)) {
            return $this->response->setStatusCode(422)->setJSON(['message' => 'Choose valid rental dates.']);
        }
        $availability = [];
        $service = new \App\Libraries\RentalService();
        foreach (session('cart') ?? [] as $id => $quantity) {
            $item = db_connect()->table('equipment_items')->where('id', $id)->get()->getRowArray();
            $availability[(string) $id] = $item && $item['is_active']
                ? max(0, $service->available($item, $start, $end)) : 0;
        }
        return $this->response->setHeader('Cache-Control', 'no-store')->setJSON(['items' => $availability]);
    }

    private function validDates($start, $end)
    {
        return is_string($start) && is_string($end) && $this->validateData(['pickup' => $start,'due' => $end], ['pickup' => 'required|valid_date[Y-m-d]','due' => 'required|valid_date[Y-m-d]']) && $start >= date('Y-m-d') && $end >= $start;
    }
    public function checkout()
    {
        $start = $this->request->getPost('pickup');
        $end = $this->request->getPost('due');
        if (!$this->validDates($start, $end)) {
            return $this->done('/cart', 'Check your rental dates.');
        }
        $selected = $this->request->getPost('selected');
        $quantities = $this->request->getPost('quantities');
        $cart = session('cart') ?? [];
        if (!is_array($selected) || !$selected || !is_array($quantities)) {
            return $this->done('/cart', 'Select equipment to book.');
        }
        $lines = [];
        foreach ($selected as $id) {
            if (!is_string($id) || !ctype_digit($id) || !isset($cart[$id]) || isset($lines[$id])
                || ($quantities[$id] ?? null) !== (string) $cart[$id]) {
                return $this->done('/cart', 'Your cart changed. Review the selection and try again.');
            }
            $lines[$id] = ['equipment_id' => (int) $id, 'quantity' => $cart[$id]];
        }
        if (count($lines) !== count($cart)) {
            return $this->done('/cart', 'Your cart changed. Review all items before booking.');
        }
        session()->set(['pickup' => $start, 'due' => $end]);
        $days = max(1, (new \DateTimeImmutable($start))->diff(new \DateTimeImmutable($end))->days);
        $rows = [];
        $total = 0;
        $service = new \App\Libraries\RentalService();
        foreach ($lines as $line) {
            $item = db_connect()->table('equipment_items')->where('id', $line['equipment_id'])->get()->getRowArray();
            if (!$item || !$item['is_active'] || $line['quantity'] > $service->available($item, $start, $end)) {
                return $this->done('/cart', 'Some equipment is unavailable for these dates. Adjust the dates or remove the item.');
            }
            $rate = (int) str_replace('.', '', $item['daily_rate']);
            if ($rate <= 0 || $line['quantity'] > intdiv(999999999999 - $total, $rate * $days)) {
                return $this->done('/cart', 'The selected booking exceeds the supported total.');
            }
            $subtotal = $rate * $days * $line['quantity'];
            $total += $subtotal;
            $rows[] = ['item' => $item, 'quantity' => $line['quantity'], 'subtotal' => \App\Libraries\RentalService::decimal($subtotal)];
        }
        $total = \App\Libraries\RentalService::decimal($total);
        return $this->page('Review booking', 'customer/checkout', compact('rows', 'start', 'end', 'days', 'total'));
    }
    public function confirmCheckout()
    {
        $start = $this->request->getPost('pickup');
        $end = $this->request->getPost('due');
        $selected = $this->request->getPost('selected');
        $quantities = $this->request->getPost('quantities');
        $cart = session('cart') ?? [];
        if (!$this->validDates($start, $end) || !is_array($selected) || !$selected || !is_array($quantities)) {
            return $this->done('/cart', 'Please review your booking again.');
        }
        $lines = [];
        foreach ($selected as $id) {
            if (!is_string($id) || !ctype_digit($id) || !isset($cart[$id]) || isset($lines[$id])
                || ($quantities[$id] ?? null) !== (string) $cart[$id]) {
                return $this->done('/cart', 'Your cart changed. Please review it again.');
            }
            $lines[$id] = ['equipment_id' => (int) $id, 'quantity' => $cart[$id]];
        }
        if (count($lines) !== count($cart)) {
            return $this->done('/cart', 'Your cart changed. Review all items before booking.');
        }
        return $this->changeRental('book', [session('uid'), $start, $end, array_values($lines)], '/cart', 'Booking confirmed.');
    }

}
