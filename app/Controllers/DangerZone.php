<?php
namespace App\Controllers;

class DangerZone extends Site
{
    private const URL = 'management/danger-zone';
    private const SCOPES = ['bookings','inspections','hikers','equipment','demo','reset'];
    private function fail(string $message)
    {
        return redirect()->to(base_url(self::URL))->with('error',$message);
    }
    private function eligible($db, string $scope): array
    {
        if (in_array($scope,['bookings','inspections','demo','reset'],true)) {
            $sql = "SELECT id,rental_code AS label,status AS detail FROM rentals WHERE status IN ('returned','cancelled')";
            if ($scope==='inspections') $sql .= " AND status='returned'";
            if ($scope==='demo') $sql .= " AND rental_code REGEXP '^PGDEMO-[0-9]+$'";
        } elseif ($scope==='hikers') {
            $sql = "SELECT u.id,u.name AS label,u.email AS detail FROM users u WHERE u.role='hiker' AND NOT EXISTS (SELECT 1 FROM rentals r WHERE r.user_id=u.id OR r.collected_by=u.id OR r.returned_by=u.id) AND NOT EXISTS (SELECT 1 FROM stock_adjustments s WHERE s.admin_id=u.id)";
        } elseif ($scope==='equipment') {
            $sql = "SELECT e.id,e.name AS label,e.item_code AS detail FROM equipment_items e WHERE e.is_active=0 AND e.total_stock=0 AND e.company_hold_stock=0 AND e.damaged_stock=0 AND NOT EXISTS (SELECT 1 FROM rental_items i WHERE i.equipment_id=e.id) AND NOT EXISTS (SELECT 1 FROM stock_adjustments s WHERE s.equipment_id=e.id)";
        } else throw new \DomainException('Invalid record category.');
        return $db->query($sql.' ORDER BY id')->getResultArray();
    }
    private function plan($db, string $scope, array $ids): array
    {
        if (!in_array($scope,self::SCOPES,true)) throw new \DomainException('Invalid category.');
        // Fail closed if a payment subsystem is added later without a retention policy.
        $tables = $db->listTables();
        foreach ($tables as $table) {
            if (preg_match('/payment|transaction|invoice|refund/i',$table)) throw new \DomainException('Financial records detected. A retention policy is required before deletion.');
        }
        if ($scope==='reset' && $db->table('rentals')->whereIn('status',['confirmed','picked_up'])->countAllResults()) throw new \DomainException('Resolve all active and upcoming rentals before resetting operations.');
        $eligible = array_map('strval',array_column($this->eligible($db,$scope),'id'));
        if (in_array($scope,['demo','reset'],true)) $ids=$eligible;
        $ids=array_values(array_unique($ids)); sort($ids,SORT_STRING);
        if (!$ids || count($ids)>5000 || array_diff($ids,$eligible)) throw new \DomainException('No eligible records selected, selection changed, or batch exceeds 5,000 records.');
        $table=match($scope){'hikers'=>'users','equipment'=>'equipment_items',default=>'rentals'};
        $plan=[$table=>$ids];
        if ($table==='rentals') {
            $lines=$db->table('rental_items')->select('id')->whereIn('rental_id',$ids)->orderBy('id')->get()->getResultArray();
            $plan=['rental_items'=>array_map('strval',array_column($lines,'id'))]+$plan;
        }
        return $plan;
    }
    public function index()
    {
        $scope=queryValue('scope');
        if (!in_array($scope,['bookings','inspections','hikers','equipment'],true)) $scope='bookings';
        $db=db_connect(); $rows=$this->eligible($db,$scope);
        $q=mb_substr(queryValue('q'),0,150);
        if ($q!=='') $rows=array_values(array_filter($rows,static fn($r)=>mb_stripos($r['label'].' '.$r['detail'],$q)!==false));
        $count=count($rows); $page=max(1,min((int)ceil($count/25),max(1,(int)queryValue('page'))));
        $rows=array_slice($rows,($page-1)*25,25);
        $review=session('danger_review');
        if ($review && $review['expires']<time()) {session()->remove('danger_review'); $review=null;}
        return $this->page('Danger Zone','management/danger_zone',compact('scope','rows','q','count','page','review'));
    }
    public function preview()
    {
        session()->remove('danger_review');
        $scope=$this->request->getPost('scope');
        $ids=$this->request->getPost('selected')??[];
        if (!is_string($scope)||!is_array($ids)||count($ids)>5000) return $this->fail('Invalid selection.');
        foreach ($ids as $id) if (!is_string($id)||!preg_match('/^[1-9][0-9]{0,17}$/D',$id)) return $this->fail('Invalid record identifier.');
        try {
            $plan=$this->plan(db_connect(),$scope,$ids);
            session()->set('danger_review',['scope'=>$scope,'ids'=>$ids,'plan'=>$plan,'token'=>bin2hex(random_bytes(32)),'expires'=>time()+300,'actor'=>(string)session('uid')]);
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
        if (!$review||$review['expires']<time()||$review['actor']!==(string)session('uid')||!is_string($token)||!hash_equals($review['token'],$token)||$this->request->getPost('confirm')!=='DELETE') return $this->fail('Confirmation expired or incorrect. Review the records again.');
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
                if (!$ids) continue;
                if (!$db->table($table)->whereIn('id',$ids)->delete()||$db->affectedRows()!==count($ids)) throw new \RuntimeException();
            }
            if (!$db->transStatus()||!$db->transCommit()) throw new \RuntimeException();
            $committed=true;
            $this->audit($event+['outcome'=>'committed']);
            return redirect()->to(base_url(self::URL))->with('notice',array_sum(array_map('count',$plan)).' records permanently deleted.');
        } catch (\Throwable $e) {
            if ($started&&!$committed) $db->transRollback();
            try {$this->audit($event+['outcome'=>$committed?'committed_audit_warning':'failed']);} catch (\Throwable $ignored) {}
            return $this->fail($committed?'Deletion committed, but audit completion could not be written. Contact the system administrator.':($e instanceof \DomainException?$e->getMessage():'Deletion could not be confirmed. Refresh and check records before retrying.'));
        }
    }
}
