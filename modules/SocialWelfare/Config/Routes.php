<?php

namespace Modules\SocialWelfare\Config;

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->group('social-welfare', ['namespace' => 'Modules\SocialWelfare\Controllers'], static function ($routes) {
    $routes->get('/', 'Dashboard::index', ['filter' => 'swPermission:sw.dashboard.view']);

    // Beneficiaries, Household Members & Document Vault
    $routes->get('beneficiaries', 'Beneficiaries::index', ['filter' => 'swPermission:sw.beneficiaries.view']);
    $routes->get('beneficiaries/(:num)', 'Beneficiaries::show/$1', ['filter' => 'swPermission:sw.beneficiaries.view']);
    $routes->post('beneficiaries/check-duplicate', 'Beneficiaries::checkDuplicate', ['filter' => 'swPermission:sw.beneficiaries.view']);
    $routes->post('beneficiaries/save', 'Beneficiaries::save', ['filter' => 'swPermission:sw.beneficiaries.manage']);
    $routes->post('beneficiaries/(:num)/household-members', 'Beneficiaries::saveHouseholdMember/$1', ['filter' => 'swPermission:sw.beneficiaries.manage']);
    $routes->post('household-members/(:num)/delete', 'Beneficiaries::deleteHouseholdMember/$1', ['filter' => 'swPermission:sw.beneficiaries.manage']);
    $routes->get('cims-search', 'Beneficiaries::searchCimsCitizens', ['filter' => 'swPermission:sw.beneficiaries.view']);

    $routes->post('documents/upload', 'Documents::upload', ['filter' => 'swPermission:sw.documents.manage']);
    $routes->get('documents/(:num)/download', 'Documents::download/$1', ['filter' => 'swPermission:sw.documents.view']);
    $routes->post('documents/(:num)/delete', 'Documents::delete/$1', ['filter' => 'swPermission:sw.documents.manage']);

    // Financial Assistance Workflows & Fund Allocations
    $routes->get('assistance', 'Assistance::index', ['filter' => 'swPermission:sw.assistance.view']);
    $routes->get('assistance/(:num)', 'Assistance::show/$1', ['filter' => 'swPermission:sw.assistance.view']);
    $routes->post('assistance/save', 'Assistance::save', ['filter' => 'swPermission:sw.assistance.intake']);
    $routes->post('assistance/(:num)/transition', 'Assistance::transition/$1', ['filter' => 'swPermission:sw.assistance.view']);
    $routes->post('fund-allocations/save', 'Assistance::saveFundAllocation', ['filter' => 'swPermission:sw.funds.manage']);

    // Confidential Case Management
    $routes->get('cases', 'Cases::index', ['filter' => 'swPermission:sw.cases.view']);
    $routes->get('cases/(:num)', 'Cases::show/$1', ['filter' => 'swPermission:sw.cases.view']);
    $routes->post('cases/save', 'Cases::save', ['filter' => 'swPermission:sw.cases.manage']);
    $routes->post('cases/(:num)/logs', 'Cases::addLog/$1', ['filter' => 'swPermission:sw.cases.manage']);
    $routes->post('cases/(:num)/referrals', 'Cases::saveReferral/$1', ['filter' => 'swPermission:sw.cases.manage']);
    $routes->get('referrals/(:num)/print', 'Reports::referralLetter/$1', ['filter' => 'swPermission:sw.cases.view']);

    // LGU / DSWD / COA Compliance Reports & Exports
    $routes->get('reports', 'Reports::index', ['filter' => 'swPermission:sw.reports.view']);
    $routes->get('reports/gis/(:num)', 'Reports::gis/$1', ['filter' => 'swPermission:sw.assistance.view']);
    $routes->get('reports/ce/(:num)', 'Reports::certificateOfEligibility/$1', ['filter' => 'swPermission:sw.assistance.view']);
    $routes->get('reports/scsr/(:num)', 'Reports::scsr/$1', ['filter' => 'swPermission:sw.assistance.view']);
    $routes->get('reports/payroll', 'Reports::payroll', ['filter' => 'swPermission:sw.reports.view']);
    $routes->get('reports/liquidation', 'Reports::liquidation', ['filter' => 'swPermission:sw.reports.view']);
    $routes->get('reports/demographics.xlsx', 'Reports::exportDemographics', ['filter' => 'swPermission:sw.reports.view']);

    // Signatories & Module Permissions
    $routes->get('signatories', 'Signatories::index', ['filter' => 'swPermission:sw.signatories.manage']);
    $routes->post('signatories/save', 'Signatories::save', ['filter' => 'swPermission:sw.signatories.manage']);
    $routes->get('permissions', 'Permissions::index', ['filter' => 'swPermission:sw.permissions.manage']);
    $routes->post('permissions', 'Permissions::save', ['filter' => 'swPermission:sw.permissions.manage']);

    // Public QR Verification (exempt from login/auth filters)
    $routes->get('verify/(:segment)/(:segment)', 'Verify::check/$1/$2');
});
