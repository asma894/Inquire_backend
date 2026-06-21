<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dataset;
use App\Services\UsageService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct(private UsageService $usage) {}

    public function stats(Request $request)
    {
        $uid = $request->user()->id;
        $used = $this->usage->used($request->user());

        return response()->json([
            'datasets' => $used['datasets'],
            'queries' => $used['queries'],
            'records' => (int) Dataset::where('user_id', $uid)->sum('records'),
        ]);
    }

    public function datasets(Request $request)
    {
        $limit = (int) $request->query('limit', 5);
        $datasets = Dataset::where('user_id', $request->user()->id)
            ->orderByDesc('updated_at')->limit($limit)->get()
            ->map(fn ($d) => $d->toListArray());

        return response()->json(['data' => $datasets]);
    }
}
