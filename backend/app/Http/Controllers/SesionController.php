<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class SesionController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        // Sanctum solo abre sesión para los orígenes de SANCTUM_STATEFUL_DOMAINS.
        abort_unless($request->hasSession(), 403, 'Origen no permitido para iniciar sesión.');

        $credenciales = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Escribe el correo.',
            'email.email' => 'El correo no es válido.',
            'password.required' => 'Escribe la contraseña.',
        ]);

        if (! Auth::guard('web')->attempt($credenciales)) {
            throw ValidationException::withMessages([
                'email' => 'El correo o la contraseña no son correctos.',
            ]);
        }

        $request->session()->regenerate();

        return response()->json($this->datos(Auth::guard('web')->user()));
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json($this->datos($request->user()));
    }

    public function destroy(Request $request): Response
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    private function datos(User $usuario): array
    {
        return [
            'nombre' => $usuario->name,
            'email' => $usuario->email,
        ];
    }
}
