<?php
namespace App\Controllers;

class DangerZone extends Site
{
    private const URL = 'management/danger-zone';
    private const CATEGORIES = ['bookings'=>'Bookings','payments'=>'Payments','hikers'=>'Hikers','equipment'=>'Equipment','adjustments'=>'Stock Adjustments'];
    private function categories(): array { return self::CATEGORIES; }
    private function fail(string $message)
    {
        return redirect()->to(base_url(self::URL))->with('error',$message);
    }
    private function financialProtection($db): bool
    {
        foreach ($db->listTables() as $table) {
            if (!in_array($table,['payments','payment_refunds'],true) && preg_match('/payment|transaction|invoice|refund/i',$table)) return true;
        }
        return false;
    }

    // One SQL projection for the listing, counts and selected-ID validation.
    private function records(string $scope): string
    {
        switch ($scope) {
            case 'bookings': return "SELECT r.id,r.rental_code AS label,r.status AS detail FROM rentals r";
            case 'payments': return "SELECT p.id,p.transaction_reference AS label,CONCAT(r.rental_code,' / RM ',p.amount,' / ',p.status) AS detail FROM payments p JOIN rentals r ON r.id=p.rental_id WHERE p.environment='test' AND p.provider='simulated'";
            case 'hikers': return "SELECT u.id,u.name AS label,u.email AS detail FROM users u WHERE u.role='hiker'";
            case 'equipment': return "SELECT e.id,e.name AS label,e.item_code AS detail FROM equipment_items e";
            case 'adjustments': return "SELECT s.id,CONCAT(e.item_code,' / ',s.id) AS label,CONCAT(s.adjustment_type,' × ',s.quantity) AS detail FROM stock_adjustments s JOIN equipment_items e ON e.id=s.equipment_id";
            default: throw new \DomainException('Invalid record category.');
        }
    }

