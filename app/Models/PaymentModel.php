<?php
namespace App\Models;

use CodeIgniter\Model;

class PaymentModel extends Model
{
    protected $table = 'payments';
    protected $allowedFields = []; // Ledger writes belong to PaymentService.
    public const METHODS = ['card'=>'Debit or credit card', 'fpx'=>'FPX online banking', 'grabpay'=>'GrabPay'];
    public const STATUSES = ['pending'=>'Pending','paid'=>'Paid','failed'=>'Failed','refunded'=>'Refunded'];

    public function history(?int $owner = null)
    {
        $q = $this->db->table('payments p')
            ->select('p.*, r.rental_code, r.user_id, r.status AS rental_status, r.return_due_date, r.payment_due_at, u.name AS hiker, f.status AS refund_status, f.updated_at AS refund_date, f.reference AS refund_reference')
            ->join('rentals r', 'r.id=p.rental_id')->join('users u', 'u.id=r.user_id')
            ->join('payment_refunds f', 'f.id=(SELECT MAX(fr.id) FROM payment_refunds fr WHERE fr.payment_id=p.id)', 'left', false);
        if ($owner !== null) $q->where('r.user_id', $owner);
        return $q;
    }
}
