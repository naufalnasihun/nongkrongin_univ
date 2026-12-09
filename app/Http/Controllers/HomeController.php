<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    /**
     * Arahkan pengunjung ke dashboard sesuai role, atau ke login.
     */
    public function __invoke(): RedirectResponse
    {
        $user = Auth::user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->admin) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->kasir) {
            return redirect()->route('kasir.dashboard');
        }

        if ($user->customer) {
            return redirect()->route('customer.dashboard');
        }

        Auth::logout();

        return redirect()->route('login')
            ->withErrors(['email' => 'Akun belum memiliki role.']);
    }
}
