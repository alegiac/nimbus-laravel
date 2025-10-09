<?php
// Nimbus default routes (can be overridden in app)
use Illuminate\Support\Facades\Route;

// Health check
Route::get('/.well-known/nimbus-manifest', function() {
    return response()->json([
        'version' => config('nimbus.version'),
        'providers' => array_keys(config('nimbus.providers', [])),
    ]);
});
