<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $_request, $arguments = null)
    {
        $session = service('session');
        $role = $session->get('role');

        if ($role === null) {
            return redirect()->to('/login');
        }

        if (! \in_array($role, $arguments ?? [], true)) {
            return redirect()->to($role === 'admin' ? '/admin/dashboard' : '/member/dashboard');
        }

        return null;
    }

    public function after(RequestInterface $_request, ResponseInterface $_response, $arguments = null)
    {
    }
}
