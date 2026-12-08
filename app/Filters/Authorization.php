<?php

namespace App\Filters;

use App\Models\ApplicationModel;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

class Authorization implements FilterInterface
{
    /**
     * Do whatever processing this filter needs to do.
     * By default it should not return anything during
     * normal execution. However, when an abnormal state
     * is found, it should return an instance of
     * CodeIgniter\HTTP\Response. If it does, script
     * execution will end and that Response will be
     * sent back to the client, allowing for error pages,
     * redirects, etc.
     *
     * @param RequestInterface $request
     * @param array|null       $arguments
     *
     * @return RequestInterface|ResponseInterface|string|void
     */

    protected $ApplicationModel;
    public function before(RequestInterface $request, $arguments = null)
    {
        // CIMS and FreePBX admin routes use module/action-level permissions rather than menu-segment lookup.
        $path = trim($request->getUri()->getPath(), '/');
        if (preg_match('~(?:^|/)api/v1/cims(?:/|$)~', $path) === 1
            || preg_match('~(?:^|/)(?:admin/pbx(?:/|$)|miso(?:/|$)|citizen-portal(?:/|$)|cims/verify(?:/|$)|cims/certificates/verify(?:/|$)|social-welfare/verify(?:/|$))~', $path) === 1) {
            return;
        }

        $uri                     = service('uri');
        $this->ApplicationModel  = new ApplicationModel();
        $segment                 = $uri->getSegment(1);

        if ($segment) {
            $menu         = $this->ApplicationModel->getMenuByUrl($segment);
            if (! $menu) {
                return service('response')->setStatusCode(404)->setBody(view('errors/html/error_404', ['message' => 'Page not found.']));
            }

            $roleIds = ApplicationModel::resolveSessionRoleIds();
            $dataAccess = [
                'roleID' => $roleIds,
                'menuID' => $menu['id'],
            ];
            if (! $this->ApplicationModel->checkUserAccess($dataAccess)) {
                return redirect()->to(base_url('blocked'));
            }

            $subsegment = $uri->getSegment(2);
            if ($subsegment !== null && $subsegment !== '') {
                $submenu = $this->ApplicationModel->getSubmenuByUrl((int) $menu['id'], $subsegment);
                if ($submenu !== null && ! $this->ApplicationModel->checkUserSubmenuAccess([
                    'roleID'    => $roleIds,
                    'submenuID' => $submenu['id'],
                ])) {
                    return redirect()->to(base_url('blocked'));
                }
            }
        }
    }

    /**
     * Allows After filters to inspect and modify the response
     * object as needed. This method does not allow any way
     * to stop execution of other after filters, short of
     * throwing an Exception or Error.
     *
     * @param RequestInterface  $request
     * @param ResponseInterface $response
     * @param array|null        $arguments
     *
     * @return ResponseInterface|void
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        //
    }
}
