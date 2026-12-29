<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Home::index');

$routes->get('login', 'Auth::index');
$routes->post('login', 'Auth::attempt');
$routes->post('logout', 'Auth::logout');

$routes->group('admin', ['filter' => 'role:admin'], static function ($routes): void {
    $routes->get('dashboard', 'Admin::dashboard');
    $routes->post('kmeans/run', 'Admin::runKmeans');
    $routes->post('fpgrowth/run', 'Admin::runFpgrowth');
    $routes->get('report/kmeans.csv', 'Admin::exportKmeans');
    $routes->get('members', 'Admin::members');
    $routes->post('members/create', 'Admin::createMember');
    $routes->post('members/update/(:num)', 'Admin::updateMember/$1');
    $routes->post('members/delete/(:num)', 'Admin::deleteMember/$1');
    $routes->get('products', 'Admin::products');
    $routes->post('products/create', 'Admin::createProduct');
    $routes->post('products/update/(:num)', 'Admin::updateProduct/$1');
    $routes->post('products/delete/(:num)', 'Admin::deleteProduct/$1');
    $routes->get('transactions', 'Admin::transactions');
    $routes->get('bonuses', 'Admin::bonuses');
    $routes->post('bonuses/(:num)/paid', 'Admin::updateBonus/$1/paid');
    $routes->post('bonuses/(:num)/reject', 'Admin::updateBonus/$1/rejected');
    $routes->post('rewards/(:num)/approve', 'Admin::updateReward/$1/approve');
    $routes->post('rewards/(:num)/deliver', 'Admin::updateReward/$1/deliver');
    $routes->post('rewards/(:num)/reject', 'Admin::updateReward/$1/reject');
});

$routes->group('member', ['filter' => 'role:member'], static function ($routes): void {
    $routes->get('dashboard', 'Member::dashboard');
    $routes->get('store', 'Member::store');
    $routes->get('product/(:segment)', 'Member::product/$1');
    $routes->get('cart', 'Member::cart');
    $routes->post('cart/add/(:num)', 'Member::addToCart/$1');
    $routes->post('cart/bundle', 'Member::addBundle');
    $routes->post('cart/update', 'Member::updateCart');
    $routes->post('cart/remove/(:num)', 'Member::removeFromCart/$1');
    $routes->post('checkout', 'Member::checkout');
    $routes->get('orders', 'Member::orders');
    $routes->get('network', 'Member::network');
    $routes->post('rewards/claim/(:num)', 'Member::claimReward/$1');
});
