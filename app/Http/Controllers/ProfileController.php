<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        return view('profile.show', ['user' => $request->user()]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $request->merge(['phone' => AuthController::normalizePhone((string) $request->input('phone'))]);

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'regex:/^(\+?62|0)8[0-9]{7,12}$/', Rule::unique('users', 'phone')->ignore($user->id)],
            'address' => 'required|string|max:500',
            'password' => 'nullable|string|min:8|confirmed',
        ], [
            'email.unique' => 'Email sudah dipakai akun lain.',
            'phone.unique' => 'Nomor telepon sudah dipakai akun lain.',
            'phone.regex' => 'Data tidak valid: format nomor telepon salah.',
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return back()->with('status', 'Data profil berhasil diperbarui.');
    }
}
