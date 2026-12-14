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
        $start = $this->request->getGet('pickup') ?? max(date('Y-m-d'), session('pickup') ?? '');
        $end = $this->request->getGet('due') ?? max($start, session('due') ?? '');
        if (!$this->validDates($start, $end)) {
            return $this->done('/cart', 'Choose a valid pickup and return date.');
        }
        session()->set(['pickup' => $start,'due' => $end]);
        $days = max(1, (new \DateTimeImmutable($start))->diff(new \DateTimeImmutable($end))->days);
        $items = [];
        $total = 0;
        foreach (session('cart') ?? [] as $id => $qty) {
            $item = db_connect()->table('equipment_items')->where('id', $id)->get()->getRowArray();
            if (!$item) {
                $cart = session('cart') ?? [];
                unset($cart[$id]);
                session()->set('cart', $cart);
                continue;
            }
            $item['available'] = max(0, (new \App\Libraries\RentalService())->available($item, $start, $end));
            $rate = (int)str_replace('.', '', $item['daily_rate']);
            if ($rate <= 0 || $qty > intdiv(999999999999 - $total, $days * $rate)) {
                $item['subtotal'] = 'Over limit';
            } else {
                $cents = $qty * $days * $rate;
                $total += $cents;
                $item['subtotal'] = \App\Libraries\RentalService::decimal($cents);
            }
            $item['quantity'] = $qty;
            $items[] = $item;
        }
        $total = in_array('Over limit', array_column($items, 'subtotal'), true) ? 'Over limit' : \App\Libraries\RentalService::decimal($total);
        return $this->page('Your rental cart', 'customer/cart', compact('start', 'end', 'days', 'items', 'total'));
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
        $items = [];
        foreach (session('cart') ?? [] as $id => $qty) {
            $items[] = ['equipment_id' => $id,'quantity' => $qty];
        }
        return $this->changeRental('book',[session('uid'),$start,$end,$items],'/cart','Booking confirmed.');
    }
}
