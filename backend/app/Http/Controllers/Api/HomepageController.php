<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HomepageService;
use Illuminate\Http\JsonResponse;

class HomepageController extends Controller
{
    public function __invoke(HomepageService $homepage): JsonResponse
    {
        return response()->json($homepage->getHomepage());
    }
}
