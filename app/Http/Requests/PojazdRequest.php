<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Walidacja formularza dodawania i edycji pojazdu w panelu klienta
class PojazdRequest extends FormRequest
{
    // Przy edycji klient może zmieniać tylko własny pojazd
    public function authorize(): bool
    {
        $pojazd = $this->route('vehicle');

        return !$pojazd
            || $pojazd->id_uzytkownika === $this->user()->id_uzytkownika;
    }

    // Jednolity zapis przed walidacją: wielkie litery, bez spacji
    protected function prepareForValidation(): void
    {
        $this->merge([
            'numer_rejestracyjny' =>
                self::normalizuj($this->input('numer_rejestracyjny')),
            'vin' => self::normalizuj($this->input('vin')),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('vehicle')?->id_pojazdu;

        return [
            'marka' => ['required', 'string', 'max:50'],
            'model' => ['required', 'string', 'max:50'],
            'rok_produkcji' => ['nullable', 'integer', 'digits:4',
                'min:1950', 'max:' . (date('Y') + 1)],
            'numer_rejestracyjny' => ['required', 'regex:/^[A-Z0-9]{4,10}$/',
                Rule::unique('pojazdy', 'numer_rejestracyjny')
                    ->ignore($id, 'id_pojazdu')],
            'vin' => ['nullable', 'regex:/^[A-HJ-NPR-Z0-9]{17}$/',
                Rule::unique('pojazdy', 'vin')->ignore($id, 'id_pojazdu')],
        ];
    }

    public function messages(): array
    {
        return [
            'numer_rejestracyjny.regex' =>
                'Numer rejestracyjny może zawierać tylko litery i cyfry (od 4 do 10 znaków).',
            'numer_rejestracyjny.unique' =>
                'Pojazd o tym numerze rejestracyjnym jest już w systemie.',
            'vin.regex' => 'VIN musi mieć 17 znaków – cyfry i litery bez I, O oraz Q.',
            'vin.unique' => 'Pojazd o tym numerze VIN jest już w systemie.',
        ];
    }

    public function attributes(): array
    {
        return [
            'rok_produkcji' => 'rok produkcji',
            'numer_rejestracyjny' => 'numer rejestracyjny',
            'vin' => 'VIN',
        ];
    }

    // Używane też przy wizycie telefonicznej (NowaWizytaController)
    public static function normalizuj(?string $wartosc): ?string
    {
        if ($wartosc === null) {
            return null;
        }

        $wynik = preg_replace('/\s+/u', '', mb_strtoupper($wartosc));

        return $wynik === '' ? null : $wynik;
    }
}
