<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Each API version lives in its own file. A breaking change ships as a new
| version (routes/api/v2.php) while the previous version keeps working.
|
*/

Route::prefix('v1')->name('api.v1.')->group(base_path('routes/api/v1.php'));
