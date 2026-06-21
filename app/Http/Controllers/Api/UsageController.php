<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\UsageService;
use Illuminate\Http\Request;

class UsageController extends Controller
{
    public function __construct(private UsageService $usage) {}

    /** GET /api/usage — current plan, usage, and limits for the signed-in user. */
    public function show(Request $request)
    {
        return response()->json($this->usage->snapshot($request->user()));
    }
}
