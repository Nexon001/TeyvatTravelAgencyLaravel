<?php

namespace App\Http\Controllers;

use App\Services\NationCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Every nation page (/mondstadt, /liyue, ...) is this one controller and one view. */
class NationController extends Controller
{
    public function show(Request $request, NationCatalog $catalog): View
    {
        // The slug comes from the route definition (routes/web.php), never from the visitor.
        $slug = (string) $request->route()->defaults['nation'];

        return view('nation', [
            'slug' => $slug,
            'n' => $catalog->find($slug) ?? abort(404),
        ]);
    }
}
