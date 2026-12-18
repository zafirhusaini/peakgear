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
        foreach ($request->getPost() as $key=>$value) {
            if (!is_string($value) && !in_array($key,['items','selected','quantities'],true)) {
                return $this->invalid();
            }
        }
    }

    private function invalid()
    {
        return service('response')->setStatusCode(400)->setBody('Invalid form or filter. Return to the previous page and try again.');
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
