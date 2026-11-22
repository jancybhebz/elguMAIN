<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class Users extends Seeder
{
	public function run()
	{
		$adminPassword = (string) env('INITIAL_ADMIN_PASSWORD');
		if (strlen($adminPassword) < 12 || strlen($adminPassword) > 72) {
			throw new \RuntimeException('Set INITIAL_ADMIN_PASSWORD to a unique password between 12 and 72 bytes before seeding.');
		}
		$adminEmail = (string) (env('INITIAL_ADMIN_EMAIL') ?: 'admin@paete.gov.ph');
		if (filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) {
			throw new \RuntimeException('INITIAL_ADMIN_EMAIL must be a valid email address.');
		}

		$this->db->transBegin();
		// Database seeding for user menu category
		$this->db->table('user_menu_category')->insertBatch([
			[
				'menu_category' 	=> 'Common Page'
			],
			[
				'menu_category' 	=> 'Settings'
			]
		]);

		// Database seeding for user menu
		$this->db->table('user_menu')->insertBatch([
			[
				'menu_category' => 1,
				'title' 		=> 'Dashboard',
				'url'    		=> 'dashboard',
				'icon'    		=> 'home',
				'parent'   		=> 0
			],
			[
				'menu_category' => 2,
				'title' 		=> 'Users',
				'url'    		=> 'users',
				'icon'    		=> 'user',
				'parent'   		=> 0
			],
			[
				'menu_category' => 2,
				'title' 		=> 'Menu Management',
				'url'    		=> 'menu-management',
				'icon'    		=> 'command',
				'parent'   		=> 0
			],
			[
				'menu_category' => 2,
				'title' 		=> 'System Preferences',
				'url'    		=> 'system-preferences',
				'icon'    		=> 'sliders',
				'parent'   		=> 0
			],
		]);

		// Database seeding for user role
		$this->db->table('user_role')->insert([
			'id'    			=>  1,
			'role_name'    		=>  'Developer'
		]);

		// Database seeding for users
		$this->db->table('users')->insert([
			'fullname' 		=> 'System Administrator',
			'username'    	=> $adminEmail,
			'password'    	=> password_hash($adminPassword, PASSWORD_DEFAULT),
			'role'    		=>  1,
			'created_at'    => date('Y-m-d H:i:s')
		]);

		// Database seeding for user access
		$this->db->table('user_access')->insertBatch([
			[
				'role_id'    		=>  1,
				'menu_category_id'  =>  1,
				'menu_id'    		=> null,
				'submenu_id'		=> null
			],
			[
				'role_id'    		=>  1,
				'menu_category_id'  => null,
				'menu_id'    		=>  1,
				'submenu_id'		=> null
			],
			[
				'role_id'    		=>  1,
				'menu_category_id'  =>  2,
				'menu_id'    		=> null,
				'submenu_id'		=> null
			],
			[
				'role_id'    		=>  1,
				'menu_category_id'  => null,
				'menu_id'    		=>  2,
				'submenu_id'		=> null
			],
			[
				'role_id'    		=>  1,
				'menu_category_id'  => null,
				'menu_id'    		=>  3,
				'submenu_id'		=> null
			],
			[
				'role_id'    		=>  1,
				'menu_category_id'  => null,
				'menu_id'    		=>  4,
				'submenu_id'		=> null
			],
		]);

		if (! $this->db->transStatus()) {
			$this->db->transRollback();
			throw new \RuntimeException('The initial user seed failed; no changes were committed.');
		}
		$this->db->transCommit();
	}
}
