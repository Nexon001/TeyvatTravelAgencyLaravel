<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PackageController extends Controller
{
    public function index()
    {
        return view('admin.packages', ['packages' => DB::select('CALL sp_package_list()')]);
    }

    public function save(Request $request, ?int $id = null)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'days' => ['required', 'integer', 'between:1,60'],
            'price' => ['required', 'numeric', 'between:0,99999999'],
            'total_slots' => ['required', 'integer', 'between:0,10000'],
        ]);

        DB::statement('CALL sp_package_save(?, ?, ?, ?, ?, ?)', [
            $id, $data['title'], $data['days'], $data['price'], $data['total_slots'], (int) $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Package saved.');
    }

    public function destroy(int $id)
    {
        DB::statement('CALL sp_package_delete(?)', [$id]);

        return back()->with('status', 'Package deleted.');
    }
}
