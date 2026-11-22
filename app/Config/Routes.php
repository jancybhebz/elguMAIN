<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Auth::index');
$routes->get('login', 'Auth::index');
$routes->post('login', 'Auth::index');
$routes->post('logout', 'Auth::logout');
$routes->get('blocked', 'Auth::forbiddenPage');

$routes->get('dashboard', 'Home::index');

// Setting Routes
$routes->group('users', ['filter' => 'isAdmin'], static function ($routes) {
    $routes->get('/', 'Settings::users');
    $routes->post('create-role', 'Settings::createRole');
    $routes->post('update-role', 'Settings::updateRole');
    $routes->delete('delete-role/(:num)', 'Settings::deleteRole/$1');

    $routes->get('role-access', 'Settings::roleAccess');
    $routes->post('create-user', 'Settings::createUser');
    $routes->post('update-user', 'Settings::updateUser');
    $routes->delete('delete-user/(:num)', 'Settings::deleteUser/$1');

    $routes->post('change-menu-permission', 'Settings::changeMenuPermission');
    $routes->post('change-menu-category-permission', 'Settings::changeMenuCategoryPermission');
    $routes->post('change-submenu-permission', 'Settings::changeSubMenuPermission');
});

$routes->group('menu-management', ['filter' => 'isAdmin'], static function ($routes) {
    $routes->get('/', 'Settings::menuManagement');
    $routes->post('create-menu-category', 'Settings::createMenuCategory');
    $routes->post('update-menu-category', 'Settings::updateMenuCategory');
    $routes->post('create-menu', 'Settings::createMenu');
    $routes->post('update-menu', 'Settings::updateMenu');
    $routes->post('create-submenu', 'Settings::createSubMenu');
    $routes->post('update-submenu', 'Settings::updateSubMenu');
});
$routes->group('system-preferences', ['filter' => 'isAdmin'], static function ($routes) {
    $routes->get('/', 'Settings::systemPreferences');
    $routes->post('save', 'Settings::saveSystemPreferences');
    $routes->post('offices/create', 'Settings::createOffice');
    $routes->post('offices/update', 'Settings::updateOffice');
    $routes->delete('offices/delete/(:num)', 'Settings::deleteOffice/$1');
});
$routes->get('(:segment)', 'MenuPage::index/$1');
$routes->get('(:segment)/(:segment)', 'MenuPage::index/$1/$2');
