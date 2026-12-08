<?php

namespace App\Filters;

use App\Models\PbxPermissionModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PbxPermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $required = array_values(array_filter(array_map('trim', (array) ($arguments ?? []))));
        if ($required === []) {
            return $this->denied($request);
        }

        $permModel = new PbxPermissionModel();
        if (! $permModel->userHasAny($required)) {
            return $this->denied($request);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function denied(RequestInterface $request): ResponseInterface
    {
        $path = ltrim($request->getUri()->getPath(), '/');
        if ($request->isAJAX() || str_starts_with($path, 'api/') || str_contains($path, '/pbx/api/')) {
            return service('response')->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'You do not have permission to perform this PBX action.',
            ]);
        }

        return service('response')->setStatusCode(403)->setBody(view('pages/commons/forbidden'));
    }
}
