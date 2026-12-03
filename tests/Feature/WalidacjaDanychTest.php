<?php

namespace Tests\Feature;

use App\Models\Pojazd;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\TworzyDaneWarsztatu;
use Tests\TestCase;

/**
 * Walidacja danych: jednolity zapis numerów pojazdu, format VIN, edycja tylko własnych
 * pojazdów oraz poprawność danych osobowych i hasła przy rejestracji.
 */
class WalidacjaDanychTest extends TestCase
{
    use RefreshDatabase, TworzyDaneWarsztatu;

    public function test_numer_rejestracyjny_i_vin_sa_zapisywane_wielkimi_literami_bez_spacji(): void
    {
        $klient = $this->uzytkownik('klient');

        $this->actingAs($klient)
            ->post(route('klient.vehicles.store'), [
                'marka'               => 'Skoda',
                'model'               => 'Fabia',
                'numer_rejestracyjny' => ' lu 54321 ',
                'vin'                 => 'tmbjj45j 0 8 3123456',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('pojazdy', [
            'id_uzytkownika'      => $klient->id_uzytkownika,
            'numer_rejestracyjny' => 'LU54321',
            'vin'                 => 'TMBJJ45J083123456',
        ]);
    }

    public function test_odrzuca_zajety_numer_i_vin_z_niedozwolona_litera(): void
    {
        $klient = $this->uzytkownik('klient');
        $this->pojazd($this->uzytkownik('klient'), 'LU12345');

        $this->actingAs($klient)
            ->post(route('klient.vehicles.store'), [
                'marka'               => 'Opel',
                'model'               => 'Corsa',
                'numer_rejestracyjny' => 'lu 12345',
                'vin'                 => 'WVWZZZ1JZXWO00001',
            ])
            ->assertSessionHasErrors(['numer_rejestracyjny', 'vin']);

        $this->assertSame(1, Pojazd::count(), 'Błędny pojazd nie może zostać zapisany.');
    }

    public function test_klient_nie_edytuje_cudzego_pojazdu(): void
    {
        $wlasciciel = $this->uzytkownik('klient');
        $obcy = $this->uzytkownik('klient');
        $pojazd = $this->pojazd($wlasciciel, 'LU12345');

        $this->actingAs($obcy)
            ->put(route('klient.vehicles.update', $pojazd), [
                'marka'               => 'Toyota',
                'model'               => 'Yaris',
                'numer_rejestracyjny' => 'LU12345',
            ])
            ->assertForbidden();

        $this->assertSame('Corolla', $pojazd->fresh()->model);
    }

    public function test_rejestracja_odrzuca_bledne_dane_osobowe_i_slabe_haslo(): void
    {
        $this->post('/register', [
            'imie'                  => 'Jan3',
            'nazwisko'              => 'Kowalski',
            'email'                 => 'nowy@test.pl',
            'telefon'               => 'abc',
            'password'              => 'samelitery',
            'password_confirmation' => 'samelitery',
        ])->assertSessionHasErrors(['imie', 'telefon', 'password']);

        $this->assertDatabaseMissing('uzytkownicy', ['email' => 'nowy@test.pl']);
        $this->assertGuest();
    }
}
