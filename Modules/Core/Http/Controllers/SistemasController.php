<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\systems;
use Illuminate\Http\Request;
use Throwable;

class SistemasController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('can:datos.sistemas.index')->only('index');
        $this->middleware('can:datos.sistemas.store')->only('store');
        $this->middleware('can:datos.sistemas.update')->only('update');
        $this->middleware('can:datos.sistemas.destroy')->only('destroy');
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $paginate = $request->paginate ? $request->paginate : 10;
        $name = $request->name;
        $sistemas = systems::where('name', 'like', '%' . $name . '%')
            ->paginate($paginate)
            ->appends(request()->query());

        return view('core::sistemas.index', compact('name', 'sistemas'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|min:3',
            'db_name' => 'required|min:3'
        ]);

        try {
            systems::create([
                'name' => $request->name,
                'db_name' => $request->db_name
            ]);
            return redirect()->route('datos.sistemas.index')->with('success', 'Sistema creado correctamente.');
        } catch (\Throwable $th) {
            return back()->with('error', $th->getMessage());
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $request->validate([
            'name' => 'required|min:3',
            'db_name' => 'required|min:3'
        ]);

        try {
            systems::where('id', $id)->update([
                'name' => $request->name,
                'db_name' => $request->db_name
            ]);

            return redirect()->route('datos.sistemas.index')->with('success', 'Actualizado correctamente.');
        } catch (Throwable $e) {
            return back()->with('error', 'Error al actualizar.', $e->getMessage());
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $sistema = systems::with('roles')->where('id', $id)->first();

        if (count($sistema->roles) > 0) {
            return back()->with('error', 'El sistema cuenta con roles asignados.');
        }

        $sistema->delete();
        return back()->with('success', 'Eliminado correctamente.');
    }
}
