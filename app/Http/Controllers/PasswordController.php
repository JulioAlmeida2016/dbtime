<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('auth.change-password');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ], [
            'current_password.required' => 'Informe sua senha atual.',
            'current_password.current_password' => 'A senha atual informada está incorreta.',
            'password.required' => 'Informe uma nova senha.',
            'password.min' => 'A nova senha deve conter pelo menos 12 caracteres.',
            'password.confirmed' => 'A confirmação não corresponde à nova senha.',
        ]);

        $user = $request->user();
        if (Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'A nova senha deve ser diferente da senha atual.',
            ]);
        }

        $user->password = $validated['password'];
        $user->save();

        return redirect()
            ->route('password.edit')
            ->with('status', 'Senha alterada com sucesso.');
    }
}
