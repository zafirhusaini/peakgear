<?php

namespace App\Controllers;

use App\Libraries\Reports;
use CodeIgniter\Exceptions\PageNotFoundException;

class Bookings extends Site
{
    private function rental($id)
    {
        $r = $this->record('rentals', $id);
        if (session('role') !== 'admin' && $r['user_id'] != session('uid')) {
            throw PageNotFoundException::forPageNotFound();
        }
        $report = Reports::query('rental_report')->where('id', $id)->get()->getRowArray();
        if (session('role') === 'admin' && $r['status'] === 'cancelled') {
            $report['staffNotes'] = $r['remarks'];
        }
        return $report;
    }
    // Carry only recognised filters through the existing rental detail and POST routes.
    private function collectionFilters(): array
    {
        $status = queryValue('status');
        return [
            'q' => mb_substr(queryValue('q'), 0, 150),
            'date' => validDay(queryValue('date')) ? queryValue('date') : '',
            'status' => isset(Reports::COLLECTION_STATUSES[$status]) ? $status : '',
            'tab' => in_array(queryValue('tab'), ['today','upcoming','ongoing'], true) ? queryValue('tab') : (match ($status) {'collected','overdue'=>'ongoing','awaiting','missed'=>'upcoming',default=>'today'}),
            'due' => validDay(queryValue('due')) ? queryValue('due') : '',
        ];
    }

    private function collectionContext(): string
    {
        if (session('role') !== 'admin' || queryValue('source') !== 'collections') return '';
        return '?'.http_build_query(['source'=>'collections', 'page'=>max(1, (int)queryValue('page'))] + $this->collectionFilters());
    }

