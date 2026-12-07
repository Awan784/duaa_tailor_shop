<?php

namespace App\Http\Controllers;

use App\Models\Warehouse;
use Illuminate\Http\Request;

class WarehouseController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (auth()->check() && auth()->user()->user_type !== 1) {
                return redirect('dashboard');
            }
            return $next($request);
        });
    }

    public function index()
    {
        $totalData = Warehouse::latest()->get();
        return view('admin.warehouses.index', compact('totalData'));
    }

    public function create()
    {
        return view('admin.warehouses.create');
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);
        Warehouse::create($request->only('name'));
        return redirect()->route('warehouses.index')->with('success', 'Warehouse created.');
    }

    public function edit($id)
    {
        $edit = Warehouse::findOrFail($id);
        return view('admin.warehouses.update', compact('edit'));
    }

    public function update(Request $request, $id)
    {
        $request->validate(['name' => 'required|string|max:255']);
        Warehouse::findOrFail($id)->update($request->only('name'));
        return redirect()->route('warehouses.index')->with('success', 'Warehouse updated.');
    }

    public function destroy($id)
    {
        Warehouse::findOrFail($id)->delete();
        return redirect()->route('warehouses.index')->with('success', 'Warehouse deleted.');
    }
}
