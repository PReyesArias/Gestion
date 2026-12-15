<?php

namespace App\Http\Controllers\Tesoreria;

use App\Http\Controllers\Controller;
use App\Models\Tercero;
use App\Support\Rut;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TerceroController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('q'));

        return view('tesoreria.terceros.index', [
            'buscar' => $buscar,
            'terceros' => Tercero::query()
                ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q
                    ->where('nombre', 'like', '%'.$buscar.'%')
                    ->orWhere('rut', 'like', '%'.Rut::normalizar($buscar).'%')))
                ->orderBy('nombre')->paginate(50)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('tesoreria.terceros.form', ['tercero' => new Tercero(['activo' => true, 'tipo_documento' => 'RUT'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        Tercero::create($this->validar($request));

        return redirect()->route('tesoreria.terceros.index')->with('ok', 'Cliente/proveedor creado.');
    }

    public function edit(Tercero $tercero): View
    {
        return view('tesoreria.terceros.form', ['tercero' => $tercero]);
    }

    public function update(Request $request, Tercero $tercero): RedirectResponse
    {
        $tercero->update($this->validar($request));

        return redirect()->route('tesoreria.terceros.index')->with('ok', 'Cliente/proveedor actualizado.');
    }

    private function validar(Request $request): array
    {
        $datos = $request->validate([
            'tipo_documento' => ['required', 'in:RUT,CI,OTRO'],
            'rut' => ['nullable', 'string', 'max:20'],
            'nombre' => ['required', 'string', 'max:150'],
            'abreviatura' => ['nullable', 'string', 'max:30'],
            'direccion' => ['nullable', 'string', 'max:150'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:100'],
        ]);

        if ($datos['tipo_documento'] === 'RUT' && $datos['rut'] && ! Rut::esValido($datos['rut'])) {
            back()->withInput()->withErrors(['rut' => 'El RUT no es válido.'])->throwResponse();
        }

        foreach (['es_cliente', 'es_proveedor', 'es_empleado', 'es_institucion', 'activo'] as $marca) {
            $datos[$marca] = $request->boolean($marca);
        }

        return $datos;
    }
}
