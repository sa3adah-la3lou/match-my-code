<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckAdminAuth
{
       public function handle($request, Closure $next)
    {
        if (!session()->has('admin_id')) {
            return redirect()->route('admin.login.form')->withErrors('يجب تسجيل الدخول أولاً');
        }
        return $next($request);
    }
}
