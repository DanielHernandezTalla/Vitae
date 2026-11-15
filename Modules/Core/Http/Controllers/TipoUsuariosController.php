<?php

namespace Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\type_users;
use Illuminate\Http\Request;
use Throwable;

/**
 * Catálogo de tipos de usuario (Correo empresarial, Compartido, …), usado al dar de alta usuarios.
 * Alta y edición se hacen en modales desde el listado, por eso no hay create/show/edit.
 */
class TipoUsuariosController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('can:datos.typeusers.index')->only('index');
        $this->middleware('can:datos.typeusers.store')->only('store');
        $this->middleware('can:datos.typeusers.update')->only('update');
        $this->middleware('can:datos.typeusers.destroy')->only('destroy');
    }

    public function index(Request $request)
    {
        $paginate = $request->paginate ?: 10;
        $name = $request->name;

        $type_users = type_users::withCount('users')
            ->where('name', 'like', '%' . $name . '%')
            ->orderBy('name')
            ->paginate($paginate)
            ->appends(request()->query());

        return view('core::typeusers.index', compact('name', 'type_users'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:type_users|min:3',
        ]);

        try {
            type_users::create(['name' => $request->name]);

            return redirect()->route('datos.typeusers.index')->with('success', 'Tipo de usuario creado correctamente.');
        } catch (Throwable $e) {
            return back()->with('error', 'El tipo de usuario no pudo crearse: ' . $e->getMessage());
        }
    }

    public function update(Request $request, string $id)
    {
        $request->validate([
            'name' => 'required|min:3|unique:type_users,name,' . $id,
        ]);

        try {
            type_users::where('id', $id)->update(['name' => $request->name]);

            return redirect()->route('datos.typeusers.index')->with('success', 'Tipo de usuario actualizado correctamente.');
        } catch (Throwable $e) {
            return back()->with('error', 'El tipo de usuario no pudo actualizarse: ' . $e->getMessage());
        }
    }

    public function destroy(string $id)
    {
        try {
            $type_user = type_users::withCount('users')->findOrFail($id);

            if ($type_user->users_count > 0) {
                return back()->with('error', 'El tipo de usuario tiene usuarios asignados.');
            }

            $type_user->delete();

            return back()->with('success', 'Tipo de usuario eliminado correctamente.');
        } catch (Throwable $e) {
            return back()->with('error', 'El tipo de usuario no pudo eliminarse: ' . $e->getMessage());
        }
    }
}
