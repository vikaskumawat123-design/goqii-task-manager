<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ApiCsrfFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $expected = session()->get('api_csrf_token');
        $provided = $request->getHeaderLine('X-CSRF-TOKEN');

        if (! is_string($expected) || $expected === '' || $provided === '' || ! hash_equals($expected, $provided)) {
            return service('response')->noCache()->setStatusCode(403)->setJSON(['message' => 'CSRF token is missing or invalid. Refresh the page and try again.']);
        }
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
