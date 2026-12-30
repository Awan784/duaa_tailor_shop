<?php

namespace App\Http\Controllers;

use App\Models\Airway;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AirwayController extends Controller
{
    public function index()
    {
        $totalData = Airway::orderBy('airway_number')->get();

        return view('admin.airways.index', compact('totalData'));
    }

    public function create()
    {
        return view('admin.airways.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'airway_number' => ['required', 'string', 'max:255', 'unique:airways,airway_number'],
        ]);

        Airway::create([
            'airway_number' => trim($validated['airway_number']),
        ]);

        return redirect()->route('airways.index')->with('success', 'Airway number created successfully.');
    }

    public function edit($id)
    {
        $edit = Airway::findOrFail($id);

        return view('admin.airways.update', compact('edit'));
    }

    public function update(Request $request, $id)
    {
        $airway = Airway::findOrFail($id);
        $validated = $request->validate([
            'airway_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('airways', 'airway_number')->ignore($airway->id),
            ],
        ]);

        $oldNumber = $airway->airway_number;
        $newNumber = trim($validated['airway_number']);

        $airway->update(['airway_number' => $newNumber]);

        if ($oldNumber !== $newNumber) {
            Shipment::where('shipment_number', $oldNumber)->update(['shipment_number' => $newNumber]);
        }

        return redirect()->route('airways.index')->with('success', 'Airway number updated successfully.');
    }

    public function destroy($id)
    {
        $airway = Airway::findOrFail($id);
        $airway->delete();

        return redirect()->route('airways.index')->with('success', 'Airway number deleted successfully.');
    }
}
