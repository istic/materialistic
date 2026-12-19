<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class ShowVersionController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(config('version'));
    }
}
