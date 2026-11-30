<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $minPrice = (float) $request->query('min_price', '0');

        return response()->json([
            'status' => 'success',
            'domain' => 'Інтернет-магазин комп’ютерних комплектуючих',
            'filter_min_price' => $minPrice,
            'generated_at' => now()->toIso8601String(),
        ], 200);
    }
}
