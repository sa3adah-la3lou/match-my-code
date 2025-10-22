<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckStudentAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (! session()->has('student_id')) {
            return redirect()->route('login.form')->with('error', 'يرجى تسجيل الدخول أولاً');
        }

        return $next($request);
    }
}
