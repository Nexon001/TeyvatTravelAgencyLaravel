<?php

namespace App\Http\Controllers;

use App\Services\NationCatalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(NationCatalog $catalog): View
    {
        return view('CompanyProfile', [
            'nations' => $catalog->all(),
            'faqs' => include resource_path('data/faqs.php'),
        ]);
    }
}
