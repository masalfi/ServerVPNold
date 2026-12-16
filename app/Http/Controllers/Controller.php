<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class Controller
{
    /** The envelope the app's ApiResponse model expects. */
    protected function reply(string $message, mixed $data = null, bool $success = true): JsonResponse
    {
        return response()->json(compact('success', 'message', 'data'));
    }
}
