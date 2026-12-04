<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CimsReferenceSeeder extends Seeder
{
    private array $permissions = [
        'cims.dashboard.view' => 'View CIMS dashboard',
        'cims.citizens.view' => 'View citizen records',
        'cims.citizens.create' => 'Register citizen records',
        'cims.citizens.update' => 'Update citizen records',
        'cims.citizens.archive' => 'Archive citizen records',
        'cims.households.view' => 'View household records',
        'cims.households.manage' => 'Create and manage household records',
        'cims.households.transfer' => 'Transfer members and change household heads',
        'cims.classifications.view' => 'View classification assignments',
        'cims.classifications.manage' => 'Assign citizen classifications',
        'cims.permissions.manage' => 'Manage CIMS role permissions',
        'cims.audit.view' => 'View CIMS audit history',
        'cims.imports.manage' => 'Stage, validate and post citizen CSV imports',
        'cims.exports.manage' => 'Export filtered citizen registry data',
        'cims.cbms.view' => 'View CBMS rounds and household observations',
        'cims.cbms.manage' => 'Create CBMS rounds and collect household observations',
        'cims.cbms.review' => 'Review CBMS household observations',
        'cims.verification.view' => 'View the citizen verification queue',
        'cims.verification.review' => 'Review citizen verification requests',
        'cims.documents.view' => 'View document review metadata and approved files',
        'cims.documents.upload' => 'Upload private supporting documents',
        'cims.documents.scan' => 'Record approved private document scan results',
        'cims.documents.review' => 'Approve or reject scanned supporting documents',
        'cims.identification.manage' => 'Store encrypted identification references',
        'cims.identification.view' => 'View identification reference metadata',
        'cims.identity.duplicates.view' => 'View identity duplicate candidates',
        'cims.identity.duplicates.scan' => 'Run candidate duplicate matching',
        'cims.identity.duplicates.review' => 'Review duplicate candidate decisions',
        'cims.identity.merge.request' => 'Request an approved duplicate merge',
        'cims.identity.merge.approve' => 'Approve duplicate merge requests',
        'cims.identity.merge.execute' => 'Execute separately approved duplicate merges',
        'cims.relationships.view' => 'View citizen relationships',
        'cims.relationships.manage' => 'Record citizen relationships',
        'cims.relationships.review' => 'Verify citizen relationships',
        'cims.qr.manage' => 'Issue and revoke CIMS QR credentials',
        'cims.portal.links.review' => 'Review citizen portal account link requests',
        'cims.portal.requests.review' => 'Review citizen portal profile and privacy requests',
        'cims.certificates.view' => 'View citizen certificate requests',
        'cims.certificates.manage' => 'Manage certificate types and workflows',
        'cims.certificates.approve' => 'Approve or reject certificate requests',
        'cims.certificates.issue' => 'Issue approved citizen certificates',
        'cims.certificates.activate' => 'Activate certificate issuance types',
        'cims.appointments.view' => 'View citizen appointments',
        'cims.appointments.manage' => 'Check in and manage citizen appointments',
        'cims.appointments.configure' => 'Configure appointment services and schedules',
        'cims.notifications.manage' => 'Send and manage CIMS citizen notifications',
        'cims.gis.view' => 'View household mapping and coordinates',
        'cims.gis.manage' => 'Record household GIS coordinates',
        'cims.reports.view' => 'View and export CIMS demographic and classification reports',
    ];

    public function run()
    {
        $this->db->transBegin();
        try {
            $this->seedPaeteBarangays();
            $groups = [
                'residency' => ['name' => 'Residency', 'values' => ['permanent' => 'Permanent', 'temporary' => 'Temporary', 'non_resident' => 'Non-resident']],
                'civil_status' => ['name' => 'Civil Status', 'values' => ['single' => 'Single', 'married' => 'Married', 'widowed' => 'Widowed', 'separated' => 'Separated']],
                'employment' => ['name' => 'Employment', 'values' => ['employed' => 'Employed', 'self_employed' => 'Self-employed', 'unemployed' => 'Unemployed', 'student' => 'Student', 'retired' => 'Retired']],
                'education' => ['name' => 'Educational Attainment', 'values' => ['elementary' => 'Elementary', 'secondary' => 'Secondary', 'vocational' => 'Vocational', 'tertiary' => 'Tertiary', 'postgraduate' => 'Postgraduate']],
                'social_sector' => ['name' => 'Social Sector', 'values' => ['senior_citizen' => 'Senior citizen', 'pwd' => 'Person with disability', 'solo_parent' => 'Solo parent']],
                'household_relationship' => ['name' => 'Household Relationship', 'values' => ['head' => 'Head', 'spouse' => 'Spouse', 'child' => 'Child', 'parent' => 'Parent', 'guardian' => 'Guardian', 'dependent' => 'Dependent', 'member' => 'Member']],
            ];
            foreach ($groups as $code => $definition) {
                $group = $this->db->table('cims_classification_groups')->where('code', $code)->get()->getRowArray();
                if ($group === null) {
                    $this->db->table('cims_classification_groups')->insert([
                        'code' => $code, 'name' => $definition['name'], 'is_multiple' => 1, 'active' => 1,
                        'created_at' => gmdate('Y-m-d H:i:s'),
                    ]);
                    $groupId = (int) $this->db->insertID();
                } else {
                    $groupId = (int) $group['id'];
                }
                foreach ($definition['values'] as $valueCode => $label) {
                    $exists = $this->db->table('cims_classifications')->where(['group_id' => $groupId, 'code' => $valueCode])->countAllResults() > 0;
                    if (! $exists) {
                        $this->db->table('cims_classifications')->insert([
                            'group_id' => $groupId, 'code' => $valueCode, 'name' => $label, 'active' => 1,
                            'created_at' => gmdate('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }

            $permissionIds = [];
            foreach ($this->permissions as $code => $description) {
                $permission = $this->db->table('cims_permissions')->where('permission_code', $code)->get()->getRowArray();
                if ($permission === null) {
                    $this->db->table('cims_permissions')->insert(['permission_code' => $code, 'description' => $description]);
                    $permissionIds[$code] = (int) $this->db->insertID();
                } else {
                    $permissionIds[$code] = (int) $permission['id'];
                }
            }
            $this->removeRetiredPermissions();

            $category = $this->db->table('user_menu_category')->where('menu_category', 'CIMS')->get()->getRowArray();
            if ($category === null) {
                $this->db->table('user_menu_category')->insert(['menu_category' => 'CIMS']);
                $categoryId = (int) $this->db->insertID();
            } else {
                $categoryId = (int) $category['id'];
            }
            $menu = $this->db->table('user_menu')->where('url', 'cims')->get()->getRowArray();
            if ($menu === null) {
                $this->db->table('user_menu')->insert([
                    'menu_category' => $categoryId, 'title' => 'Registry', 'url' => 'cims', 'icon' => 'users', 'parent' => 1,
                ]);
                $menuId = (int) $this->db->insertID();
            } else {
                $menuId = (int) $menu['id'];
            }
            $this->removeRetiredSubmenus($menuId);
            $hasAdministratorRole = $this->db->table('user_role')->where('id', 1)->countAllResults() > 0;
            foreach ([
                'dashboard' => 'Dashboard', 'citizens' => 'Citizen Registry', 'households' => 'Households',
                'classifications' => 'Classifications', 'permissions' => 'Role Permissions', 'audit' => 'Audit Log',
                'verification' => 'Verification Queue', 'documents' => 'Supporting Documents', 'duplicates' => 'Duplicate Review',
                'merges' => 'Merge Review', 'relationship-review' => 'Relationship Review',
                'certificates' => 'Certificates', 'appointments' => 'Appointments', 'notifications' => 'Notifications',
                'portal-links' => 'Portal Links', 'portal-requests' => 'Portal Requests',
                'imports' => 'Citizen Imports', 'cbms' => 'CBMS Rounds', 'mapping' => 'Household Mapping', 'reports' => 'Reports',
            ] as $url => $title) {
                $submenu = $this->db->table('user_submenu')->where(['menu' => $menuId, 'url' => $url])->get()->getRowArray();
                if ($submenu === null) {
                    $this->db->table('user_submenu')->insert(['menu' => $menuId, 'title' => $title, 'url' => $url]);
                    $submenuId = (int) $this->db->insertID();
                } else {
                    $submenuId = (int) $submenu['id'];
                }
                if ($hasAdministratorRole) {
                    $this->grantMenuAccess(1, 'submenu_id', $submenuId);
                }
            }
            if ($hasAdministratorRole) {
                $this->grantMenuAccess(1, 'menu_category_id', $categoryId);
                $this->grantMenuAccess(1, 'menu_id', $menuId);
            }

            if ($hasAdministratorRole) {
                foreach ($permissionIds as $permissionId) {
                    $exists = $this->db->table('cims_role_permissions')->where(['role_id' => 1, 'permission_id' => $permissionId])->countAllResults() > 0;
                    if (! $exists) {
                        $this->db->table('cims_role_permissions')->insert([
                            'role_id' => 1, 'permission_id' => $permissionId, 'created_at' => gmdate('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('CIMS reference seed failed.');
            }
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function seedPaeteBarangays(): void
    {
        $barangays = [
            ['0403418001', 'Bagumbayan'], ['0403418002', 'Bangkusay'], ['0403418003', 'Ermita'],
            ['0403418004', 'Ibaba del Norte'], ['0403418005', 'Ibaba del Sur'],
            ['0403418006', 'Ilaya del Norte'], ['0403418007', 'Ilaya del Sur'],
            ['0403418008', 'Maytoong'], ['0403418009', 'Quinale'],
        ];
        foreach ($barangays as [$code, $name]) {
            $existing = $this->db->table('cims_barangays')->groupStart()
                ->where('official_code', $code)->orWhere('name', $name)->groupEnd()->get()->getRowArray();
            if ($existing === null) {
                $this->db->table('cims_barangays')->insert([
                    'official_code' => $code, 'name' => $name, 'active' => 1, 'created_at' => gmdate('Y-m-d H:i:s'),
                ]);
            } elseif (empty($existing['official_code']) && $existing['name'] === $name) {
                $this->db->table('cims_barangays')->where('id', $existing['id'])->update([
                    'official_code' => $code, 'updated_at' => gmdate('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    private function grantMenuAccess(int $roleId, string $column, int $id): void
    {
        $exists = $this->db->table('user_access')->where(['role_id' => $roleId, $column => $id])->countAllResults() > 0;
        if (! $exists) {
            $this->db->table('user_access')->insert([
                'role_id' => $roleId, 'menu_category_id' => null, 'menu_id' => null, 'submenu_id' => null, $column => $id,
            ]);
        }
    }

    private function removeRetiredSubmenus(int $menuId): void
    {
        $retired = ['surveys', 'assistance', 'assistance/mine', 'integrations'];
        $query = $this->db->table('user_submenu')->select('id')->where('menu', $menuId)->whereIn('url', $retired)->get();
        $ids = array_map('intval', array_column($query->getResultArray(), 'id'));
        if ($ids === []) return;
        $this->db->table('user_access')->whereIn('submenu_id', $ids)->delete();
        $this->db->table('user_submenu')->whereIn('id', $ids)->delete();
    }

    private function removeRetiredPermissions(): void
    {
        $retired = [
            'cims.surveys.manage', 'cims.surveys.collect', 'cims.surveys.review',
            'cims.assistance.manage', 'cims.assistance.apply', 'cims.assistance.review', 'cims.assistance.approve', 'cims.assistance.release',
            'cims.integration.manage',
        ];
        $rows = $this->db->table('cims_permissions')->select('id')->whereIn('permission_code', $retired)->get()->getResultArray();
        $ids = array_map('intval', array_column($rows, 'id'));
        if ($ids === []) return;
        $this->db->table('cims_role_permissions')->whereIn('permission_id', $ids)->delete();
        $this->db->table('cims_permissions')->whereIn('id', $ids)->delete();
    }
}
