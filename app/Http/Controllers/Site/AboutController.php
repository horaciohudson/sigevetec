<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\AboutTimelineItem;
use App\Models\AboutValue;
use App\Models\SiteSection;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AboutController extends Controller
{
    /**
     * Show the page about the company.
     */
    public function __invoke(): View
    {
        $sections = Schema::hasTable('site_sections')
            ? SiteSection::query()->forPage('about')->enabled()->ordered()->get()->keyBy('key')
            : collect();
        $timeline = Schema::hasTable('about_timeline_items')
            ? AboutTimelineItem::query()->visible()->ordered()->get()
            : collect();
        $values = Schema::hasTable('about_values')
            ? AboutValue::query()->visible()->ordered()->get()
            : collect();

        return view('public.about', [
            'siteSetting' => SiteSetting::current(),
            'sections' => $sections,
            'timeline' => $timeline,
            'values' => $values,
        ]);
    }
}
