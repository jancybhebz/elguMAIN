<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Settings extends BaseController
{
    public function createRole()
    {
        if (! $this->validate(['inputRoleName' => 'required|max_length[100]|is_unique[user_role.role_name]'])) {
            return redirect()->to(base_url('users'))->withInput();
        }
        $createRole = $this->ApplicationModel->createRole($this->request->getPost(null));
        if ($createRole) {
            session()->setFlashdata('notif_success', '<b>Successfully created role</b> ');
            return redirect()->to(base_url('users'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to create role</b> ');
            return redirect()->to(base_url('users'));
        }
    }

    public function updateRole()
    {
        $roleID = (int) $this->request->getPost('roleID');
        if (! $this->validate([
            'roleID'       => 'required|is_natural_no_zero|is_not_unique[user_role.id]',
            'inputRoleName' => 'required|max_length[100]|is_unique[user_role.role_name,id,' . $roleID . ']',
        ])) {
            return redirect()->to(base_url('users'))->withInput();
        }
        $updateRole = $this->ApplicationModel->updateRole($this->request->getPost(null));
        if ($updateRole) {
            session()->setFlashdata('notif_success', '<b>Successfully update role</b> ');
            return redirect()->to(base_url('users'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to update role</b> ');
            return redirect()->to(base_url('users'));
        }
    }

    public function deleteRole($roleID)
    {
        if (! ctype_digit((string) $roleID) || (int) $roleID === 1) {
            return redirect()->to(base_url('users'));
        }
        $deleteRole = $this->ApplicationModel->deleteRole($roleID);
        if ($deleteRole) {
            session()->setFlashdata('notif_success', '<b>Successfully deleted role</b> ');
            return redirect()->to(base_url('users'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to delete role</b> ');
            return redirect()->to(base_url('users'));
        }
    }

    public function createUser()
    {
        $newPassword = $this->request->getPost('inputPassword');
        if (! is_string($newPassword) || strlen($newPassword) > 72) {
            session()->setFlashdata('notif_error', 'Password must be between 12 and 72 bytes.');
            return redirect()->to(base_url('users'))->withInput();
        }
        if (! $this->validate([
            'inputFullname' => 'required|max_length[255]',
            'inputUsername' => 'required|valid_email|max_length[255]|is_unique[users.username]',
            'inputPassword' => 'required|min_length[12]|max_length[72]',
            'inputRole'     => 'required|is_natural_no_zero|is_not_unique[user_role.id]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to(base_url('users'))->withInput();
        }
        $createUser = $this->ApplicationModel->createUser($this->request->getPost(null, FILTER_UNSAFE_RAW));
        if ($createUser) {
            session()->setFlashdata('notif_success', '<b>Successfully added new user</b> ');
            return redirect()->to(base_url('users'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to add new user</b> ');
            return redirect()->to(base_url('users'));
        }
    }

    public function users()
    {
        $data = array_merge($this->data, [
            'title'     => 'Users Page',
            'Users'     => $this->ApplicationModel->getUser(),
            'UserRole'  => $this->ApplicationModel->getUserRole()
        ]);
        return view('pages/settings/users', $data);
    }

    public function updateUser()
    {
        $userID = (int) $this->request->getPost('userID');
        $newPassword = $this->request->getPost('inputPassword');
        if ($newPassword !== null && (! is_string($newPassword) || strlen($newPassword) > 72)) {
            session()->setFlashdata('notif_error', 'Password must be at most 72 bytes.');
            return redirect()->to(base_url('users'))->withInput();
        }
        if (! $this->validate([
            'userID'        => 'required|is_natural_no_zero|is_not_unique[users.id]',
            'inputFullname' => 'required|max_length[255]',
            'inputUsername' => 'required|valid_email|max_length[255]|is_unique[users.username,id,' . $userID . ']',
            'inputPassword' => 'permit_empty|min_length[12]|max_length[72]',
            'inputRole'     => 'required|is_natural_no_zero|is_not_unique[user_role.id]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to(base_url('users'))->withInput();
        }
        $updateUser = $this->ApplicationModel->updateUser($this->request->getPost(null));
        if ($updateUser) {
            session()->setFlashdata('notif_success', '<b>Successfully update user data</b> ');
            return redirect()->to(base_url('users'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to update user data</b> ');
            return redirect()->to(base_url('users'));
        }
    }

    public function deleteUser($userID)
    {
        if (! ctype_digit((string) $userID) || (int) $userID === (int) session()->get('userID')) {
            return redirect()->to(base_url('users'));
        }
        $deleteUser = $this->ApplicationModel->deleteUser($userID);
        if ($deleteUser) {
            session()->setFlashdata('notif_success', '<b>Successfully delete user</b> ');
            return redirect()->to(base_url('users'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to delete user</b> ');
            return redirect()->to(base_url('users'));
        }
    }

    public function roleAccess()
    {
        $roleValue    = $this->request->getGet('role');
        if (! is_string($roleValue) || ! ctype_digit($roleValue) || (int) $roleValue < 1) {
            return redirect()->to(base_url('users'));
        }
        $role         = (int) $roleValue;
        $userRole     = $this->ApplicationModel->getUserRole($role);
        if (!$userRole) {
            return redirect()->to(base_url('users'));
        }
        $data = array_merge($this->data, [
            'title'             => 'Role Access',
            'MenuCategories'    => $this->ApplicationModel->getMenuCategory(),
            'Menus'             => $this->ApplicationModel->getMenu(),
            'Submenus'          => $this->ApplicationModel->getSubmenu(),
            'UserAccess'        => $this->ApplicationModel->getAccessMenu($role),
            'AccessMap'         => $this->ApplicationModel->getRoleAccessMap((int) $role),
            'role'              => $this->ApplicationModel->getUserRole($role)
        ]);
        return view('pages/settings/role_access', $data);
    }

    public function changeMenuCategoryPermission()
    {
        $data = $this->request->getPost(null);
        if (! $this->validate([
            'roleID' => 'required|is_natural_no_zero|is_not_unique[user_role.id]',
            'menuCategoryID' => 'required|is_natural_no_zero|is_not_unique[user_menu_category.id]',
        ])) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false]);
        }
        $userAccess = $this->ApplicationModel->checkUserMenuCategoryAccess($data);
        if ($userAccess > 0) {
            $changed = $this->ApplicationModel->deleteMenuCategoryPermission($data);
        } else {
            $changed = $this->ApplicationModel->insertMenuCategoryPermission($data);
        }
        return $this->response->setJSON(['ok' => (bool) $changed]);
    }

    public function changeMenuPermission()
    {
        $data = $this->request->getPost(null);
        if (! $this->validate([
            'roleID' => 'required|is_natural_no_zero|is_not_unique[user_role.id]',
            'menuID' => 'required|is_natural_no_zero|is_not_unique[user_menu.id]',
        ])) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false]);
        }
        $userAccess = $this->ApplicationModel->checkUserAccess($data);
        if ($userAccess > 0) {
            $changed = $this->ApplicationModel->deleteMenuPermission($data);
        } else {
            $changed = $this->ApplicationModel->insertMenuPermission($data);
        }
        return $this->response->setJSON(['ok' => (bool) $changed]);
    }

    public function changeSubMenuPermission()
    {
        $data = $this->request->getPost(null);
        if (! $this->validate([
            'roleID' => 'required|is_natural_no_zero|is_not_unique[user_role.id]',
            'submenuID' => 'required|is_natural_no_zero|is_not_unique[user_submenu.id]',
        ])) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false]);
        }
        $userAccess = $this->ApplicationModel->checkUserSubmenuAccess($data);
        if ($userAccess > 0) {
            $changed = $this->ApplicationModel->deleteSubmenuPermission($data);
        } else {
            $changed = $this->ApplicationModel->insertSubmenuPermission($data);
        }
        return $this->response->setJSON(['ok' => (bool) $changed]);
    }

    public function menuManagement()
    {
        $data = array_merge($this->data, [
            'title'             => 'Menu Management',
            'MenuCategories'    => $this->ApplicationModel->getMenuCategory(),
            'Menus'             => $this->ApplicationModel->getMenu(),
            'Submenus'          => $this->ApplicationModel->getSubmenu(),
            'validation'        => $this->validation
        ]);
        return view('pages/settings/menu_management', $data);
    }

    public function createMenuCategory()
    {
        if (! $this->validate([
            'inputMenuCategory' => [
                'rules'     => 'required|max_length[255]|is_unique[user_menu_category.menu_category]',
                'errors'    => [
                    'required'  => 'Menu Category must be required.',
                    'is_unique' => 'Menu Category cannot be same.'
                ]
            ]
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to('menu-management')->withInput();
        }
        $createMenuCategory = $this->ApplicationModel->createMenuCategory($this->request->getPost(null));
        if ($createMenuCategory) {
            session()->setFlashdata('notif_success', '<b>Successfully create menu category</b>');
            return redirect()->to(base_url('menu-management'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to create menu category</b>');
            return redirect()->to(base_url('menu-management'));
        }
    }
    public function updateMenuCategory()
    {
        $categoryID = (int) $this->request->getPost('menuCategoryID');
        if (! $this->validate([
            'menuCategoryID' => 'required|is_natural_no_zero|is_not_unique[user_menu_category.id]',
            'inputMenuCategory' => [
                'rules'     => 'required|max_length[255]|is_unique[user_menu_category.menu_category,id,' . $categoryID . ']',
                'errors'    => [
                    'required'  => 'Menu Category must be required.',
                    'is_unique' => 'Menu Category cannot be same'
                ]
            ]
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to('menu-management')->withInput();
        }
        $updateMenuCategory = $this->ApplicationModel->updateMenuCategory($this->request->getPost(null));
        if ($updateMenuCategory) {
            session()->setFlashdata('notif_success', '<b>Successfully update Menu Category </b> ');
            return redirect()->to(base_url('menu-management'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to update Menu Category </b> ');
            return redirect()->to(base_url('menu-management'));
        }
    }

    public function updateMenu()
    {
        $menuID = (int) $this->request->getPost('menuID');
        if (!$this->validate([
            'menuID' => 'required|is_natural_no_zero|is_not_unique[user_menu.id]',
            'inputMenuCategory2' => 'required|is_natural_no_zero|is_not_unique[user_menu_category.id]',
            'inputMenuTitle' => 'required|max_length[255]|is_unique[user_menu.title,id,' . $menuID . ']',
            'inputMenuIcon' => 'required|alpha_dash|max_length[50]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to('menu-management')->withInput();
        }

        if ($this->ApplicationModel->updateMenu($this->request->getPost(null))) {
            session()->setFlashdata('notif_success', '<b>Successfully updated menu</b>');
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to update menu</b>');
        }
        return redirect()->to(base_url('menu-management'));
    }

    public function createMenu()
    {
        if (!$this->validate([
            'inputMenuCategory2' => [
                'rules'     => 'required|is_natural_no_zero|is_not_unique[user_menu_category.id]',
                'errors'    => [
                    'required'  => 'Menu Category must be required.'
                ]
            ],
            'inputMenuTitle' => [
                'rules'     => 'required|max_length[255]|is_unique[user_menu.title]',
                'errors'    => [
                    'required'  => 'Menu Title must be required.',
                    'is_unique' => 'Menu Title cannot be same'
                ]
            ],
            'inputMenuURL' => [
                'rules'     => 'required|regex_match[/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/]|max_length[100]|is_unique[user_menu.url]',
                'errors'    => [
                    'required'  => 'Menu Url must be required.',
                    'is_unique' => 'Menu Url cannot be same'
                ]
            ],
            'inputMenuIcon' => [
                'rules'     => 'required|alpha_dash|max_length[50]',
                'errors'    => [
                    'required'  => 'Menu Icon must be required.'
                ]
            ]
        ])) {
            return redirect()->to('menu-management')->withInput();
        }

        if ($this->ApplicationModel->createMenu($this->request->getPost(null))) {
            session()->setFlashdata('notif_success', 'Menu created successfully.');
        } else {
            session()->setFlashdata('notif_error', 'Unable to create menu.');
        }

        return redirect()->to(base_url('menu-management'));
    }

    public function createSubMenu()
    {
        if (!$this->validate([
            'inputMenu' => [
                'rules'     => 'required|is_natural_no_zero|is_not_unique[user_menu.id]',
                'errors'    => [
                    'required'  => 'Menu must be required.'
                ]
            ],
            'inputSubmenuTitle' => [
                'rules'     => 'required|max_length[255]|is_unique[user_submenu.title]',
                'errors'    => [
                    'required'  => 'Submenu Title must be required.',
                    'is_unique' => 'Submenu Title cannot be same'
                ]
            ],
            'inputSubmenuURL' => [
                'rules'     => 'required|regex_match[/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/]|max_length[100]|is_unique[user_submenu.url]',
                'errors'    => [
                    'required'  => 'Submenu Url must be required.',
                    'is_unique' => 'Submenu Url cannot be same'
                ]
            ],
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to('menu-management')->withInput();
        }
        $createSubMenu = $this->ApplicationModel->createSubMenu($this->request->getPost(null));
        if ($createSubMenu) {
            session()->setFlashdata('notif_success', '<b>Successfully create submenu </b> ');
            return redirect()->to(base_url('menu-management'));
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to create submenu </b> ');
            return redirect()->to(base_url('menu-management'));
        }
    }

    public function updateSubMenu()
    {
        $submenuID = (int) $this->request->getPost('submenuID');
        if (!$this->validate([
            'submenuID' => 'required|is_natural_no_zero|is_not_unique[user_submenu.id]',
            'inputMenu' => 'required|is_natural_no_zero|is_not_unique[user_menu.id]',
            'inputSubmenuTitle' => 'required|max_length[255]|is_unique[user_submenu.title,id,' . $submenuID . ']',
            'inputSubmenuURL' => 'required|regex_match[/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/]|max_length[100]|is_unique[user_submenu.url,id,' . $submenuID . ']',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to('menu-management')->withInput();
        }

        if ($this->ApplicationModel->updateSubMenu($this->request->getPost(null))) {
            session()->setFlashdata('notif_success', '<b>Successfully updated submenu</b>');
        } else {
            session()->setFlashdata('notif_error', '<b>Failed to update submenu</b>');
        }
        return redirect()->to(base_url('menu-management'));
    }

}
