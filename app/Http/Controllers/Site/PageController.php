<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/**
 * The public website: what SmartMMS is, how it works, why a family needs it, how people help.
 */
class PageController extends Controller
{
    public function home(): View
    {
        return view('site.home');
    }

    public function howItWorks(): View
    {
        return view('site.how-it-works');
    }

    public function why(): View
    {
        return view('site.why');
    }

    public function support(): View
    {
        return view('site.support');
    }

    public function faq(): View
    {
        return view('site.faq');
    }
}
