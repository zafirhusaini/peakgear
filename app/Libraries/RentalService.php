<?php

namespace App\Libraries;

use DomainException;
use DateTimeImmutable;

class RentalService
{
    private $db;
    public function __construct()
    {
        $this->db = db_connect();
    }

    private function requireThat($condition, string $message): void
    {
        if (!$condition) {
            throw new DomainException($message);
        }
    }

    // Load the competing reservations once for an entire catalogue page or cart.
    public function withAvailability(array $items, string $start, string $end): array
    {
        if (!$items) return [];
        $rows = $this->db->table('rental_items i')
            ->select('i.equipment_id,i.quantity,r.pickup_date,r.return_due_date,r.status')
            ->join('rentals r','r.id=i.rental_id')->whereIn('i.equipment_id',array_column($items,'id'))
            ->groupStart()->where('r.status','picked_up')
            ->orGroupStart()->where('r.status','confirmed')->where('r.pickup_date <=',$end)
            ->where('r.return_due_date >=',$start)->groupEnd()->groupEnd()->get()->getResultArray();
        $groups = [];
        foreach ($rows as $row) $groups[$row['equipment_id']][] = $row;
        foreach ($items as &$item) {
            $item['available'] = $item['is_active']
                ? max(0, $this->available($item,$start,$end,$groups[$item['id']] ?? [])) : 0;
        }
        return $items;
    }

