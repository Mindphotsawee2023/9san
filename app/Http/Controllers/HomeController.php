<?php

namespace App\Http\Controllers;

use App\Models\ServicePurpose;
use App\Models\Setting;
use App\Support\SiteStats;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.home', [
            'welcome' => Setting::get('pages', 'owner_welcome', []),
            'purpose' => Setting::get('pages', 'purpose', []),
            'purposeItems' => ServicePurpose::where('is_active', true)->orderBy('sort_order')->get(),
            'stats' => SiteStats::forHome(),
        ]);
    }
}
