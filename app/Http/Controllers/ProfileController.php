<?php
namespace App\Http\Controllers;

use App\Support\Walidacja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', ['user' => auth()->user()]);
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        // Dane konta służbowego zmienia administrator, pracownik może zmienić tylko hasło
        if ($user->czyPracownik()) {
            return back()->withErrors([
                'error' => 'Dane konta służbowego może zmienić tylko administrator.',
            ]);
        }

        $request->merge(['telefon' => Walidacja::normalizujTelefon($request->input('telefon'))]);

        $data = $request->validate([
            'imie' => ['required', ...Walidacja::imie()],
            'nazwisko' => ['required', ...Walidacja::imie()],
            'email' => ['required', 'email', 'max:100', Rule::unique('uzytkownicy', 'email')->ignore($user->id_uzytkownika, 'id_uzytkownika')],
            'telefon' => ['nullable', ...Walidacja::telefon()],
        ], Walidacja::komunikaty(), Walidacja::atrybuty());

        $emailZmieniony = $data['email'] !== $user->email;

        $user->fill($data);

        if ($emailZmieniony) {
            $user->email_verified_at = null; // wymuszamy ponowną weryfikację nowego adresu
        }

        $user->save();

        if ($emailZmieniony) {
            $user->sendEmailVerificationNotification();
            return redirect()->route('verification.notice')
                ->with('status', 'Email zmieniony — zweryfikuj nowy adres, żeby dalej korzystać z konta.');
        }

        return back()->with('status', 'Dane profilu zostały zaktualizowane.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'confirmed', Walidacja::haslo()],
        ]);

        $user = auth()->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Podane obecne hasło jest nieprawidłowe.']);
        }

        if (Hash::check($request->password, $user->password)) {
            return back()->withErrors(['password' => 'Nowe hasło musi różnić się od obecnego.']);
        }

        $user->update(['password' => Hash::make($request->password)]);

        return back()->with('status', 'Hasło zostało zmienione.');
    }
}