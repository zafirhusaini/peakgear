<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;

class Bookings extends Site
{
    private function rental($id)
    {
        $r = $this->record('rentals', $id);
        if (session('role') !== 'admin' && $r['user_id'] != session('uid')) {
            throw PageNotFoundException::forPageNotFound();
        }
        $report = \App\Libraries\Reports::query('rental_report')->where('id', $id)->get()->getRowArray();
        if (session('role') === 'admin' && $r['status'] === 'cancelled') {
            $report['staffNotes'] = $r['remarks'];
        }
        return $report;
    }
    public function listing()
    {
        $db = db_connect();
        $customer = null;
        $q = \App\Libraries\Reports::query('rental_report', 'r');
        $admin = session('role') === 'admin';
        if (!$admin) {
            $q->select('r.*')->join('rentals b', 'b.id=r.id')->where('b.user_id', session('uid'));
        }
        if (($search = queryValue('q')) !== '') {
            $q->groupStart()->like('r.rental_code', $search)->orLike('r.customer_name', $search)->groupEnd();
        }
        foreach (($admin ? ['status' => 'r.status','from' => 'r.pickup_date >=','until' => 'r.pickup_date <='] : ['status' => 'r.status']) as $key => $col) {
            if ($value = queryValue($key)) {
                $q->where($col, $value);
            }
        }
        if ($admin && queryValue('missed')==='1') {
            $q->where('r.status','confirmed')->where('r.return_due_date <', date('Y-m-d'));
        }
        if ($admin && queryValue('overdue')==='1') {
            $q->where('is_overdue','Yes');
        }
        if ($admin && queryValue('due_today')==='1') {
            $q->where('r.return_due_date',date('Y-m-d'))->where('r.status','picked_up');
        }
        if ($admin && ctype_digit(queryValue('customer'))) {
            $customer = $db->table('users u')->select("u.name, COUNT(b.id) bookings,
                SUM(CASE WHEN b.status='picked_up' THEN 1 ELSE 0 END) active,
                SUM(CASE WHEN b.status='returned' THEN 1 ELSE 0 END) completed")
                ->join('rentals b','b.user_id=u.id','left')->where('u.role','hiker')
                ->where('u.id',queryValue('customer'))->groupBy('u.id,u.name')->get()->getRowArray();
            if (!$customer) throw PageNotFoundException::forPageNotFound();
            $q->select('r.*')->join('rentals b','b.id=r.id')->where('b.user_id',(int)queryValue('customer'));
        }
        return $this->page($admin ? 'Rentals' : 'My bookings', 'customer/bookings',
            resultPage($q->orderBy('r.id', 'DESC')) + compact('customer'));
    }

    public function confirmation($id)
    {
        $r = $this->rental($id);
        if ($r['status'] !== 'confirmed') {
            return redirect()->to(base_url('bookings/'.$id));
        }
        return $this->page('Booking confirmed', 'customer/detail', [
            'r'=>$r, 'rows'=>$this->lines($id), 'confirmed'=>true,
        ]);
    }

    private function lines($id)
    {
        return \App\Libraries\Reports::query('rental_details')->where('rental_id', $id)
            ->orderBy('equipment_id')->get()->getResultArray();
    }
    public function detail($id)
    {
        $r = $this->rental($id);
        return $this->page('Rental details', 'customer/detail', ['r'=>$r, 'rows'=>$this->lines($id)]);
    }
    public function receipt($id)
    {
        $r = $this->rental($id);
        return $this->page('Booking receipt', 'customer/receipt', ['r' => $r, 'rows' => $this->lines($id)]);
    }

    public function slip($id)
    {
        $r = $this->rental($id);
        return $this->pdf(
            $r['rental_code'],
            ['equipment_name','quantity','daily_rate','subtotal'],
            $this->lines($id),
            $r['customer_name'].' · '.$r['pickup_date'].' to '.$r['return_due_date'].' · '.$r['status'],
            $r['total_amount']
        );
    }
    public function cancel($id)
    {
        $this->rental($id);
        return $this->changeRental('cancel', [$id,session('uid')], '/bookings/'.$id, 'Booking cancelled.');
    }
    public function staffCancel($id)
    {
        $url = '/management/rentals/'.$id;
        if (!$this->validateData($this->request->getPost(), ['reason'=>'required|string|max_length[1000]'])) {
            return $this->invalid($url);
        }
        return $this->changeRental('staff_cancel', [$id, session('uid'), ['reason'=>$this->request->getPost('reason')]],
            $url, 'Booking cancelled. The reason is recorded in the staff timeline.');
    }
    public function collect($id)
    {
        return $this->changeRental('collect', [$id,session('uid')], '/management/rentals/'.$id, 'Collection recorded.');
    }
    public function inspect($id)
    {
        $inspection = $this->request->getPost('items');
        if (!is_array($inspection)) {
            return $this->done('/management/rentals/'.$id, 'Inspect every item.');
        }
        foreach ($inspection as $line) {
            if (!is_array($line) || array_diff(array_keys($line), ['notes','damaged_qty']) || !is_string($line['damaged_qty'] ?? null) || !is_string($line['notes'] ?? '') || !$this->validateData($line, ['damaged_qty' => 'required|is_natural','notes' => 'permit_empty|string|max_length[1000]'])) {
                return $this->done('/management/rentals/'.$id, 'Check damaged quantities and notes.');
            }
        }
        return $this->changeRental('inspect',[$id,session('uid'),$inspection],'/management/rentals/'.$id,'Return inspection saved.');
    }
}
