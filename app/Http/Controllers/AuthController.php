<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function show(Request $request)
    {
        if ($request->session()->get('admin')) {
            return redirect()->route('dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request)
    {
        $password = (string) $request->input('password', '');
        $expected = (string) config('house.admin_password');
        if ($expected !== '' && hash_equals($expected, $password)) {
            $request->session()->put('admin', true);
            $next = (string) $request->query('next', '/');
            if (! str_starts_with($next, '/') || str_starts_with($next, '//')) {
                $next = '/';
            }

            return redirect($next);
        }

        return view('admin.login')->with('error', 'Неверный пароль');
    }

    public function logout(Request $request)
    {
        $request->session()->flush();

        return redirect()->route('login');
    }
}