    private function eligibilitySql($db,string $scope): string
    {
        $base=$this->records($scope);
        $simulated=\App\Libraries\StripeCheckout::simulated();
        $rules=[];
        if ($this->financialProtection($db)) {
            $rules['1=1']='Financial records detected. A retention policy is required before deletion.';
        } elseif ($scope==='bookings') {
            $rules["b.detail='picked_up'"]='Return and inspect all collected equipment before deleting these records.';
            if (!$simulated) $rules["b.detail<>'cancelled'"]='Only cancelled bookings may be permanently deleted outside simulated payment mode.';
            $condition=$simulated?" AND (p.environment<>'test' OR p.provider<>'simulated')":"";
            $rules["EXISTS (SELECT 1 FROM payments p WHERE p.rental_id=b.id".$condition.")"]='Only simulated payments may be deleted in simulated payment mode.';
        } elseif ($scope==='payments') {
            $rules["EXISTS (SELECT 1 FROM payments p JOIN rentals r ON r.id=p.rental_id WHERE p.id=b.id AND r.status='picked_up')"]='Return active rentals before deleting their payments.';
            if (!$simulated) $rules['1=1']='Only simulated payments may be deleted in simulated payment mode.';
            $rules["EXISTS (SELECT 1 FROM payments p JOIN rentals r ON r.id=p.rental_id WHERE p.id=b.id AND r.status='returned')"]='Delete the completed booking together with its payment history instead of deleting its payment alone.';
        } elseif ($scope==='hikers') {
            $rules["EXISTS (SELECT 1 FROM rentals r WHERE r.user_id=b.id) OR EXISTS (SELECT 1 FROM rentals r WHERE r.collected_by=b.id) OR EXISTS (SELECT 1 FROM rentals r WHERE r.returned_by=b.id) OR EXISTS (SELECT 1 FROM stock_adjustments s WHERE s.admin_id=b.id)"]='Remove linked history explicitly before deleting hikers.';
        } elseif ($scope==='equipment') {
            $rules["EXISTS (SELECT 1 FROM rental_items i WHERE i.equipment_id=b.id) OR EXISTS (SELECT 1 FROM stock_adjustments s WHERE s.equipment_id=b.id)"]='Remove linked rental and adjustment history explicitly before deleting equipment.';
        } else {
            $rules['1=1']='Protected: inventory adjustment history. Use a corrective stock adjustment instead.';
        }
        $case='CASE';
        foreach ($rules as $condition=>$reason) $case.=' WHEN '.$condition.' THEN '.$db->escape($reason);
        return "SELECT b.*, ".$case." ELSE '' END AS reason FROM (".$base.") b";
    }
    private function plan($db, string $scope, array $ids): array
    {
        if (!isset(self::CATEGORIES[$scope])) throw new \DomainException('Invalid category.');
        // Keep unknown financial dependencies protected.
        if ($this->financialProtection($db)) throw new \DomainException('Financial records detected. A retention policy is required before deletion.');
        $ids=array_values(array_unique($ids)); sort($ids,SORT_STRING);
        if (!$ids || count($ids)>5000) throw new \DomainException('No records selected, selection changed, or batch exceeds 5,000 records.');
        $placeholders=implode(',',array_fill(0,count($ids),'?'));
        $available=(int)$db->query('SELECT COUNT(*) AS n FROM ('.$this->records($scope).') b WHERE b.id IN ('.$placeholders.')',$ids)->getRowArray()['n'];
        if ($available!==count($ids)) throw new \DomainException('Selection changed. Review the records again.');
        $keys=static function($builder): array {
            $result=array_map('strval',array_column($builder->select('id')->get()->getResultArray(),'id'));
            sort($result,SORT_STRING); return $result;
        };
        $rentals=[]; $users=[]; $equipment=[]; $adjustments=[]; $payments=[];
        if ($scope==='hikers') {
            $users=$ids;
            $rentals=$keys($db->table('rentals')->groupStart()->whereIn('user_id',$ids)->orWhereIn('collected_by',$ids)->orWhereIn('returned_by',$ids)->groupEnd());
            $adjustments=$keys($db->table('stock_adjustments')->whereIn('admin_id',$ids));
            if ($rentals || $adjustments) throw new \DomainException('Remove linked history explicitly before deleting hikers.');
        } elseif ($scope==='equipment') {
            $equipment=$ids;
            $rentals=array_values(array_unique(array_map('strval',array_column($db->table('rental_items')->select('rental_id')->whereIn('equipment_id',$ids)->get()->getResultArray(),'rental_id'))));
            sort($rentals,SORT_STRING);
            $adjustments=$keys($db->table('stock_adjustments')->whereIn('equipment_id',$ids));
            if ($rentals || $adjustments) throw new \DomainException('Remove linked rental and adjustment history explicitly before deleting equipment.');
        } elseif ($scope==='payments') {
            $payments=$ids;
            if ($db->table('payments p')->join('rentals r','r.id=p.rental_id')->whereIn('p.id',$ids)->where('r.status','picked_up')->countAllResults()) throw new \DomainException('Return active rentals before deleting their payments.');
        } elseif ($scope==='adjustments') {
            throw new \DomainException('Protected: inventory adjustment history. Use a corrective stock adjustment instead.');
        } elseif ($scope==='lines') {
            $rentals=array_values(array_unique(array_map('strval',array_column($db->table('rental_items')->select('rental_id')->whereIn('id',$ids)->get()->getResultArray(),'rental_id'))));
            sort($rentals,SORT_STRING);
        } else $rentals=$ids;
        // Never release physical stock by deleting a collected rental.
        if ($rentals && $db->table('rentals')->whereIn('id',$rentals)->where('status','picked_up')->countAllResults()) {
            throw new \DomainException('Return and inspect all collected equipment before deleting these records.');
        }
        if (!\App\Libraries\StripeCheckout::simulated()) {
            if ($rentals && $db->table('rentals')->whereIn('id',$rentals)->whereNotIn('status',['cancelled'])->countAllResults()) {
                throw new \DomainException('Only cancelled bookings may be permanently deleted outside simulated payment mode.');
            }
            if ($adjustments) throw new \DomainException('Stock adjustment history is protected outside simulated payment mode.');
        }
        if ($rentals) {
            $payments=$keys($db->table('payments')->whereIn('rental_id',$rentals));
        }
        if ($payments && (!\App\Libraries\StripeCheckout::simulated() ||
            $db->table('payments')->whereIn('id',$payments)->groupStart()->where('environment !=','test')->orWhere('provider !=','simulated')->groupEnd()->countAllResults())) {
            throw new \DomainException('Only simulated payments may be deleted in simulated payment mode.');
        }
        if ($scope==='payments' && $payments && $db->table('payments p')->join('rentals r','r.id=p.rental_id')->whereIn('p.id',$payments)->where('r.status','returned')->countAllResults()) {
            throw new \DomainException('Delete the completed booking together with its payment history instead of deleting its payment alone.');
        }
        $refunds=$payments?$keys($db->table('payment_refunds')->whereIn('payment_id',$payments)):[];
        $lines=$rentals?$keys($db->table('rental_items')->whereIn('rental_id',$rentals)):[];
        $plan=array_filter(['payment_refunds'=>$refunds,'payments'=>$payments,'rental_items'=>$lines,'rentals'=>$rentals,'stock_adjustments'=>$adjustments,'equipment_items'=>$equipment,'users'=>$users]);
        if (!$plan) throw new \DomainException('No records to delete.');
        return $plan;
    }
    public function index()
    {
        if (queryValue('dismiss')==='1') {
            session()->remove('danger_review');
            return redirect()->to(base_url(self::URL).'?'.http_build_query(['scope'=>queryValue('scope')]));
        }
        $scope=queryValue('scope');
        $categories=$this->categories();
        if (!isset($categories[$scope])) $scope='bookings';
        $db=db_connect();
        $source='('.$this->eligibilitySql($db,$scope).') dz';
        $stats=$db->query("SELECT COUNT(*) AS total,COALESCE(SUM(reason=''),0) AS eligible FROM ".$source)->getRowArray();
        $total=(int)$stats['total']; $eligibleCount=(int)$stats['eligible'];
        $eligibility=queryValue('eligibility');
        $q=mb_substr(queryValue('q'),0,150);
        $conditions=[]; $binds=[];
        if ($eligibility==='eligible') $conditions[]="reason=''";
        if ($eligibility==='protected') $conditions[]="reason<>''";
        if ($q!=='') {
            $conditions[]="LOCATE(LOWER(?),LOWER(CONCAT(label,' ',detail)))>0";
            $binds[]=$q;
        }
        $where=$conditions?' WHERE '.implode(' AND ',$conditions):'';
        $count=$conditions?(int)$db->query('SELECT COUNT(*) AS n FROM '.$source.$where,$binds)->getRowArray()['n']:$total;
        $page=max(1,min((int)ceil($count/25),max(1,(int)queryValue('page'))));
        $order=queryValue('order');
        $sort=in_array($order,['label','detail'],true)?$order.(queryValue('dir')==='desc'?' DESC':' ASC').', id ASC':'id ASC';
        $rows=$db->query('SELECT * FROM '.$source.$where.' ORDER BY '.$sort.' LIMIT 25 OFFSET '.(($page-1)*25),$binds)->getResultArray();
        foreach ($rows as &$row) $row['eligible']=$row['reason']==='';
        unset($row);
        // Keep only IDs, not full records, for selection persistence across pages.
        $eligibleWhere=$where?$where." AND reason=''":" WHERE reason=''";
        $eligibleIds=$eligibility==='protected'?[]:array_map('strval',array_column($db->query('SELECT id FROM '.$source.$eligibleWhere,$binds)->getResultArray(),'id'));
        $review=session('danger_review');
        if ($review && $review['expires']<time()) {session()->remove('danger_review'); $review=null;}
        return $this->page('Danger Zone','management/danger_zone',compact('scope','rows','q','count','page','review','categories','total','eligibleCount','eligibility','eligibleIds'));
    }
    public function preview()
    {
        session()->remove('danger_review');
        $scope=$this->request->getPost('scope');
        $ids=$this->request->getPost('selected')??[];
        $mode=$this->request->getPost('mode')??'selected';
        if ($mode!=='selected') return $this->fail('Only selected record deletion is allowed.');
        if (!is_string($scope)||!is_array($ids)||count($ids)>5000) return $this->fail('Invalid selection.');
        foreach ($ids as $id) if (!is_string($id)||!preg_match('/^[1-9][0-9]{0,17}$/D',$id)) return $this->fail('Invalid record identifier.');
        try {
            $db=db_connect();
            $plan=$this->plan($db,$scope,$ids);
            session()->set('danger_review',['scope'=>$scope,'mode'=>$mode,'ids'=>$ids,'plan'=>$plan,'token'=>bin2hex(random_bytes(32)),'expires'=>time()+300,'actor'=>(string)session('uid')]);
            return redirect()->to(base_url(self::URL).'?scope='.$scope);
        } catch (\DomainException $e) {return $this->fail($e->getMessage());}
        catch (\Throwable $e) {return $this->fail('Unable to prepare deletion. No records changed.');}
    }
    private function audit(array $entry): void
    {
        $line=json_encode(['time'=>gmdate('c')]+$entry,JSON_THROW_ON_ERROR)."\n";
        if (file_put_contents(WRITEPATH.'logs/danger-zone-audit.jsonl',$line,FILE_APPEND|LOCK_EX)!==strlen($line)) throw new \RuntimeException('Audit unavailable.');
    }
    public function delete()
    {
        $review=session('danger_review'); session()->remove('danger_review');
        $token=$this->request->getPost('token'); $password=$this->request->getPost('password');
        if (!$review||($review['mode']??null)!=='selected'||!empty($review['clear'])||$review['expires']<time()||$review['actor']!==(string)session('uid')||!is_string($token)||!hash_equals($review['token'],$token)||$this->request->getPost('confirm')!=='DELETE') return $this->fail('Confirmation expired or incorrect. Review the records again.');
        if (!service('throttler')->check('danger_'.hash('sha256',(string)session('uid')),5,60)) return $this->fail('Too many attempts. Wait one minute.');
        $db=db_connect(); $actor=$db->table('users')->where(['id'=>session('uid'),'role'=>'admin'])->get()->getRowArray();
        if (!$actor||!is_string($password)||strlen($password)>72||!password_verify($password,$actor['password'])) return $this->fail('Administrator password is incorrect.');
        $event=['actor'=>(string)$actor['id'],'operation'=>$review['scope'],'request'=>hash('sha256',$token),'records'=>$review['plan']];
        $started=false; $committed=false;
        try {
            $db->query('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            if (!$db->transException(true)->transBegin()) throw new \RuntimeException();
            $started=true;
            // Match the rental service lock order; FK checks remain enabled.
            $db->query('SELECT id FROM equipment_items ORDER BY id FOR UPDATE')->getResultArray();
            $db->query('SELECT id FROM rentals ORDER BY id FOR UPDATE')->getResultArray();
            $db->query('SELECT id FROM users ORDER BY id FOR UPDATE')->getResultArray();
            $plan=$this->plan($db,$review['scope'],$review['ids']);
            if ($plan!==$review['plan']) throw new \DomainException('Records changed. Review the updated selection.');
            $this->audit($event+['outcome'=>'intent']);
            foreach ($plan as $table=>$ids) {
                foreach (array_chunk($ids,500) as $batch) {
                    if (!$db->table($table)->whereIn('id',$batch)->delete()||$db->affectedRows()!==count($batch)) throw new \RuntimeException();
                }
            }
            if (!$db->transStatus()||!$db->transCommit()) throw new \RuntimeException();
            $committed=true;
            $this->audit($event+['outcome'=>'committed']);
            return redirect()->to(base_url(self::URL).'?scope='.$review['scope'])->with('notice',array_sum(array_map('count',$plan)).' records permanently deleted.');
        } catch (\Throwable $e) {
            if ($started&&!$committed) $db->transRollback();
            try {$this->audit($event+['outcome'=>$committed?'committed_audit_warning':'failed']);} catch (\Throwable $ignored) {}
            return $this->fail($committed?'Deletion committed, but audit completion could not be written. Contact the system administrator.':($e instanceof \DomainException?$e->getMessage():'Deletion could not be confirmed. Refresh and check records before retrying.'));
        }
    }
}
