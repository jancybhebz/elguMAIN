<?php

namespace App\Filters;

use App\Services\Budget\BudgetPolicyService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class BudgetAuthFilter implements FilterInterface
{
    /**
     * Enforces Budget RBAC on /budget routes.
     * Usage in Routes.php: ['filter' => 'budgetAuth:resource,action']
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('isLoggedIn') !== true) {
            return redirect()->to(base_url('login'));
        }

        $resource = (string) ($arguments[0] ?? 'dashboard');
        $action   = strtoupper((string) ($arguments[1] ?? 'R'));

        $policy = new BudgetPolicyService();
        if (! $policy->can($resource, $action)) {
            return $this->denied($request);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function denied(RequestInterface $request): ResponseInterface
    {
        if (method_exists($request, 'isAJAX') && $request->isAJAX()) {
            return service('response')->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Access denied: insufficient Budget Management role permissions.',
            ]);
        }

        return service('response')->setStatusCode(403)->setBody(view('pages/commons/forbidden'));
    }
}
