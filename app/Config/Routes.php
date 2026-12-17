<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Public & Auth Routes
$routes->get('/', 'LoginController::index');
$routes->get('login', 'LoginController::index');
$routes->post('login/authenticate', 'LoginController::authenticate');
$routes->get('logout', 'LoginController::logout');
$routes->get('auth/session-check', 'DashboardController::sessionCheck');

// Protected Routes (Requires Login)
$routes->group('', ['filter' => 'auth'], static function ($routes) {
    // Dashboard & Document Views
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('dashboard/latest-document-id', 'DashboardController::latestDocumentId');
    $routes->get('update/(:num)', 'DashboardController::edit/$1');

    // Document Actions & Helpers
    $routes->post('document/add', 'DashboardController::addDocument');
    $routes->post('document/update', 'DashboardController::updateDocument');
    $routes->post('document/void', 'DashboardController::voidDocument');
    $routes->get('document/track/(:num)', 'DashboardController::track/$1');
    $routes->get('document/get-next-ref-no', 'DashboardController::getNextReferenceNumber');
    $routes->get('document/get-by-qril', 'DashboardController::getDocumentByQril');
    $routes->get('get-document-history-for-print', 'DashboardController::getDocumentHistoryForPrint');

    // Office Switching & APIs
    $routes->post('switch-office', 'DashboardController::switchOffice');
    $routes->get('api/arta-alerts', 'DashboardController::getArtaAlerts');
    $routes->get('api/my-office-history', 'DashboardController::getMyOfficeHistory');
    $routes->get('api/documents/search-subject', 'DashboardController::searchExistingDocuments');

    // Admin & System Usage
    $routes->get('admin/system-usage', 'DashboardController::getSystemUsagePage');
    $routes->get('api/admin/system-usage/filter', 'DashboardController::getFilteredSystemUsage');
    $routes->post('admin/toggle-access', 'UserController::toggleAccess');

    // User Management
    $routes->get('users', 'UserController::listUsers');
    $routes->get('users/(:num)/change-password', 'UserController::showChangePasswordForm/$1');
    $routes->post('users/(:num)/change-password', 'UserController::changePassword/$1');
    $routes->get('register', 'UserController::register');
    $routes->post('register', 'UserController::storeRegistration');
    $routes->get('check-employeeNo', 'UserController::checkEmployeeNoExists');
});
