<?php

namespace Modules\Finanzas\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Finanzas\Entities\Category;

/**
 * Categorías de gasto e ingreso (se administran en Ajustes). No se borran: se archivan, porque sus movimientos las
 * siguen usando; una archivada ya no sale en la captura.
 */
class CategoryController extends Controller
{
    public function store(Request $request)
    {
        $tipo = $request->input('type');
        $datos = $request->validate($this->reglas($request, $tipo) + [
            'type' => ['required', Rule::in(array_keys(Category::TIPOS))],
        ], $this->mensajes(), $this->atributos());

        $categoria = Category::create($datos + ['position' => (int) Category::where('type', $tipo)->max('position') + 1]);

        return $this->respuesta($request, $categoria, 'Categoría creada.', 201);
    }

    public function update(Request $request, Category $category)
    {
        $this->authorize('update', $category);
        $datos = $request->validate($this->reglas($request, $category->type, $category), $this->mensajes(), $this->atributos());
        $category->fill($datos)->save();

        return $this->respuesta($request, $category, 'Categoría guardada.');
    }

    public function archive(Request $request, Category $category)
    {
        $this->authorize('update', $category);
        $category->archived_at = $category->archived_at ? null : now();
        $category->save();

        return $this->respuesta($request, $category, $category->archived_at ? 'Categoría archivada.' : 'Categoría activa otra vez.');
    }

    private function reglas(Request $request, ?string $tipo, ?Category $categoria = null): array
    {
        return [
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('categories', 'name')->where('user_id', $request->user()->id)->where('type', $tipo ?? '')->ignore($categoria?->id),
            ],
            'icon' => ['nullable', 'string', 'max:16'],
            'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    private function mensajes(): array
    {
        return ['name.unique' => 'Ya tienes una categoría con ese nombre.'];
    }

    private function atributos(): array
    {
        return ['name' => 'nombre', 'icon' => 'ícono', 'color' => 'color', 'type' => 'tipo'];
    }

    private function respuesta(Request $request, Category $categoria, string $mensaje, int $estado = 200)
    {
        return $request->wantsJson()
            ? response()->json(['categoria' => $categoria->only('id', 'type', 'name', 'icon', 'color', 'archived_at'), 'mensaje' => $mensaje], $estado)
            : redirect()->route('ajustes.index')->withFragment('categorias')->with('success', $mensaje);
    }
}
