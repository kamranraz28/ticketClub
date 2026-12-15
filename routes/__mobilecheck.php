<?php

/*
 * TEMPORARY verification harness — logs a session in so a headless Chrome can
 * screenshot the authenticated admin pages. Delete routes/__mobilecheck.php
 * and its `require` line in routes/web.php when the audit is done.
 */

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('__mobilecheck/{who?}', function ($who = 'first') {
    $user = User::where('email', $who)->first() ?: User::query()->orderBy('id')->first();

    if (! $user) {
        abort(404, 'no users');
    }

    Auth::login($user, true);
    request()->session()->regenerate();

    $targets = [
        'events' => '/events',
        'dashboard' => '/dashboard',
        'registrations' => '/registrations',
        'tickets' => '/tickets',
        'customers' => '/customers',
        'vouchers' => '/vouchers',
        'scanners' => '/scanners',
        'reports' => '/reports',
        'notifications' => '/notifications',
        'settings' => '/admin/settings',
        'users' => '/admin/users',
        'roles' => '/admin/roles',
        'permissions' => '/admin/permissions',
        'profile' => '/profile',
        'checkin' => '/check-in/history',
    ];

    return redirect($targets[$who] ?? $targets['events']);
})->name('__mobilecheck');
