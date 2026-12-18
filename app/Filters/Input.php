<?php
namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class Input implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        foreach ($request->getGet() as $key=>$value) {
            if (!is_string($value) || mb_strlen($value)>150 ||
                ($key==='page' && !preg_match('/^[1-9]\d{0,6}$/D',$value))) {
                return $this->invalid();
            }
        }
        $path = trim($request->getUri()->getRoutePath(), '/');
        $enums = [
            'category'=>\App\Controllers\Shop::CATEGORIES,
            'status'=>$path==='management/equipment' ? ['Available','Unavailable','Inactive'] : ['confirmed','picked_up','returned','cancelled'],
            'action'=>\App\Controllers\Gear::TYPES,
            'type'=>['rentals','inventory','adjustments'],
            'overdue'=>['1'], 'due_today'=>['1'],
        ];
        foreach ($enums as $key=>$values) {
            if (queryValue($key)!=='' && !in_array(queryValue($key),$values,true)) return $this->invalid();
        }
        $from = queryValue('from');
        $until = queryValue('until');
        if (($from!=='' && !validDay($from)) || ($until!=='' && !validDay($until))
            || ($from && $until && $until<$from)) return $this->invalid();
        foreach (['item','customer','quantity'] as $field) {
            if (queryValue($field)!=='' && !preg_match('/^[1-9]\d{0,17}$/D',queryValue($field))) return $this->invalid();
        }
        foreach ($request->getPost() as $key=>$value) {
            if (!is_string($value) && !in_array($key,['items','selected','quantities'],true)) {
                return $this->invalid();
            }
        }
    }

    private function invalid()
    {
        return service('response')->setStatusCode(400)->setBody(view('errors/html/problem',[
            'status'=>400,'heading'=>'Check your filters','help'=>'Go back and check the fields, date range and search length (up to 150 characters).',
        ]));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
