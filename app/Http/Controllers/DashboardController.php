<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Borrower\DashboardController as BorrowerDashboardController;
use App\Services\BookRecommendationService;
use Illuminate\Http\Request;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BookRecommendationService $recommendationService): Response
    {
        return $request->user()->isAdmin()
            ? app(AdminDashboardController::class)->index()
            : app(BorrowerDashboardController::class)->index($request, $recommendationService);
    }
}
