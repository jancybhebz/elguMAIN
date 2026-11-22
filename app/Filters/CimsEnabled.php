<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class CimsEnabled implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! filter_var(env('CIMS_ENABLED', true), FILTER_VALIDATE_BOOLEAN)) {
            return service('response')->setStatusCode(404)->setBody('<h1>Not found</h1>');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