    public function collections()
    {
        $filters = $this->collectionFilters();
        if (queryValue('tab') === 'history' || in_array($filters['status'], ['returned','cancelled'], true)) return redirect()->to(base_url('management/rentals').'?'.http_build_query(array_filter(['q'=>$filters['q'],'status'=>$filters['status']])));
        $today = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m-d');
        $query = Reports::query('rental_report');
        $error = '';
        if ($filters['date'] !== queryValue('date') || $filters['status'] !== queryValue('status')) {
            $error = 'Choose a valid collection date and status or reset the filters.';
            $query->where('1=0', null, false);
        }
        if ($filters['q'] !== '') {
            $query->groupStart()->like('rental_code', $filters['q'])->orLike('customer_name', $filters['q'])->groupEnd();
        }
        if ($filters['date'] !== '') $query->where('pickup_date', $filters['date']);
        if ($filters['due'] !== '') $query->where('return_due_date', $filters['due']);

        // Cards share the search and scheduled date, independent of the selected status.
        $groups = (clone $query)->select('collection_status')->selectCount('id', 'n')
            ->groupBy('collection_status')->get()->getResultArray();
        $counts = array_column($groups, 'n', 'collection_status');
        $daily = [
            'pickups'=>(clone $query)->where('collection_status','awaiting')->where('pickup_date',$today)->countAllResults(),
            'returns'=>(clone $query)->where('collection_status','collected')->where('return_due_date',$today)->countAllResults(),
        ];
        if ($filters['tab']==='today') {
            $query->groupStart()
                ->groupStart()->where('collection_status','awaiting')->where('pickup_date',$today)->groupEnd()
                ->orGroupStart()->where('collection_status','collected')->where('return_due_date',$today)->groupEnd()
                ->orWhereIn('collection_status',['overdue','missed'])->groupEnd();
        } else {
            $query->whereIn('collection_status',$filters['tab']==='ongoing'?['collected','overdue']:['awaiting','missed']);
        }
        if ($filters['status'] !== '') $query->where('collection_status', $filters['status']);
        $query->orderBy("CASE
            WHEN collection_status='overdue' THEN 0
            WHEN collection_status='awaiting' AND pickup_date <= CURDATE() THEN 1
            WHEN collection_status='collected' THEN 2
            WHEN collection_status='missed' THEN 3
            WHEN collection_status='awaiting' THEN 4 ELSE 5 END", '', false)
            ->orderBy("CASE WHEN status='confirmed' THEN pickup_date WHEN status='picked_up' THEN return_due_date END", 'ASC', false)
            ->orderBy('id', 'DESC');
        $page = resultPage($query);
        $equipment = [];
        if ($page['rows']) {
            $lines = Reports::query('rental_details')->select('rental_id,equipment_name,quantity')
                ->whereIn('rental_id', array_column($page['rows'], 'id'))->orderBy('equipment_id')->get()->getResultArray();
            foreach ($lines as $line) $equipment[$line['rental_id']][] = $line;
        }
        return $this->page('Pickup & Return', 'management/collections',
            $page + compact('filters', 'counts', 'equipment', 'error', 'daily', 'today'));
    }

    public function listing()
    {
        $db = db_connect();
        $customer = null;
        $q = Reports::query('rental_report', 'r');
        $admin = session('role') === 'admin';
        if (!$admin) {
            $q->where('r.user_id', session('uid'));
        }
        if (($search = queryValue('q')) !== '') {
            $q->groupStart()->like('r.rental_code', $search)->orLike('r.customer_name', $search)->groupEnd();
        }
        foreach (($admin ? ['status' => 'r.status','from' => 'r.pickup_date >=','until' => 'r.pickup_date <='] : ['status' => 'r.status']) as $key => $col) {
            if ($value = queryValue($key)) {
                if ($key === 'status' && isset(Reports::COLLECTION_STATUSES[$value])) {
                    $col = 'r.collection_status';
                }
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
            $q->where('r.user_id',(int)queryValue('customer'));
        }
        return $this->page($admin ? 'Booking Records' : 'My bookings', 'customer/bookings',
            resultPage(tableOrder($q,['rental_code'=>'r.rental_code','customer_name'=>'r.customer_name','pickup_date'=>'r.pickup_date','return_due_date'=>'r.return_due_date','status'=>'r.collection_status','payment_status'=>'r.payment_status','total_amount'=>'r.total_amount'],'r.id','DESC')->orderBy('r.id','DESC')) + compact('customer'));
    }

    public function confirmation($id)
    {
        $r = $this->rental($id);
        if ($r['collection_status'] !== 'awaiting' || !\App\Libraries\PaymentService::cleared($r)) {
            return redirect()->to(base_url('bookings/'.$id));
        }
        return $this->page('Booking confirmed', 'customer/detail', [
            'r'=>$r, 'rows'=>$this->lines($id), 'confirmed'=>true,
        ]);
    }

    private function lines($id)
    {
        return Reports::query('rental_details')->where('rental_id', $id)
            ->orderBy('equipment_id')->get()->getResultArray();
    }
    public function detail($id)
    {
        $r = $this->rental($id);
        return $this->page('Rental details', 'customer/detail', ['r'=>$r, 'rows'=>$this->lines($id), 'context'=>$this->collectionContext()]);
    }
    public function receipt($id)
    {
        $r = $this->rental($id);
        if (\App\Libraries\PaymentService::payable($r)) return redirect()->to(base_url('bookings/'.$id.'/pay'));
        return $this->page('Booking receipt', 'customer/receipt', ['r' => $r, 'rows' => $this->lines($id)]);
    }

    public function slip($id)
    {
        $r = $this->rental($id);
        return $this->pdf(
            $r['rental_code'],
            ['equipment_name','quantity','daily_rate','subtotal'],
            $this->lines($id),
            $r['customer_name'].' · '.$r['pickup_date'].' to '.$r['return_due_date'].' · '.Reports::COLLECTION_STATUSES[$r['collection_status']].' · Payment: '.ucfirst($r['payment_status']).($r['payment_environment']==='test'?' (test)':''),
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
        $url = '/management/rentals/'.$id.$this->collectionContext();
        if (!$this->validateData($this->request->getPost(), ['reason'=>'required|string|max_length[1000]'])) {
            return $this->fieldError($url, 'reason', 'Enter a cancellation reason of up to 1,000 characters.');
        }
        return $this->changeRental('staff_cancel', [$id, session('uid'), ['reason'=>$this->request->getPost('reason')]],
            $url, 'Booking cancelled. The reason is recorded in the staff timeline.');
    }
    private function verifiedKit($id): bool
    {
        $checked = $this->request->getPost('verified');
        if (!is_array($checked) || !$checked) return false;
        $lines = $this->lines($id);
        if (count($checked) !== count($lines)) return false;
        foreach ($lines as $line) {
            if (($checked[$line['equipment_id']] ?? null) !== (string)$line['quantity']) return false;
        }
        return true;
    }

    public function collect($id)
    {
        $url = '/management/rentals/'.$id.$this->collectionContext();
        if (!$this->verifiedKit($id)) {
            return redirect()->to(base_url(ltrim($url, '/')))->with('error', 'Verify every item and quantity before collection.');
        }
        return $this->changeRental('collect', [$id,session('uid')], $url, 'Collection recorded for the full booking.');
    }
    public function inspect($id)
    {
        $inspection = $this->request->getPost('items');
        $url = '/management/rentals/'.$id.$this->collectionContext();
        if (!$this->verifiedKit($id) || !is_array($inspection)) {
            return redirect()->to(base_url(ltrim($url, '/')))->with('error', 'Check and inspect every item before recording the return.');
        }
        foreach ($inspection as $line) {
            if (!is_array($line) || array_diff(array_keys($line), ['notes','damaged_qty']) || !is_string($line['damaged_qty'] ?? null) || !is_string($line['notes'] ?? '') || !$this->validateData($line, ['damaged_qty' => 'required|is_natural','notes' => 'permit_empty|string|max_length[1000]'])) {
                return redirect()->to(base_url(ltrim($url, '/')))->with('error', 'Check damaged quantities and notes.');
            }
        }
        return $this->changeRental('inspect',[$id,session('uid'),$inspection],$url,'Return inspection saved.');
    }
}
