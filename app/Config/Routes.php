<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Home::index');
$routes->get('/rutas', 'Home::rutas');
$routes->get('/sucursales', 'Home::sucursales');
$routes->get('/quienes-somos', 'Home::quienes_somos');

$routes->post('/login', 'AuthController::login');
$routes->get('/logout', 'AuthController::logout');
$routes->get('api/backup/estrada', 'Api\BackupController::index');

// API recepción de backups desde frameworks cliente (sin auth, autenticada por api_key)
$routes->post('api/frameworks/backup', 'Api\FrameworkBackupController::recibir');

// 🔐 Recuperación de contraseña (SIN AUTH)
$routes->group('auth', function ($routes) {
    $routes->post('send-reset-code', 'AuthController::sendResetCode');
    $routes->post('verify-reset-code', 'AuthController::verifyResetCode');
    $routes->post('reset-password', 'AuthController::resetPassword');
});

// RUTAS PARA API DE APP
$routes->get('api/sync/users', 'Api\SyncController::users');
$routes->post('api/save-token', 'Api\SyncController::saveToken');

$routes->group('', ['filter' => 'auth'], function ($routes) {    // Grupo del Dashboard (requiere autenticación)
    $routes->get('/dashboard', 'DashboardController::index'); // Página principal del dashboard

    // Módulo de Pedidos
    $routes->group('orders', function ($routes) {
        $routes->resource('orders', [
            'controller' => 'OrderController'
        ]);
        // Rutas adicionales
        $routes->get('(:num)/invoice', 'OrderController::invoice/$1');
        $routes->post('(:num)/cancel', 'OrderController::cancel/$1');
    });

    // Módulo de Reportes
    $routes->group('reports', function ($routes) {
        $routes->get('packages', 'ReportController::packages');
        $routes->post('packages', 'ReportController::packages');
        $routes->get('packages/excel', 'ReportController::packagesExcel');
        $routes->get('packages/pdf', 'ReportController::packagesPDF');
        $routes->get('trans', 'ReportController::trans');
        $routes->post('trans', 'ReportController::trans');
        $routes->get('trans/excel', 'ReportController::transExcel');
        $routes->get('trans/pdf', 'ReportController::transPDF');
        $routes->get('cashiersmovements', 'ReportController::cashiersmovements');
        $routes->post('cashiersmovements', 'ReportController::cashiersmovements');
        $routes->get('cashiersmovements/excel', 'ReportController::cashiersmovementsExcel');
        $routes->get('cashiersmovements/pdf', 'ReportController::cashiersmovementsPDF');
        $routes->get('users', 'ReportController::users');
        $routes->post('generate', 'ReportController::generate');
        $routes->get('packages-drivers', 'ReportController::packagesDrivers');
        $routes->get('packages-drivers/excel', 'ReportController::packagesDriversExcel');
        $routes->get('packages-drivers/pdf', 'ReportController::packagesDriversPDF');
    });

    //Mantenimiento de multimedia
    $routes->get('content', 'ContentController::index');
    $routes->post('content/create', 'ContentController::saveGroup');
    $routes->post('content/save', 'ContentController::update');
    $routes->get('content/edit/(:num)', 'ContentController::edit/$1');
    $routes->post('content/group/delete', 'ContentController::deleteGroup');
    $routes->get('content/manage/(:num)', 'ContentController::manageImages/$1');
    $routes->post('content/upload-image', 'ContentController::uploadImage');
    $routes->post('content/image/delete', 'ContentController::deleteImage');
    $routes->post('content/image/update', 'ContentController::updateImage');

    // Remuneraciones de paquetes
    $routes->get('remu/create', 'RemunerationController::create');
    $routes->post('payments/pay-seller', 'PaymentController::paySeller');
    $routes->get('payments/packages-by-seller/(:num)', 'PaymentController::packagesBySeller/$1');
    $routes->get('payments/fletes-pendientes/(:num)', 'PaymentController::fletesPendientesBySeller/$1');

    // Remuneraciones de paquetes por cuenta
    $routes->get('remuaccount/create', 'RemunerationController::byAccountCreate');
    $routes->post('payments/pay-seller-byaccount', 'PaymentController::paySellerbyAccount');
    // Mantenimientos de cajas
    $routes->presenter('cashiers', ['controller' => 'CashierController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);
    $routes->post('cashiers/delete', 'CashierController::delete');
    $routes->get('cashier/session/status', 'CashierController::sessionStatus');
    $routes->post('cashier/open', 'CashierController::open');
    $routes->get('cashier/available-amount', 'RemunerationController::availableAmount');
    $routes->get('cashier/transactions', 'CashierController::transactions');
    $routes->get('cashiers/summary/(:num)', 'CashierController::summary/$1');
    $routes->post('cashiers/close', 'CashierController::close');

    $routes->group('clientes', function ($routes) {
        $routes->get('/', 'ClientesController::index');
        $routes->get('new', 'ClientesController::new');
        $routes->post('create', 'ClientesController::create');
        $routes->get('edit/(:num)', 'ClientesController::edit/$1');
        $routes->post('update/(:num)', 'ClientesController::update/$1');
        $routes->get('delete/(:num)', 'ClientesController::delete/$1');
        $routes->get('buscar', 'ClientesController::buscar');
    });

    // Módulo de mantenimiento de usuarios
    $routes->presenter('users', ['controller' => 'UserController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);
    $routes->post('users/delete', 'UserController::delete');

    // Módulo de mantenimiento de sucursales
    $routes->get('branches-list', 'BranchController::list');
    $routes->presenter('branches', ['controller' => 'BranchController', 'only' => ['index', 'new', 'create', 'edit', 'update', 'delete']]);

    // Mantenimiento de sistema
    $routes->presenter('settings', ['controller' => 'SettingsController', 'only' => ['index', 'update']]);
    $routes->get('settings/edit', 'SettingsController::edit');
    $routes->post('settings/update', 'SettingsController::update');
    $routes->get('tools/clear-browser', 'SystemTools::clearClientData', ['filter' => 'auth']);
    $routes->get('system/logout-all', 'SystemTools::logoutAll', ['filter' => 'auth']);
    $routes->get('logs', 'BitacoraController::index');

    // Rutas para perfiles
    $routes->get('perfil', 'ProfileController::index');
    $routes->post('perfil/update', 'ProfileController::update');

    // Módulo de mantenimiento de vendedores
    $routes->presenter('sellers', ['controller' => 'SellerController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);
    $routes->get('sellers-search', 'SellerController::search');
    $routes->post('sellers/delete', 'SellerController::delete');
    $routes->post('sellers/create-ajax', 'SellerController::createAjax');
    $routes->get('sellers/searchAjax', 'SellerController::searchAjax');
    $routes->get('sellers/filter-for-packages', 'SellerController::filterForPackages');

    // Módulo de mantenimiento de puntos fijos
    $routes->presenter('settledpoint', ['controller' => 'SettledPointController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);
    $routes->post('settledpoint/delete', 'SettledPointController::delete');
    $routes->get('settledPoints/getList', 'SettledPointController::getList');
    $routes->get('settledPoints/getDays/(:num)', 'SettledPointController::getAvailableDays/$1');

    // Módulo de mantenimiento de rutas
    $routes->presenter('routes', ['controller' => 'RouteController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);
    $routes->post('routes/delete', 'RouteController::delete');

    // Select2 Colonias
    $routes->get('ajax/colonias/search', 'UbicacionesController::searchColonias');

    // Mantenimiento de colonias
    $routes->get('/colonias', 'Colonias::index');
    $routes->get('/colonias/municipios/(:num)', 'Colonias::municipios/$1');
    $routes->get('/colonias/listar', 'Colonias::listar');
    $routes->get('/colonias/filtrar/(:num)/(:num)', 'Colonias::filtrar/$1/$2');
    $routes->get('/colonias/get/(:num)', 'Colonias::get/$1');
    $routes->post('/colonias/update/(:num)', 'Colonias::update/$1');
    $routes->delete('/colonias/delete/(:num)', 'Colonias::delete/$1');
    $routes->post('/colonias/create', 'Colonias::create');

    // Módulo de mantenimiento de cuentas
    $routes->presenter('accounts', ['controller' => 'AccountController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);
    $routes->post('accounts/delete', 'AccountController::delete');
    $routes->get('accounts/searchAjax', 'AccountController::searchAjax');
    $routes->get('accounts-list', 'AccountController::list');
    $routes->post('accounts-transfer', 'AccountController::processTransfer');
    // Rutas para el módulo de transacciones
    $routes->get('transactions', 'TransactionsController::index');
    $routes->post('transactions/addSalida', 'TransactionsController::addSalida');

    //Rutas para el mantenimiento de roles 
    $routes->presenter('roles', ['controller' => 'RoleController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);
    $routes->post('roles/delete', 'RoleController::delete');
    $routes->get('access/(:num)', 'RoleController::access/$1');
    $routes->put('access/(:num)', 'RoleController::saveAccess/$1');

    //Rutas para reportería
    $routes->get('reports', 'ReportController::index');

    // Rutas para notificaciones
    $routes->get('notifications',                   'NotificationController::index');
    $routes->get('notifications-search',            'NotificationController::searchAjax');
    $routes->post('notifications/marcar-leida', 'NotificationController::marcarLeida');

    $routes->get('backups_automaticos/', 'BackupFrameworksController::index');
    $routes->get('backups_automaticos/lista', 'BackupFrameworksController::lista');
    $routes->get('backups_automaticos/detalle/(:num)', 'BackupFrameworksController::detalle/$1');
    $routes->get('backups_automaticos/descargar/(:num)', 'BackupFrameworksController::descargar/$1');

    // Generar api_key para un cliente
    $routes->post('clientes/generar-api-key/(:num)', 'ClientesController::generarApiKey/$1');

    $routes->post('bank-accounts/delete', 'BankAccountController::delete');
    $routes->get('bank-accounts/searchAjax', 'BankAccountController::searchAjax');
    $routes->presenter('bank-accounts', ['controller' => 'BankAccountController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);

    $routes->post('cards/delete', 'TarjetasCreditoController::delete');
    $routes->get('cards/searchAjax', 'TarjetasCreditoController::searchAjax');
    $routes->post('cards/revealSecret/(:num)', 'TarjetasCreditoController::revealSecret/$1');
    $routes->presenter('cards', ['controller' => 'TarjetasCreditoController', 'only' => ['index', 'new', 'create', 'edit', 'update']]);

    // Registros bancarios (ingresos, gastos, transferencias y movimientos de varios pasos)
    // Reporte de Excel (renombrar al descargar)
    $routes->get('delivery-notes/export', 'DeliveryNoteController::export');
    $routes->post('delivery-notes/import', 'DeliveryNoteController::import');
    $routes->get('favorite-clients/export', 'FavoriteClientController::export');
    $routes->post('favorite-clients/import', 'FavoriteClientController::import');
    $routes->post('delivery-notes/save', 'DeliveryNoteController::save');
    $routes->post('delivery-notes/delete', 'DeliveryNoteController::delete');
    $routes->get('excel-reports', 'ExcelReportController::index');
    $routes->get('excel-reports/favorites', 'ExcelReportController::favorites');
    $routes->post('excel-reports/analyze', 'ExcelReportController::analyze');
    $routes->post('excel-reports/process', 'ExcelReportController::process');

    // Clientes institucionales favoritos
    $routes->get('favorite-clients', 'FavoriteClientController::index');
    $routes->post('favorite-clients/save', 'FavoriteClientController::save');
    $routes->post('favorite-clients/delete', 'FavoriteClientController::delete');

    // Recibos de dinero
    $routes->get('receipts', 'ReceiptController::index');
    $routes->get('receipts/new', 'ReceiptController::new');
    $routes->post('receipts/create', 'ReceiptController::create');
    $routes->post('receipts/void', 'ReceiptController::void');
    $routes->post('receipts/update', 'ReceiptController::update');
    $routes->get('receipts/next-number', 'ReceiptController::nextNumberJson');
    $routes->get('receipts/(:num)/edit', 'ReceiptController::edit/$1');
    $routes->get('receipts/(:num)', 'ReceiptController::show/$1');

    $routes->get('bank-movements', 'BankMovementController::index');
    $routes->get('bank-movements/searchAjax', 'BankMovementController::searchAjax');
    $routes->get('bank-movements/export', 'BankMovementController::export');
    $routes->get('bank-movements/summary','BankMovementController::summary');
    $routes->get('bank-movements/entities', 'BankMovementController::entities');
    $routes->post('bank-movements/create', 'BankMovementController::create');
    $routes->post('bank-movements/delete', 'BankMovementController::delete');
    $routes->get('card-control', 'CardControlController::index');
    $routes->get('card-control/panel', 'CardControlController::panel');
    $routes->get('card-control/export', 'CardControlController::export');
    $routes->get('card-control/sources', 'CardControlController::sourcesJson');
    $routes->post('card-control/purchase', 'CardControlController::purchase');
    $routes->post('card-control/payment', 'CardControlController::payment');
    $routes->post('card-control/settings', 'CardControlController::settings');
    $routes->post('card-control/plan-delete', 'CardControlController::planDelete');
    $routes->post('bank-movements/update', 'BankMovementController::update');
    $routes->get('bank-movements/show/(:num)', 'BankMovementController::show/$1');
    $routes->get('bank-movements/interest', 'BankMovementController::interest');
    $routes->post('bank-movements/funds/save', 'BankMovementController::fundSave');
    $routes->post('bank-movements/funds/delete', 'BankMovementController::fundDelete');
});
