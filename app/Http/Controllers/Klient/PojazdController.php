<?php
namespace App\Http\Controllers\Klient;

use App\Http\Controllers\Controller;
use App\Http\Requests\PojazdRequest;
use App\Models\Pojazd;

class PojazdController extends Controller
{
    public function index()
    {
        $pojazdy = auth()->user()->pojazdy()
            ->with(['rezerwacje' => function ($q) {
                $q->with(['uslugi', 'mechanik', 'protokol'])->orderByDesc('termin_rozpoczecia');
            }])
            ->orderBy('marka')
            ->orderBy('model')
            ->get();

        return view('klient.vehicles.index', compact('pojazdy'));
    }

    public function create()
    {
        return view('klient.vehicles.create');
    }

    public function store(PojazdRequest $request)
    {
        Pojazd::create($request->validated() + ['id_uzytkownika' => auth()->id()]);

        return redirect()->route('klient.vehicles.index')->with('status', 'Pojazd został dodany.');
    }

    public function show(Pojazd $vehicle)
    {
        $this->authorizeOwnership($vehicle);

        $rezerwacje = $vehicle->rezerwacje()
            ->with(['uslugi', 'protokol'])
            ->orderByDesc('termin_rozpoczecia')
            ->get();

        return view('klient.vehicles.show', ['pojazd' => $vehicle, 'rezerwacje' => $rezerwacje]);
    }

    public function edit(Pojazd $vehicle)
    {
        $this->authorizeOwnership($vehicle);
        return view('klient.vehicles.edit', ['pojazd' => $vehicle]);
    }

    // Właściciela pojazdu sprawdza PojazdRequest::authorize()
    public function update(PojazdRequest $request, Pojazd $vehicle)
    {
        $vehicle->update($request->validated());

        return redirect()->route('klient.vehicles.index')->with('status', 'Dane pojazdu zaktualizowane.');
    }

    public function destroy(Pojazd $vehicle)
    {
        $this->authorizeOwnership($vehicle);

        if ($vehicle->rezerwacje()->exists()) {
            return back()->withErrors([
                'error' => "Pojazdu {$vehicle->marka} {$vehicle->model} nie można usunąć, bo ma historię wizyt w warsztacie.",
            ]);
        }

        $vehicle->delete();

        return redirect()->route('klient.vehicles.index')->with('status', 'Pojazd został usunięty.');
    }

    private function authorizeOwnership(Pojazd $vehicle): void
    {
        if ($vehicle->id_uzytkownika !== auth()->id()) {
            abort(403, 'Brak dostępu do tego pojazdu.');
        }
    }
}