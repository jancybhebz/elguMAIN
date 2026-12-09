<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RegisterTtsMenuAndRolePermissions extends Migration
{
    public function up(): void
    {
        $tableAttributes = [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ];

        // 1. tts_permissions
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'permission_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'permission_label' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => false,
            ],
            'description' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('permission_code', 'uq_tts_permissions_code');
        $this->forge->createTable('tts_permissions', true, $tableAttributes);

        // 2. tts_role_permissions
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'role_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'permission_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['role_id', 'permission_id'], 'uq_tts_role_perm');
        $this->forge->addForeignKey('permission_id', 'tts_permissions', 'id', 'CASCADE', 'CASCADE', 'fk_tts_role_perm_id');
        $this->forge->createTable('tts_role_permissions', true, $tableAttributes);

        $now = date('Y-m-d H:i:s');

        // 3. Seed canonical TTS permissions
        $permissions = [
            ['permission_code' => 'tts.studio.access',    'permission_label' => 'Access TTS Studio',               'description' => 'Open Voice Synthesis Studio and view synthesis history/status.'],
            ['permission_code' => 'tts.synthesize.sync',  'permission_label' => 'Synthesize Short Clips (Sync)',   'description' => 'Run synchronous short-form TTS synthesis and voice auditions.'],
            ['permission_code' => 'tts.synthesize.queue', 'permission_label' => 'Synthesize Long Scripts (Queue)', 'description' => 'Enqueue long-form multi-chunk TTS jobs and cancel queued jobs.'],
            ['permission_code' => 'tts.presets.personal', 'permission_label' => 'Manage Personal Voice Presets',   'description' => 'Create and use personal voice presets.'],
            ['permission_code' => 'tts.presets.shared',   'permission_label' => 'Manage Shared Office Presets',    'description' => 'Create shared presets visible across all LGU offices.'],
            ['permission_code' => 'tts.lexicon.personal', 'permission_label' => 'Manage Personal Pronunciation Rules', 'description' => 'Create, toggle, and test personal pronunciation rules.'],
            ['permission_code' => 'tts.lexicon.global',   'permission_label' => 'Manage Global LGU Lexicon',       'description' => 'Create, toggle, and delete global pronunciation rules.'],
            ['permission_code' => 'tts.audio.download',   'permission_label' => 'Stream & Download Audio',         'description' => 'Stream waveform previews and download synthesized audio files.'],
            ['permission_code' => 'tts.audio.delete',     'permission_label' => 'Delete Audio Generations',        'description' => 'Delete synthesized audio files and history entries.'],
            ['permission_code' => 'tts.settings.manage',  'permission_label' => 'Manage TTS Engine & Quotas',      'description' => 'Configure Kokoro/Piper/FFmpeg endpoints, thresholds, and quotas.'],
            ['permission_code' => 'tts.audit.view',       'permission_label' => 'View All Jobs & Audit Logs',      'description' => 'Inspect jobs and audit events across all users.'],
        ];

        foreach ($permissions as $perm) {
            $existing = $this->db->table('tts_permissions')
                ->where('permission_code', $perm['permission_code'])
                ->get()
                ->getRowArray();

            if ($existing === null) {
                $perm['created_at'] = $now;
                $this->db->table('tts_permissions')->insert($perm);
            }
        }

        // 4. Grant all TTS permissions to System Administrator (role_id = 1)
        if ($this->db->tableExists('user_role') && $this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
            $allPerms = $this->db->table('tts_permissions')->get()->getResultArray();
            foreach ($allPerms as $perm) {
                $exists = $this->db->table('tts_role_permissions')
                    ->where('role_id', 1)
                    ->where('permission_id', (int) $perm['id'])
                    ->countAllResults();

                if ($exists === 0) {
                    $this->db->table('tts_role_permissions')->insert([
                        'role_id'       => 1,
                        'permission_id' => (int) $perm['id'],
                        'created_at'    => $now,
                    ]);
                }
            }
        }

        // 5. Register Menu Management entries (user_menu_category, user_menu, user_submenu, user_access)
        if ($this->db->tableExists('user_menu_category') && $this->db->tableExists('user_menu')) {
            $category = $this->db->table('user_menu_category')->where('menu_category', 'Communications & Media')->get()->getRowArray();
            if ($category === null) {
                $this->db->table('user_menu_category')->insert(['menu_category' => 'Communications & Media']);
                $categoryId = (int) $this->db->insertID();
            } else {
                $categoryId = (int) $category['id'];
            }

            $menu = $this->db->table('user_menu')->where('url', 'tts')->get()->getRowArray();
            if ($menu === null) {
                $this->db->table('user_menu')->insert([
                    'menu_category' => $categoryId,
                    'title'         => 'Voice TTS Studio',
                    'url'           => 'tts',
                    'icon'          => 'volume-2',
                    'parent'        => 1,
                ]);
                $menuId = (int) $this->db->insertID();
            } else {
                $menuId = (int) $menu['id'];
            }

            $submenuIds = [];
            if ($this->db->tableExists('user_submenu')) {
                $submenus = [
                    ['title' => 'Synthesis Studio',          'url' => 'voice-studio'],
                    ['title' => 'Pronunciation Lexicon',     'url' => 'tts-lexicon'],
                    ['title' => 'TTS Engine & Quota Settings', 'url' => 'tts-settings'],
                ];

                foreach ($submenus as $sub) {
                    $existingSub = $this->db->table('user_submenu')
                        ->groupStart()
                        ->where('url', $sub['url'])
                        ->orWhere('title', $sub['title'])
                        ->groupEnd()
                        ->get()
                        ->getRowArray();

                    if ($existingSub === null) {
                        $this->db->table('user_submenu')->insert([
                            'menu'  => $menuId,
                            'title' => $sub['title'],
                            'url'   => $sub['url'],
                        ]);
                        $submenuIds[] = (int) $this->db->insertID();
                    } else {
                        $submenuIds[] = (int) $existingSub['id'];
                    }
                }
            }

            if ($this->db->tableExists('user_access')) {
                $roleId = 1;
                if ($this->db->table('user_access')->where(['role_id' => $roleId, 'menu_category_id' => $categoryId])->countAllResults() === 0) {
                    $this->db->table('user_access')->insert(['role_id' => $roleId, 'menu_category_id' => $categoryId]);
                }
                if ($this->db->table('user_access')->where(['role_id' => $roleId, 'menu_id' => $menuId])->countAllResults() === 0) {
                    $this->db->table('user_access')->insert(['role_id' => $roleId, 'menu_id' => $menuId]);
                }
                foreach ($submenuIds as $submenuId) {
                    if ($this->db->table('user_access')->where(['role_id' => $roleId, 'submenu_id' => $submenuId])->countAllResults() === 0) {
                        $this->db->table('user_access')->insert(['role_id' => $roleId, 'submenu_id' => $submenuId]);
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('user_menu')) {
            $menu = $this->db->table('user_menu')->where('url', 'tts')->get()->getRowArray();
            if ($menu !== null) {
                $menuId = (int) $menu['id'];
                if ($this->db->tableExists('user_access')) {
                    $this->db->table('user_access')->where('menu_id', $menuId)->delete();
                    if ($this->db->tableExists('user_submenu')) {
                        $subs = $this->db->table('user_submenu')->select('id')->where('menu', $menuId)->get()->getResultArray();
                        $subIds = array_map(static fn (array $r): int => (int) $r['id'], $subs);
                        if ($subIds !== []) {
                            $this->db->table('user_access')->whereIn('submenu_id', $subIds)->delete();
                        }
                    }
                }
                if ($this->db->tableExists('user_submenu')) {
                    $this->db->table('user_submenu')->where('menu', $menuId)->delete();
                }
                $this->db->table('user_menu')->where('id', $menuId)->delete();
            }
        }

        $this->forge->dropTable('tts_role_permissions', true);
        $this->forge->dropTable('tts_permissions', true);
    }
}
