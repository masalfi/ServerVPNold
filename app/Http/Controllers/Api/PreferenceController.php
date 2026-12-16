<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\Preferences;
use Illuminate\Http\JsonResponse;

class PreferenceController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return $this->reply('Preference loaded', Preferences::payload());
    }
}
