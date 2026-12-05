<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PickupTaskController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\OtaUpdateController;
use App\Services\AkurasiService;


/*
|--------------------------------------------------------------------------
| API ROUTES
|--------------------------------------------------------------------------
*/


/*
|--------------------------------------------------------------------------
| ROUTER API KEY
|--------------------------------------------------------------------------
*/

Route::middleware('api.router.key')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | LOGIN
    |--------------------------------------------------------------------------
    */

    Route::post('/login', [
        AuthController::class,
        'login'
    ]);


    /*
    |--------------------------------------------------------------------------
    | USER READ
    |--------------------------------------------------------------------------
    */

    Route::get('/users', [
        \App\Http\Controllers\Api\UserController::class,
        'index'
    ])->name('api.users.index');

    Route::get('/users/{user}', [
        \App\Http\Controllers\Api\UserController::class,
        'show'
    ])->name('api.users.show');


    /*
    |--------------------------------------------------------------------------
    | DRIVER LOCATION PUBLIC
    |--------------------------------------------------------------------------
    */

    Route::get('/driver/locations', [
        \App\Http\Controllers\Api\LocationController::class,
        'getActiveDrivers'
    ]);


    /*
    |--------------------------------------------------------------------------
    | AUTH SANCTUM
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth:sanctum')->group(function () {

        Route::get('/user', function (Request $request) {

            $user = $request->user();

            $user->load([
                'roleRelation',
                'division'
            ]);

            $userArray = $user->toArray();

            $userArray['role'] = $user->roleRelation;

            return $userArray;
        });


        /*
        |--------------------------------------------------------------------------
        | PROFILE
        |--------------------------------------------------------------------------
        */

        Route::put('/user/profile', [
            AuthController::class,
            'updateProfile'
        ]);


        /*
        |--------------------------------------------------------------------------
        | USER MANAGEMENT
        |--------------------------------------------------------------------------
        */

        Route::apiResource(
            'users',
            \App\Http\Controllers\Api\UserController::class
        )
            ->only([
                'store',
                'update',
                'destroy'
            ])
            ->names([
                'store' => 'api.users.store',
                'update' => 'api.users.update',
                'destroy' => 'api.users.destroy',
            ]);


        /*
        |--------------------------------------------------------------------------
        | LOGOUT
        |--------------------------------------------------------------------------
        */

        Route::post('/logout', [
            AuthController::class,
            'logout'
        ]);


        /*
        |--------------------------------------------------------------------------
        | PUSH NOTIFICATION
        |--------------------------------------------------------------------------
        */

        Route::post('/driver/push-token', [
            \App\Http\Controllers\Api\UserController::class,
            'updatePushToken'
        ]);


        /*
        |--------------------------------------------------------------------------
        | DRIVER SHIFT (ABSENSI)
        |--------------------------------------------------------------------------
        */

        Route::post('/driver/shift/start', [
            \App\Http\Controllers\Api\DriverShiftController::class,
            'startShift'
        ]);

        Route::post('/driver/shift/end', [
            \App\Http\Controllers\Api\DriverShiftController::class,
            'endShift'
        ]);

        Route::get('/driver/recent-shifts', [
            \App\Http\Controllers\Api\DriverShiftController::class,
            'recentShifts'
        ]);

        Route::get('/vehicles', [
            \App\Http\Controllers\Api\VehicleController::class,
            'index'
        ]);

        /*
        |--------------------------------------------------------------------------
        | DRIVER MANIFEST / PENUGASAN
        |--------------------------------------------------------------------------
        */

        Route::get('/driver/manifests', [
            \App\Http\Controllers\Api\Driver\DriverManifestController::class,
            'index'
        ]);

        Route::get('/driver/manifests/{id}', [
            \App\Http\Controllers\Api\Driver\DriverManifestController::class,
            'show'
        ]);

        /*
        |--------------------------------------------------------------------------
        | PICKUP TASK
        |--------------------------------------------------------------------------
        */

        Route::get('/driver/dashboard', [
            \App\Http\Controllers\Api\Driver\DriverDashboardController::class,
            'dashboardSummary'
        ]);

        Route::get('/pickup', [
            PickupTaskController::class,
            'index'
        ]);

        Route::get('/pickup/{id}', [
            PickupTaskController::class,
            'show'
        ]);

        Route::post('/pickup', [
            PickupTaskController::class,
            'store'
        ]);

        Route::match(['post', 'patch'], '/pickup/{id}/status', [
            PickupTaskController::class,
            'updateStatus'
        ]);


        /*
        |--------------------------------------------------------------------------
        | EXPENSE
        |--------------------------------------------------------------------------
        */

        Route::post('/pickup/{id}/expenses', [
            \App\Http\Controllers\Api\ExpenseController::class,
            'storeFromTask'
        ]);
        
        Route::post('/manifests/{id}/expenses', [
            \App\Http\Controllers\Api\ExpenseController::class,
            'storeFromManifest'
        ]);

        Route::post('/driver/shifts/{id}/expenses', [
            \App\Http\Controllers\Api\ExpenseController::class,
            'storeForShift'
        ]);


        /*
        |--------------------------------------------------------------------------
        | DRIVER LOCATION
        |--------------------------------------------------------------------------
        */

        Route::post('/driver/location', [
            \App\Http\Controllers\Api\LocationController::class,
            'updateLocation'
        ]);
    });
});


