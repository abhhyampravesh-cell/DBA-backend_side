<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'login',
        '/phonepe-response',
        '/payment_icici_success',
        '/payment_icici_success_registration',
        '/payment_icici_success_registration_dma'
        
    ];
}
