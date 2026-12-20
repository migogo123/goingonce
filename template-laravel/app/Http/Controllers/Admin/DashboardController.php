<?php

namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Gate;

use App\Models\Auction;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        Gate::authorize('admin-dashboard');
        return view('admin.dashboard', [
            'users' => User::where('is_deleted', false)->count(),
            'activeAuctions' => Auction::where('status', 'Active')->count(),
        ]);
    }
}
