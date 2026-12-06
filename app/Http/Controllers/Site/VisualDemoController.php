<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class VisualDemoController extends Controller
{
    /**
     * Show the first public Blade visual layer without replacing the current site.
     */
    public function __invoke(): View
    {
        return view('public.visual-demo');
    }
}
