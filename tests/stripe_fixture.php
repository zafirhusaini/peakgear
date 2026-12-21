<?php
// Isolated HTTP test transport. Load only via auto_prepend_file on the disposable server.
namespace App\Libraries;

if (getenv('PGR_ISOLATED')!=='yes' || (PHP_SAPI!=='cli' && !in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true))
    || !in_array('database.default.database = pgr_v3_test',file(dirname(__DIR__).'/.env',FILE_IGNORE_NEW_LINES),true)) {
    exit(1);
}
putenv('PAYMENTS_MODE=test');
putenv('PAYMENTS_METHODS=card,fpx,grabpay');
putenv('STRIPE_SECRET_KEY=sk_test_'.str_repeat('x',32));
putenv('STRIPE_WEBHOOK_SECRET=whsec_'.str_repeat('y',32));

function curl_init($url) { return (object)['url'=>$url]; }
function curl_setopt_array($handle,$options) { $handle->headers=$options[CURLOPT_HTTPHEADER]; }
function curl_setopt($handle,$option,$value) { parse_str($value,$data); $handle->data=$data; }
function curl_getinfo($handle,$option) { return 200; }
function curl_exec($handle)
{
    $path = parse_url($handle->url,PHP_URL_PATH);
    $data = $handle->data??[];
    if ($path==='/v1/checkout/sessions') {
        $ref=$data['client_reference_id'];
        if (!in_array('Idempotency-Key: '.$ref,$handle->headers,true)) throw new \RuntimeException();
        return json_encode(['id'=>'cs_'.$ref]);
    }
    if ($path==='/v1/refunds') {
        return json_encode(['id'=>'re_'.$data['metadata']['reference'],'status'=>'succeeded','amount'=>(int)$data['amount'],'currency'=>'myr']+$data);
    }
    $ref=explode('/', $path)[4];
    $p=db_connect()->table('payments')->where('transaction_reference',substr($ref,3))->get()->getRowArray();
    $amount=StripeCheckout::cents($p);
    $state=trim(@file_get_contents(WRITEPATH.'cache/payment-fixture')?:'open');
    if (str_ends_with($path,'/expire')) {
        file_put_contents(WRITEPATH.'cache/payment-fixture','expired');
        return json_encode(['id'=>$ref,'status'=>'expired','payment_status'=>'unpaid']);
    }
    $paid=$state==='paid';
    return json_encode(['id'=>$ref,'client_reference_id'=>$p['transaction_reference'],'mode'=>'payment','livemode'=>false,
        'payment_method_types'=>[$p['payment_method']],'currency'=>'myr','amount_total'=>$state==='mismatch'?1:$amount,
        'status'=>$paid?'complete':$state,'payment_status'=>$paid?'paid':'unpaid','url'=>'https://checkout.stripe.com/c/pay/'.$ref,
        'payment_intent'=>['id'=>'pi_'.$ref,'currency'=>'myr','status'=>$paid?'succeeded':'requires_payment_method',
            'metadata'=>['reference'=>$p['transaction_reference']],'amount_received'=>$amount,
            'latest_charge'=>['paid'=>$paid,'captured'=>$paid,'created'=>time(),'payment_method_details'=>['type'=>$p['payment_method']]]]]);
}
