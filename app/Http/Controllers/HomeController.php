<?php

namespace App\Http\Controllers;

use App\Models\Computer;
use App\Models\Tariff;
use Illuminate\Support\Facades\DB;

class HomeController extends Controller
{
    public function index()
    {
        $computersCount = Computer::where('status', 'active')->count();
        $tariffs = Tariff::where('is_active', true)->orderBy('price_per_hour')->get();
        $occupiedNow = DB::table('bookings')
            ->whereIn('status', ['confirmed', 'in_progress'])
            ->where('starts_at', '<=', now())
            ->where('ends_at', '>', now())
            ->count();

        return view('home', compact('computersCount', 'tariffs', 'occupiedNow'));
    }
}
