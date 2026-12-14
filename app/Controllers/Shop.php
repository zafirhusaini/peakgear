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
        return $this->page($item['name'], 'item', compact('item', 'available'));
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
        $dates = session('cart_dates') ?? [];
        if (!$adding && $qty && $this->request->getPost('pickup') !== null) {
            $start = $this->request->getPost('pickup');
            $end = $this->request->getPost('due');
            if (!$this->validDates($start, $end)) {
                return $this->done('/cart', 'Choose valid pickup and return dates for this item.');
            }
            $dates[$id] = [$start, $end];
        }
        if (!$qty) {
            unset($dates[$id]);
        }
        session()->set('cart_dates', $dates);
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
        $dates = session('cart_dates') ?? [];
        foreach (session('cart') ?? [] as $id => $qty) {
            $item = db_connect()->table('equipment_items')->where('id', $id)->get()->getRowArray();
            if (!$item) {
                $cart = session('cart') ?? [];
                unset($cart[$id]);
                session()->set('cart', $cart);
                continue;
            }
            [$start, $end] = $dates[$id] ?? [session('pickup') ?? $today, session('due') ?? $today];
            $start = max($today, $start);
            $end = max($start, $end);
            $days = max(1, (new \DateTimeImmutable($start))->diff(new \DateTimeImmutable($end))->days);
            $item += compact('start', 'end', 'days');
            $item['available'] = max(0, (new \App\Libraries\RentalService())->available($item, $start, $end));
            $rate = (int)str_replace('.', '', $item['daily_rate']);
            if ($rate <= 0 || $qty > intdiv(999999999999, $days * $rate)) {
                $item['subtotal'] = 'Over limit';
            } else {
                $cents = $qty * $days * $rate;
                $item['subtotal'] = \App\Libraries\RentalService::decimal($cents);
            }
            $item['quantity'] = $qty;
            $items[] = $item;
        }
        return $this->page('Your rental cart', 'customer/cart', compact('items', 'today'));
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
        $id = $this->request->getPost('equipment_id');
        $cart = session('cart') ?? [];
        if (!is_string($id) || !ctype_digit($id) || !isset($cart[$id])) {
            return $this->done('/cart', 'Choose an item currently in your cart.');
        }
        if ((string) $cart[$id] !== $this->request->getPost('quantity')) {
            return $this->done('/cart', 'The quantity changed. Review this item before booking.');
        }
        $line = ['equipment_id' => (int) $id, 'quantity' => $cart[$id]];
        return $this->changeRental('book', [session('uid'), $start, $end, [$line]], '/cart', 'Item booked. Your other items remain in the cart.');
    }
}
