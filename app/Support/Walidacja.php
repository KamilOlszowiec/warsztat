<?php
namespace App\Support;

use Illuminate\Validation\Rules\Password;

// Wspólne reguły walidacji danych osobowych, używane we wszystkich formularzach
class Walidacja
{
    // Litery (także polskie), pojedyncze spacje, myślniki i apostrofy, np. „Kowalska-Nowak”
    public const WZOR_IMIENIA = "/^\\pL+(?:[ '-]\\pL+)*$/u";

    // 9–12 cyfr z opcjonalnym „+” na początku, np. 500100200 lub +48500100200
    public const WZOR_TELEFONU = '/^\+?[0-9]{9,12}$/';

    public static function imie(): array
    {
        return ['string', 'max:50', 'regex:' . self::WZOR_IMIENIA];
    }

    public static function telefon(): array
    {
        return ['regex:' . self::WZOR_TELEFONU];
    }

    public static function haslo(): Password
    {
        return Password::min(8)->letters()->numbers();
    }

    // Usuwa spacje, myślniki i nawiasy, żeby „511 222 333” i „511-222-333” były tym samym numerem
    public static function normalizujTelefon(?string $telefon): ?string
    {
        if ($telefon === null) {
            return null;
        }

        $wynik = preg_replace('/[\s\-()]/u', '', $telefon);

        return $wynik === '' ? null : $wynik;
    }

    public static function komunikaty(): array
    {
        return [
            'imie.regex'     => 'Imię może zawierać tylko litery, spacje, myślniki i apostrofy.',
            'nazwisko.regex' => 'Nazwisko może zawierać tylko litery, spacje, myślniki i apostrofy.',
            'telefon.regex'  => 'Podaj numer telefonu składający się z 9–12 cyfr (opcjonalnie z „+” na początku).',
        ];
    }

    public static function atrybuty(): array
    {
        return [
            'imie'     => 'imię',
            'nazwisko' => 'nazwisko',
            'telefon'  => 'telefon',
        ];
    }
}
