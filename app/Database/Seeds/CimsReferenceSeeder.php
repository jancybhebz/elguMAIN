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
        'cims.portal.links.review' => 'Review citizen portal account link requests',
        'cims.portal.requests.review' => 'Review portal profile and data requests',
        'cims.qr.manage' => 'Issue and revoke CIMS QR credentials',
        'cims.certificates.view' => 'View certificate requests and issuance ledger',
        'cims.certificates.manage' => 'Configure approved certificate types and templates',
        'cims.certificates.approve' => 'Approve or reject certificate requests',
        'cims.certificates.issue' => 'Issue and revoke approved certificates',
        'cims.certificates.activate' => 'Activate certificate types approved by their issuing office',
        'cims.appointments.view' => 'View appointment schedules and bookings',
        'cims.appointments.manage' => 'Manage appointment bookings and check-ins',
        'cims.appointments.configure' => 'Configure appointment services and slots',
        'cims.notifications.manage' => 'View notification delivery status',
        'cims.surveys.manage' => 'Build and assign household surveys',
        'cims.surveys.collect' => 'Collect and submit assigned household surveys',
        'cims.surveys.review' => 'Review submitted household surveys',
        'cims.assistance.manage' => 'Configure social assistance programs',
        'cims.assistance.apply' => 'Submit social assistance applications',
        'cims.assistance.review' => 'Review assistance applications',
        'cims.assistance.approve' => 'Approve assistance applications',
        'cims.assistance.release' => 'Record approved assistance releases',
        'cims.gis.view' => 'View restricted household mapping data',
        'cims.gis.manage' => 'Record and correct restricted household locations',
        'cims.integration.manage' => 'Manage integration clients and event reconciliation',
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
            $hasAdministratorRole = $this->db->table('user_role')->where('id', 1)->countAllResults() > 0;
            foreach ([
                'dashboard' => 'Dashboard', 'citizens' => 'Citizen Registry', 'households' => 'Households',
                'classifications' => 'Classifications', 'permissions' => 'Role Permissions', 'audit' => 'Audit Log',
                'verification' => 'Verification Queue', 'documents' => 'Supporting Documents', 'duplicates' => 'Duplicate Review',
                'merges' => 'Merge Review', 'relationship-review' => 'Relationship Review', 'portal-links' => 'Portal Link Review',
                'portal-requests' => 'Portal Requests', 'certificates' => 'Certificates', 'appointments' => 'Appointments', 'notifications' => 'Notifications',
                'surveys' => 'Field Surveys', 'assistance' => 'Social Assistance', 'assistance/mine' => 'My Applications', 'mapping' => 'Household Mapping', 'integrations' => 'Integrations',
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
}
