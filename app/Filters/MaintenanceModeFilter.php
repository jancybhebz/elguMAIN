<?php

namespace App\Filters;

use App\Models\ApplicationModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class MaintenanceModeFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $path = trim($request->getUri()->getPath(), '/');
        if ($path === '' || preg_match('~^(?:login|logout|auth(?:/|$)|blocked|transactions/verify|documents/verify)~', $path) === 1) {
            return null;
        }

        $prefs = (new ApplicationModel())->getSystemPreferences();
        if ((int) ($prefs['maintenance_mode'] ?? 0) !== 1) {
            return null;
        }

        $roleIds = ApplicationModel::resolveSessionRoleIds();
        if (in_array(1, $roleIds, true)) {
            return null;
        }

        $msg = trim((string) ($prefs['maintenance_message'] ?? '')) ?: 'The system is currently undergoing scheduled maintenance. Please check back shortly.';
        return service('response')->setStatusCode(503)->setBody(view('errors/html/error_503', ['message' => $msg]));
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
