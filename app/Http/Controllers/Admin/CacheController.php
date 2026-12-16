<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;

class CacheController extends Controller
{
    public function __invoke(): RedirectResponse
    {
        Artisan::call('optimize:clear');

        // The command always exits with 0 and only prints which steps failed.
        return str_contains(Artisan::output(), 'FAIL')
            ? back()->with('failed', 'Sebagian cache gagal dibersihkan. Pastikan folder storage dan bootstrap/cache milik user www.')
            : back()->with('status', 'Cache dibersihkan. Perubahan di .env langsung berlaku.');
    }
}
