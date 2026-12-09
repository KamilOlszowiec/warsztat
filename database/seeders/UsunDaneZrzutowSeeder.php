<?php

namespace Database\Seeders;

use App\Models\Pojazd;
use App\Models\Rezerwacja;
use App\Models\Specjalizacja;
use App\Models\Usluga;
use App\Models\Uzytkownik;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Usuwa dane dodane przez ZrzutyEkranuSeeder (klientów z domeny @zrzuty.test wraz z ich wizytami i pojazdami).
 * Usuwa też usługę „Geometria kół” i dzisiejszą wizytę Piotra Nowaka na Toyocie LU12345. Wizyty klientów demonstracyjnych i wpisy grafiku pozostają bez zmian.
 *
 * Uruchomienie: php artisan db:seed --class=UsunDaneZrzutowSeeder
 */
class UsunDaneZrzutowSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $klienci = Uzytkownik::where('email', 'like', '%@zrzuty.test')->pluck('id_uzytkownika');

            // Protokoły i usługi rezerwacji usuwają się kaskadowo razem z rezerwacjami
            $wizyty = Rezerwacja::whereIn('id_klienta', $klienci)->delete();

            // Dzisiejsza wizyta Piotra na Toyocie Jana dodana do zrzutu protokołu
            $wizyty += Rezerwacja::whereHas('pojazd', fn ($q) => $q->where('numer_rejestracyjny', 'LU12345'))
                ->whereHas('mechanik', fn ($q) => $q->where('email', 'piotr@warsztat.pl'))
                ->whereDate('termin_rozpoczecia', today())
                ->delete();
            Pojazd::whereIn('id_uzytkownika', $klienci)->delete();
            Uzytkownik::whereIn('id_uzytkownika', $klienci)->delete();

            // Usługa i specjalizacja dodane tylko na potrzeby alertu „usługa bez mechanika”
            Usluga::where('nazwa', 'Geometria kół')->delete();
            Specjalizacja::where('nazwa', 'Geometria')->delete();

            $this->command?->info("Usunięto {$klienci->count()} klientów i {$wizyty} wizyt.");
        });
    }
}
