<?php

namespace App\Http\Controllers;

use App\Models\Page;

class PageController extends Controller
{
    public function show(Page $page)
    {
        abort_if($page->status !== 'published', 404);

        return view('storefront.page', compact('page'));
    }
}
