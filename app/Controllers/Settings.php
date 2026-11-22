<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class Settings extends BaseController
{
    public function systemPreferences()
    {
        return view('pages/settings/system_preferences', array_merge($this->data, [
            'title' => 'System Preferences',
            'Offices' => $this->ApplicationModel->getOffices(),
            'Barangays' => $this->ApplicationModel->getBarangays(),
        ]));
    }

    public function createBarangay()
    {
        $data = $this->request->getPost();
        if (! $this->validateBarangay($data)) {
            return redirect()->to(base_url('system-preferences') . '#barangays')->withInput();
        }
        if ($this->ApplicationModel->createBarangay($data)) {
            session()->setFlashdata('notif_success', 'Barangay created.');
        } else {
            session()->setFlashdata('notif_error', 'Barangay could not be created.');
        }
        return redirect()->to(base_url('system-preferences') . '#barangays');
    }

    public function updateBarangay()
    {
        $data = $this->request->getPost();
        $id = (int) ($data['barangayID'] ?? 0);
        if ($id < 1 || $this->ApplicationModel->getBarangay($id) === null) {
            session()->setFlashdata('notif_error', 'Barangay was not found.');
            return redirect()->to(base_url('system-preferences') . '#barangays');
        }
        if (! $this->validateBarangay($data, $id)) {
            return redirect()->to(base_url('system-preferences') . '#barangays')->withInput();
        }
        if ($this->ApplicationModel->updateBarangay($data)) {
            session()->setFlashdata('notif_success', 'Barangay updated.');
        } else {
            session()->setFlashdata('notif_error', 'Barangay could not be updated.');
        }
        return redirect()->to(base_url('system-preferences') . '#barangays');
    }

    public function deleteBarangay($barangayID)
    {
        if (! ctype_digit((string) $barangayID) || $this->ApplicationModel->getBarangay((int) $barangayID) === null) {
            session()->setFlashdata('notif_error', 'Barangay was not found.');
            return redirect()->to(base_url('system-preferences') . '#barangays');
        }
        if ($this->ApplicationModel->deleteBarangay((int) $barangayID)) {
            session()->setFlashdata('notif_success', 'Barangay removed, or deactivated because existing addresses use it.');
        } else {
            session()->setFlashdata('notif_error', 'Barangay could not be removed.');
        }
        return redirect()->to(base_url('system-preferences') . '#barangays');
    }

    private function validateBarangay(array $data, int $exceptID = 0): bool
    {
        $rules = [
            'barangayName' => 'required|max_length[120]',
            'barangayCode' => 'permit_empty|max_length[30]|regex_match[/\\A[0-9A-Za-z._-]+\\z/]',
            'barangayStatus' => 'required|in_list[active,inactive]',
        ];
        if (! $this->validateData($data, $rules)) {
            session()->setFlashdata('notif_error', implode(' ', $this->validator->getErrors()));
            return false;
        }
        if ($this->ApplicationModel->barangayExists((string) $data['barangayName'], (string) ($data['barangayCode'] ?? ''), $exceptID)) {
            session()->setFlashdata('notif_error', 'Barangay name and PSGC code must be unique.');
            return false;
        }
        return true;
    }

    public function createOffice()
    {
        if (! $this->validate([
            'officeName'   => 'required|max_length[150]|is_unique[offices.office_name]',
            'officeStatus' => 'required|in_list[active,inactive]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to(base_url('system-preferences'))->withInput();
        }

        if ($this->ApplicationModel->createOffice($this->request->getPost())) {
            session()->setFlashdata('notif_success', 'Office created.');
        } else {
            session()->setFlashdata('notif_error', 'Office could not be created.');
        }
        return redirect()->to(base_url('system-preferences') . '#offices');
    }

    public function updateOffice()
    {
        $officeID = (int) $this->request->getPost('officeID');
        if (! $this->validate([
            'officeID'     => 'required|is_natural_no_zero|is_not_unique[offices.id]',
            'officeName'   => 'required|max_length[150]|is_unique[offices.office_name,id,' . $officeID . ']',
            'officeStatus' => 'required|in_list[active,inactive]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to(base_url('system-preferences') . '#offices')->withInput();
        }

        if ($this->ApplicationModel->updateOffice($this->request->getPost())) {
            session()->setFlashdata('notif_success', 'Office updated.');
        } else {
            session()->setFlashdata('notif_error', 'Office could not be updated.');
        }
        return redirect()->to(base_url('system-preferences') . '#offices');
    }

    public function deleteOffice($officeID)
    {
        if (! ctype_digit((string) $officeID) || $this->ApplicationModel->getOffice((int) $officeID) === null) {
            session()->setFlashdata('notif_error', 'Office was not found.');
            return redirect()->to(base_url('system-preferences') . '#offices');
        }
        if ($this->ApplicationModel->officeHasUsers((int) $officeID)) {
            session()->setFlashdata('notif_error', 'Reassign accounts before deleting this office.');
            return redirect()->to(base_url('system-preferences') . '#offices');
        }
        if ($this->ApplicationModel->deleteOffice((int) $officeID)) {
            session()->setFlashdata('notif_success', 'Office deleted.');
        } else {
            session()->setFlashdata('notif_error', 'Office could not be deleted.');
        }
        return redirect()->to(base_url('system-preferences') . '#offices');
    }

    public function saveSystemPreferences()
    {
        if (! $this->validate([
            'applicationName' => 'required|max_length[150]',
            'versionNumber'   => 'required|max_length[30]|regex_match[/\\A[a-zA-Z0-9][a-zA-Z0-9.+_-]*\\z/]',
            'footerText'      => 'permit_empty|max_length[500]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to(base_url('system-preferences'))->withInput();
        }

        $current = $this->ApplicationModel->getSystemPreferences();
        $logo = $this->request->getFile('applicationLogo');
        $newLogoPath = null;
        $newFaviconPath = null;
        $createdFiles = [];

        if ($logo !== null && $logo->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $logo->isValid() || $logo->hasMoved() || $logo->getSize() > 2 * 1024 * 1024) {
                session()->setFlashdata('notif_error', 'Choose a valid image no larger than 2 MB.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }

            $imageInfo = @getimagesize($logo->getTempName());
            $allowedMimeTypes = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];
            if ($imageInfo === false || ! in_array($imageInfo['mime'] ?? '', $allowedMimeTypes, true)
                || $imageInfo[0] < 1 || $imageInfo[1] < 1 || $imageInfo[0] > 5000 || $imageInfo[1] > 5000) {
                session()->setFlashdata('notif_error', 'Logo must be a PNG, JPEG, GIF, or WebP image no larger than 5000 × 5000 pixels.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }

            $sourceData = @file_get_contents($logo->getTempName());
            $source = is_string($sourceData) ? @imagecreatefromstring($sourceData) : false;
            if ($source === false) {
                session()->setFlashdata('notif_error', 'The selected logo could not be processed.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }

            $uploadDirectory = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'system';
            if (! is_dir($uploadDirectory) && ! mkdir($uploadDirectory, 0755, true) && ! is_dir($uploadDirectory)) {
                imagedestroy($source);
                session()->setFlashdata('notif_error', 'Logo storage is unavailable.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }

            try {
                $filename = bin2hex(random_bytes(16));
            } catch (\Throwable $exception) {
                imagedestroy($source);
                session()->setFlashdata('notif_error', 'A secure filename could not be generated.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }

            $logoFile = $uploadDirectory . DIRECTORY_SEPARATOR . $filename . '.png';
            $faviconFile = $uploadDirectory . DIRECTORY_SEPARATOR . $filename . '-favicon.png';
            if (! @imagepng($source, $logoFile, 6)) {
                imagedestroy($source);
                @unlink($logoFile);
                session()->setFlashdata('notif_error', 'The logo could not be saved.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }
            $createdFiles[] = $logoFile;

            $favicon = imagecreatetruecolor(64, 64);
            imagealphablending($favicon, false);
            imagesavealpha($favicon, true);
            $transparent = imagecolorallocatealpha($favicon, 255, 255, 255, 127);
            imagefill($favicon, 0, 0, $transparent);
            $scale = min(64 / imagesx($source), 64 / imagesy($source));
            $width = max(1, (int) round(imagesx($source) * $scale));
            $height = max(1, (int) round(imagesy($source) * $scale));
            imagecopyresampled($favicon, $source, (64 - $width) >> 1, (64 - $height) >> 1, 0, 0, $width, $height, imagesx($source), imagesy($source));
            $faviconSaved = @imagepng($favicon, $faviconFile, 6);
            imagedestroy($source);
            imagedestroy($favicon);
            if (! $faviconSaved) {
                @unlink($logoFile);
                session()->setFlashdata('notif_error', 'The favicon could not be generated.');
                return redirect()->to(base_url('system-preferences'))->withInput();
            }
            $createdFiles[] = $faviconFile;
            $newLogoPath = 'uploads/system/' . $filename . '.png';
            $newFaviconPath = 'uploads/system/' . $filename . '-favicon.png';
        }

        $updated = $this->ApplicationModel->updateSystemPreferences([
            'application_name' => trim((string) $this->request->getPost('applicationName')),
            'version_number'   => trim((string) $this->request->getPost('versionNumber')),
            'footer_text'      => trim((string) $this->request->getPost('footerText')),
            'logo_path'        => $newLogoPath ?? $current['logo_path'],
            'favicon_path'     => $newFaviconPath ?? $current['favicon_path'],
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);

        if (! $updated) {
            foreach ($createdFiles as $createdFile) {
                @unlink($createdFile);
            }
            session()->setFlashdata('notif_error', 'System preferences could not be saved.');
            return redirect()->to(base_url('system-preferences'))->withInput();
        }

        if ($newLogoPath !== null) {
            foreach ([$current['logo_path'], $current['favicon_path']] as $oldPath) {
                if (is_string($oldPath) && preg_match('/\Auploads\/system\/[a-f0-9]{32}(?:-favicon)?\.png\z/', $oldPath) === 1) {
                    $oldFile = FCPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $oldPath);
                    if (is_file($oldFile)) {
                        @unlink($oldFile);
                    }
                }
            }
        }

        session()->setFlashdata('notif_success', 'System preferences saved.');
        return redirect()->to(base_url('system-preferences'));
    }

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
            'inputOffice'   => 'required|is_natural_no_zero|is_not_unique[offices.id]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to(base_url('users'))->withInput();
        }
        $office = $this->ApplicationModel->getOffice((int) $this->request->getPost('inputOffice'));
        if ($office === null || $office['status'] !== 'active') {
            session()->setFlashdata('notif_error', 'Choose an active office for this account.');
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
            'UserRole'  => $this->ApplicationModel->getUserRole(),
            'Offices'   => $this->ApplicationModel->getOffices(true),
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
            'inputOffice'   => 'required|is_natural_no_zero|is_not_unique[offices.id]',
        ])) {
            session()->setFlashdata('notif_error', implode(' ', $this->validation->getErrors()));
            return redirect()->to(base_url('users'))->withInput();
        }
        $office = $this->ApplicationModel->getOffice((int) $this->request->getPost('inputOffice'));
        if ($office === null || $office['status'] !== 'active') {
            session()->setFlashdata('notif_error', 'Choose an active office for this account.');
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
