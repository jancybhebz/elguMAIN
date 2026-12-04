<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RestoreCimsServicesAndReportsPermissions extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('cims_permissions')) {
            return;
        }

        $permissions = [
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

        $hasAdminRole = $this->db->tableExists('user_role')
            && $this->db->table('user_role')->where('id', 1)->countAllResults() > 0;

        foreach ($permissions as $code => $description) {
            $existing = $this->db->table('cims_permissions')->where('permission_code', $code)->get()->getRowArray();
            if ($existing === null) {
                $this->db->table('cims_permissions')->insert([
                    'permission_code' => $code,
                    'description' => $description,
                ]);
                $permissionId = (int) $this->db->insertID();
            } else {
                $permissionId = (int) $existing['id'];
            }

            if ($hasAdminRole && $this->db->tableExists('cims_role_permissions')) {
                $granted = $this->db->table('cims_role_permissions')
                    ->where(['role_id' => 1, 'permission_id' => $permissionId])
                    ->countAllResults() > 0;
                if (! $granted) {
                    $this->db->table('cims_role_permissions')->insert([
                        'role_id' => 1,
                        'permission_id' => $permissionId,
                        'created_at' => gmdate('Y-m-d H:i:s'),
                    ]);
                }
            }
        }

        if ($this->db->tableExists('user_menu') && $this->db->tableExists('user_submenu')) {
            $menu = $this->db->table('user_menu')->where('url', 'cims')->get()->getRowArray();
            if ($menu !== null) {
                $menuId = (int) $menu['id'];
                $submenus = [
                    'relationship-review' => 'Relationship Review',
                    'certificates' => 'Certificates',
                    'appointments' => 'Appointments',
                    'notifications' => 'Notifications',
                    'portal-links' => 'Portal Links',
                    'portal-requests' => 'Portal Requests',
                    'mapping' => 'Household Mapping',
                    'reports' => 'Reports',
                ];
                foreach ($submenus as $url => $title) {
                    $sub = $this->db->table('user_submenu')->where(['menu' => $menuId, 'url' => $url])->get()->getRowArray();
                    if ($sub === null) {
                        $this->db->table('user_submenu')->insert([
                            'menu' => $menuId,
                            'title' => $title,
                            'url' => $url,
                        ]);
                        $submenuId = (int) $this->db->insertID();
                    } else {
                        $submenuId = (int) $sub['id'];
                    }

                    if ($hasAdminRole && $this->db->tableExists('user_access')) {
                        $hasAccess = $this->db->table('user_access')
                            ->where(['role_id' => 1, 'submenu_id' => $submenuId])
                            ->countAllResults() > 0;
                        if (! $hasAccess) {
                            $this->db->table('user_access')->insert([
                                'role_id' => 1,
                                'menu_category_id' => null,
                                'menu_id' => null,
                                'submenu_id' => $submenuId,
                            ]);
                        }
                    }
                }
            }
        }
    }

    public function down()
    {
        // Preserve configured role permissions and menus on rollback.
    }
}
