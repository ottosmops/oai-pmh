<?php

namespace Ottosmops\OaiPmh;

use Illuminate\Support\Facades\Route;
use Ottosmops\OaiPmh\Http\Controllers\OaiController;

/**
 * Static facade for consumer convenience.
 *
 * Consumers typically register the OAI route themselves (full
 * control over middleware / domain constraints):
 *
 *     Route::match(['get', 'post'], '/oai', OaiController::class);
 *
 * If they don't need customisation, Oai::routes() is a one-liner.
 */
final class Oai
{
    /**
     * Registers the default `GET|POST /oai` route pointing at the
     * package controller.
     */
    public static function routes(string $prefix = '/oai', array $middleware = []): void
    {
        Route::match(['get', 'post'], $prefix, OaiController::class)
            ->middleware($middleware)
            ->name('oai-pmh.index');
    }
}