/*
|--------------------------------------------------------------------------
| OTA
|--------------------------------------------------------------------------
*/

Route::post('/internal/ota/publish', [
    OtaUpdateController::class,
    'publish'
])->name('ota.publish');

Route::middleware('api.router.key')->prefix('/internal/delivery-orders')->group(function () {
    Route::post('/{deliveryOrder}/publish', [
        \App\Http\Controllers\Internal\DeliveryOrderNatsController::class,
        'publish',
    ])->name('internal.delivery-orders.publish');

    Route::post('/{deliveryOrder}/recalculate', [
        \App\Http\Controllers\Internal\DeliveryOrderNatsController::class,
        'recalculate',
    ])->name('internal.delivery-orders.recalculate');

    Route::get('/{deliveryOrder}/publish-status', [
        \App\Http\Controllers\Internal\DeliveryOrderNatsController::class,
        'status',
    ])->name('internal.delivery-orders.publish-status');
});

Route::middleware('api.router.key')->post('/internal/nats-events/{event}/replay', [
    \App\Http\Controllers\Internal\DeliveryOrderNatsController::class,
    'replay',
])->name('internal.nats-events.replay');


Route::get('/app-version', function () {

    return response()->json([
        'latest_version' => '1.0.0',

        'apk_url' => url(
            '/downloads/driverapps-latest.apk'
        ),

        'changelog' =>
            'Perbaikan performa dan penambahan fitur baru.',

        'force_update' => false,
    ]);
});

// Proxy API untuk pencarian SO & PO (Membaca dari Local Database)
Route::middleware('web')->group(function () {
    Route::post('/integration/trigger-sync-so', [IntegrationController::class, 'triggerSyncSo'])
        ->name('api.integration.trigger_sync_so');
    Route::get('/integration/search-so', [IntegrationController::class, 'searchSo'])
        ->name('api.integration.search_so');
    Route::get('/integration/detail-so/{no_so}', [IntegrationController::class, 'detailSo'])
        ->where('no_so', '.*')->name('api.integration.detail_so');
    Route::get('/integration/search-po', [IntegrationController::class, 'searchPo'])
        ->name('api.integration.search_po');
    Route::get('/integration/detail-po/{no_po}', [IntegrationController::class, 'detailPo'])
        ->where('no_po', '.*')->name('api.integration.detail_po');
});

Route::middleware('api.router.key')->group(function () {
    Route::post('/integration/shipment-tracking', [IntegrationController::class, 'shipmentTracking'])
        ->name('api.integration.shipment_tracking');
});

 // MinIO Storage Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/storage/presigned-url', [\App\Http\Controllers\Api\StorageController::class, 'getPresignedUploadUrl']);
    Route::post('/storage/confirm-upload', [\App\Http\Controllers\Api\StorageController::class, 'confirmUpload']);
    Route::post('/storage/file-url', [\App\Http\Controllers\Api\StorageController::class, 'getFileUrl']);
});
