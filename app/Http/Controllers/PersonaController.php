<?php

namespace App\Http\Controllers;

use App\Models\AiPersona;
use App\Services\OllamaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PersonaController extends Controller
{
    public function index()
    {
        $personas = Auth::user()
            ->aiPersonas()
            ->latest()
            ->get();

        return view('personas.index', compact('personas'));
    }

    public function create()
    {
        $models = [];

        try {
            $models = app(OllamaService::class)->listModels();
        } catch (\Throwable $e) {
            report($e);
        }

        return view('personas.create', compact('models'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'system_prompt' => 'required|string|max:5000',
            'default_model' => 'nullable|string|max:100',
            'temperature' => 'required|numeric|between:0,2',
            'top_p' => 'required|numeric|between:0,1',
            'num_ctx' => 'required|integer|min:512|max:32768',
            'max_tokens' => 'nullable|integer|min:1',
            'is_default' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($validated) {
            $isDefault = $validated['is_default'] ?? false;

            if ($isDefault) {
                Auth::user()->aiPersonas()->update([
                    'is_default' => false,
                ]);
            }

            Auth::user()->aiPersonas()->create($validated);
        });

        return redirect()
            ->route('personas.index')
            ->with('success', 'Persona berhasil dibuat.');
    }

    public function edit(AiPersona $persona)
    {
        abort_unless($persona->user_id === Auth::id(), 403);

        $models = [];

        try {
            $models = app(OllamaService::class)->listModels();
        } catch (\Throwable $e) {
            report($e);
        }

        return view('personas.edit', compact('persona', 'models'));
    }

    public function update(Request $request, AiPersona $persona)
    {
        abort_unless($persona->user_id === Auth::id(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'system_prompt' => 'required|string|max:5000',
            'default_model' => 'nullable|string|max:100',
            'temperature' => 'required|numeric|between:0,2',
            'top_p' => 'required|numeric|between:0,1',
            'num_ctx' => 'required|integer|min:512|max:32768',
            'max_tokens' => 'nullable|integer|min:1',
            'is_default' => 'nullable|boolean',
        ]);

        DB::transaction(function () use ($validated, $persona) {
            $isDefault = $validated['is_default'] ?? false;

            if ($isDefault) {
                Auth::user()->aiPersonas()
                    ->where('id', '!=', $persona->id)
                    ->update(['is_default' => false]);
            }

            $persona->update($validated);
        });

        return redirect()
            ->route('personas.index')
            ->with('success', 'Persona berhasil diperbarui.');
    }

    public function destroy(AiPersona $persona)
    {
        abort_unless($persona->user_id === Auth::id(), 403);

        $persona->delete();

        return redirect()
            ->route('personas.index')
            ->with('success', 'Persona berhasil dihapus.');
    }
}