    public function available(array $item, string $start, string $end, ?array $reservations = null): int
    {
        $events = [];
        $rows = $reservations ?? $this->db->query("SELECT r.pickup_date,r.return_due_date,r.status,i.quantity
            FROM rentals r JOIN rental_items i ON r.id=i.rental_id
            WHERE i.equipment_id=? AND r.status IN ('confirmed','picked_up')", [$item['id']])->getResultArray();
        foreach ($rows as $r) {
            $first = $r['status'] === 'picked_up' ? $start : max($start, $r['pickup_date']);
            $last = $r['status'] === 'picked_up' && $r['return_due_date'] < date('Y-m-d') ? $end : min($end, $r['return_due_date']);
            if ($last < $first) {
                continue;
            }
            $events[$first] = ($events[$first] ?? 0) + $r['quantity'];
            if ($last < $end) {
                $after = (new DateTimeImmutable($last))->modify('+1 day')->format('Y-m-d');
                $events[$after] = ($events[$after] ?? 0) - $r['quantity'];
            }
        }
        ksort($events);
        $peak = 0;
        $reserved = 0;
        foreach ($events as $delta) {
            $reserved += $delta;
            $peak = max($peak, $reserved);
        }
        return $item['total_stock'] - $item['company_hold_stock'] - $item['damaged_stock'] - $peak;
    }

    // All writers lock equipment in primary-key order before reading rental state.
    public function run(string $action, array $args)
    {
        $this->db->query('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
        if (!$this->db->transException(true)->transBegin()) {
            throw new \RuntimeException('Could not begin rental transaction.');
        }
        try {
            // Booking lines are immutable. Read their keys before taking any locks,
            // then acquire only the involved equipment rows in the same order.
            $ids = match ($action) {
                'book' => array_column($args[3], 'equipment_id'),
                'adjust' => [$args[0]],
                'cancel', 'staff_cancel', 'collect', 'inspect' => array_column(
                    $this->db->table('rental_items')->select('equipment_id')
                        ->where('rental_id', $args[0])->get()->getResultArray(), 'equipment_id'
                ),
                default => throw new DomainException('Unknown operation.'),
            };
            $this->requireThat((bool) $ids, 'No equipment found for this operation.');
            $rows = $this->db->query(
                'SELECT * FROM equipment_items FORCE INDEX (PRIMARY) WHERE id IN ? ORDER BY id FOR UPDATE',
                [$ids]
            )->getResultArray();
            $stock = array_column($rows, null, 'id');
            $result = match ($action) {
                'book' => $this->book($stock, ...$args),
                'adjust' => $this->adjust($stock, ...$args),
                'cancel','staff_cancel','collect','inspect' => $this->transition($action, $stock, ...$args),
                default => throw new DomainException('Unknown operation.')
            };
            if (!$this->db->transStatus() || !$this->db->transCommit()) {
                throw new \RuntimeException('Commit failed');
            }
            return $result;
        } catch (\Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }
    public static function decimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
    }
    private function actor($id, $role)
    {
        $this->requireThat($this->db->table('users')->where(['id' => $id,'role' => $role])->countAllResults() === 1, 'Account permission required.');
    }
    private function book($stock, $user, $start, $end, $items, ?string $review = null)
    {
        $this->actor($user, 'hiker');
        $this->requireThat($items && validDay($start) && validDay($end) && $start >= date('Y-m-d') && $end >= $start, 'Check the rental dates and items.');
        $days = max(1, (new DateTimeImmutable($start))->diff(new DateTimeImmutable($end))->days);
        // A retry of the same server-side review uses the same UNIQUE rental_code,
        // even if PHP crashed after the database commit but before saving the session.
        $code = 'PGR-'.substr(hash('sha256', $user.'|'.($review ?? random_bytes(24))), 0, 24);
        if ($review !== null) {
            $existing = $this->db->table('rentals')->select('id')
                ->where(['rental_code'=>$code, 'user_id'=>$user])->get()->getRowArray();
            if ($existing) return $existing['id'];
        }
        $stock = $this->withAvailability($stock, $start, $end);
        $this->db->table('rentals')->insert(['payment_due_at'=>date('Y-m-d H:i:s',time()+3600),'user_id' => $user,'rental_code' => $code,'pickup_date' => $start,'return_due_date' => $end]);
        $id = $this->db->insertID();
        $total = 0;
        $seen = [];
        foreach ($items as $line) {
            $key = $line['equipment_id'];
            $item = $stock[$key] ?? null;
            $qty = $line['quantity'];
            $this->requireThat($item && $item['is_active'] && !isset($seen[$key]) && is_int($qty) && $qty > 0 && $qty <= $item['available'], 'Selected quantity is unavailable.');
            $seen[$key] = true;
            if (isset($line['rate'])) {
                $this->requireThat($line['rate'] === $item['daily_rate'], 'Rate changed. Review your new total.');
            }
            $rate = (int)str_replace('.', '', $item['daily_rate']);
            $this->requireThat($rate > 0 && $qty <= intdiv(999999999999 - $total, $rate * $days), 'Rental amount exceeds the supported limit.');
            $subtotal = $rate * $days * $qty;
            $total += $subtotal;
            $this->db->table('rental_items')->insert(['rental_id' => $id,'equipment_id' => $key,'quantity' => $qty,'daily_rate' => $item['daily_rate'],'subtotal' => self::decimal($subtotal)]);
        }
        $this->db->table('rentals')->where('id', $id)->update(['total_amount' => self::decimal($total)]);
        return $id;
    }
    private function adjust($stock, $id, $admin, $type, $qty, $reason)
    {
        $this->actor($admin, 'admin');
        $item = $stock[$id] ?? null;
        $changes = ['stock_in' => ['total_stock',1],'stock_out' => ['total_stock',-1],'company_hold' => ['company_hold_stock',1],'company_release' => ['company_hold_stock',-1],'damaged' => ['damaged_stock',1],'repaired' => ['damaged_stock',-1]];
        $this->requireThat($item && isset($changes[$type]) && ctype_digit((string)$qty)
            && $qty > 0 && $qty <= 999999999 && trim($reason) !== '' && mb_strlen($reason) <= 1000, 'Invalid stock adjustment.');
        [$column,$sign] = $changes[$type];
        $item[$column] += $sign * $qty;
        $this->requireThat($item[$column] >= 0 && $item[$column] <= 4294967295, 'Invalid stock quantity.');
        if (in_array($type, ['stock_out','company_hold','damaged'], true)) {
            $this->requireThat($this->available($item, date('Y-m-d'), '9999-12-31') >= 0, 'Adjustment conflicts with existing stock or reservations.');
        }
        $this->db->table('equipment_items')->where('id', $id)->update([$column => $item[$column]]);
        $this->audit($id, $admin, $type, $qty, $reason);
    }
    private function audit($id, $admin, $type, $qty, $reason)
    {
        $this->db->table('stock_adjustments')->insert(['equipment_id' => $id,'admin_id' => $admin,'adjustment_type' => $type,'quantity' => $qty,'reason' => $reason]);
    }
    private function transition($action, $stock, $id, $user, $inspection = [])
    {
        $this->actor($user, $action === 'cancel' ? 'hiker' : 'admin');
        $r = $this->db->query('SELECT * FROM rentals WHERE id=? FOR UPDATE', [$id])->getRowArray();
        $this->requireThat($r && $r['status'] === ($action === 'inspect' ? 'picked_up' : 'confirmed'), 'Rental is ineligible for this action.');
        $now = date('Y-m-d H:i:s');
        $lines = $this->db->table('rental_items')->where('rental_id', $id)->get()->getResultArray();
        if ($action === 'staff_cancel') {
            $reason = trim($inspection['reason'] ?? '');
            $this->requireThat($reason !== '' && mb_strlen($reason) <= 1000, 'Enter a cancellation reason.');
            $note = 'Cancelled by staff #'.$user.' at '.$now.' — '.$reason;
            $remarks = (($r['remarks'] ?? '') !== '' ? $r['remarks']."\n" : '').$note;
            $this->requireThat(strlen($remarks) <= 65535, 'Cancellation note exceeds the available space.');
            $update = ['status'=>'cancelled', 'cancelled_at'=>$now, 'remarks'=>$remarks];
        } elseif ($action === 'cancel') {
            $this->requireThat($r['user_id'] == $user, 'Booking belongs to another account.');
            $update = ['status' => 'cancelled','cancelled_at' => $now];
        } elseif ($action === 'collect') {
            $this->requireThat($lines && date('Y-m-d') >= $r['pickup_date'] && date('Y-m-d') <= $r['return_due_date'], 'Outside collection period.');
            $paid = $this->db->table('payments')->where(['active_rental'=>$id,'status'=>'paid','amount'=>$r['total_amount']])->get()->getRowArray();
            $this->requireThat($paid && ($paid['environment']==='live' || (new StripeCheckout())->mode==='test'),
                'Verified payment is required before collection.');
            $out = $this->db->query("SELECT i.equipment_id, SUM(i.quantity) n
                FROM rental_items i JOIN rentals r ON r.id=i.rental_id
                WHERE i.equipment_id IN ? AND r.status='picked_up' GROUP BY i.equipment_id",
                [array_keys($stock)])->getResultArray();
            $out = array_column($out, 'n', 'equipment_id');
            foreach ($lines as $line) {
                $e = $stock[$line['equipment_id']];
                $usable = $e['total_stock'] - $e['company_hold_stock'] - $e['damaged_stock'];
                $this->requireThat($line['quantity'] <= $usable - ($out[$e['id']] ?? 0), 'Insufficient physical stock.');
            }
            $update = ['status' => 'picked_up','actual_pickup_date' => $now,'collected_by' => $user];
        } else {
            $this->requireThat($lines && count($inspection) === count($lines), 'Inspect every item.');
            foreach ($lines as $line) {
                $key = $line['equipment_id'];
                $entry = $inspection[$key] ?? [];
                $damage = $entry['damaged_qty'] ?? null;
                $this->requireThat(ctype_digit((string)$damage) && $damage <= $line['quantity'], 'Invalid damaged quantity.');
                $notes = $entry['notes'] ?? '';
                $this->requireThat(is_string($notes) && mb_strlen($notes) <= 1000, 'Check inspection notes.');
                $item = $stock[$key];
                $this->requireThat($damage <= $item['total_stock'] - $item['company_hold_stock'] - $item['damaged_stock'], 'Check physical stock before recording damage.');
                $this->db->table('rental_items')->where('id', $line['id'])->update(['returned_qty' => $line['quantity'],'damaged_qty' => $damage,'inspection_notes' => $notes]);
                if ($damage > 0) {
                    $this->db->table('equipment_items')->where('id', $key)->update(['damaged_stock' => $stock[$key]['damaged_stock'] + $damage]);
                    $this->audit($key,$user,'damaged',$damage,'Return '.$r['rental_code'].' '.$notes);
                }
            }
            $update = ['status' => 'returned','actual_return_date' => $now,'returned_by' => $user];
        }
        if ($update['status']==='cancelled') $update['payment_due_at']=null;
        $this->db->table('rentals')->where('id',$id)->update($update);
    }
}
