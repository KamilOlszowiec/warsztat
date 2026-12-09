<?php

namespace Database\Seeders;

use App\Models\GrafikPracownika;
use App\Models\Pojazd;
use App\Models\Rezerwacja;
use App\Models\Specjalizacja;
use App\Models\Usluga;
use App\Models\Uzytkownik;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * TYMCZASOWE dane do zrzutów ekranu, w skali zbliżonej do makiety panelu administratora:
 * - dwa poprzednie tygodnie: 1–2 zakończone wizyty dziennie na mechanika (z protokołami),
 * - bieżący tydzień: dziś 2 wizyty na mechanika, w pozostałe dni 1–2,
 * - dokładnie 3 przyszłe rezerwacje oczekujące na zatwierdzenie,
 * - jedna przyszła wizyta mechanika, który w tym dniu nie ma zmiany (urlop),
 * - usługa „Geometria kół” ze specjalizacją, której nie ma żaden mechanik,
 * - brak grafiku na następny tydzień,
 * - dzisiejsza, jeszcze niezakończona wizyta Piotra Nowaka na Toyocie Jana Zielińskiego
 *   (do zrzutu formularza protokołu z zaleceniami z poprzedniej wizyty).
 * Dzięki temu panel główny pokazuje te same rodzaje alertów co makieta.
 *
 * Uruchomienie: php artisan db:seed --class=ZrzutyEkranuSeeder
 * Usunięcie:    php artisan db:seed --class=UsunDaneZrzutowSeeder
 *
 * Wymaga wcześniej wczytanych danych demonstracyjnych (mechanicy, usługi, godziny pracy).
 * Klienci z tego seedera mają adresy w domenie @zrzuty.test.
 */
class ZrzutyEkranuSeeder extends Seeder
{
    private array $przebiegi = [];

    public function run(): void
    {
        mt_srand(2026); // powtarzalne dane przy każdym uruchomieniu

        $mechanicy = Uzytkownik::where('rola', 'pracownik')->with('specjalizacje')->orderBy('id_uzytkownika')->get();
        $uslugi = Usluga::where('czy_aktywna', true)->get();

        if ($mechanicy->isEmpty() || $uslugi->isEmpty()) {
            $this->command?->error('Brak mechaników lub usług – najpierw uruchom: php artisan migrate:fresh --seed');
            return;
        }

        $pojazdy = $this->klienciIPojazdy();

        DB::transaction(function () use ($mechanicy, $uslugi, $pojazdy) {
            // Najpierw stała wizyta do zrzutu protokołu, żeby losowe wizyty jej nie zajęły
            $this->wizytaDoProtokolu($uslugi);

            $poczatekTygodnia = today()->startOfWeek(); // poniedziałek bieżącego tygodnia
            $od = $poczatekTygodnia->copy()->subWeeks(2);
            $do = $poczatekTygodnia->copy()->addDays(4); // piątek bieżącego tygodnia

            // Mechanik „na urlopie” w najbliższy dzień roboczy po dzisiejszym – jego wizyta będzie bez obsady
            $dzienUrlopu = today()->addDay();
            while ($dzienUrlopu->isWeekend()) {
                $dzienUrlopu->addDay();
            }
            $naUrlopie = $mechanicy->last();

            for ($dzien = $od->copy(); $dzien->lte($do); $dzien->addDay()) {
                if ($dzien->isWeekend()) {
                    continue;
                }

                foreach ($mechanicy as $mechanik) {
                    $urlop = $mechanik->is($naUrlopie) && $dzien->isSameDay($dzienUrlopu);

                    if ($urlop) {
                        // Usunięcie zmiany z danych demonstracyjnych, jeśli istniała – mechanik ma wolne
                        GrafikPracownika::where('id_pracownika', $mechanik->id_uzytkownika)
                            ->whereDate('data', $dzien)->delete();
                    } else {
                        $this->grafik($mechanik, $dzien);
                    }

                    $ile = match (true) {
                        $urlop             => 1,
                        $dzien->isToday()  => 2,
                        $dzien->lt(today()) => mt_rand(1, 100) <= 70 ? mt_rand(1, 2) : 0,
                        default            => mt_rand(1, 2),
                    };

                    $this->wizytyMechanika($mechanik, $dzien->copy(), $uslugi, $pojazdy, $ile);
                }
            }

            $this->trzyOczekujace($pojazdy);
            $this->uslugaBezMechanika();
        });

        $this->command?->info('Dodano dane do zrzutów ekranu: ' . Rezerwacja::whereIn('id_pojazdu', $pojazdy->pluck('id_pojazdu'))->count() . ' wizyt.');
    }

    /**
     * 8 klientów z 1–2 pojazdami każdy.
     */
    private function klienciIPojazdy()
    {
        $osoby = [
            ['Krzysztof', 'Zieliński'], ['Agnieszka', 'Wójcik'], ['Marek', 'Kamiński'], ['Ewa', 'Lewandowska'],
            ['Paweł', 'Dąbrowski'], ['Katarzyna', 'Szymańska'], ['Tomasz', 'Woźniak'], ['Monika', 'Kozłowska'],
        ];
        $auta = [
            ['Toyota', 'Corolla'], ['Skoda', 'Octavia'], ['Volkswagen', 'Golf'], ['Opel', 'Astra'], ['Ford', 'Focus'],
            ['Renault', 'Clio'], ['Kia', 'Ceed'], ['Hyundai', 'i30'], ['BMW', 'Seria 3'], ['Audi', 'A4'],
            ['Mazda', '3'], ['Peugeot', '308'],
        ];

        $pojazdy = collect();
        $numer = 1;

        foreach ($osoby as $i => [$imie, $nazwisko]) {
            $klient = Uzytkownik::firstOrCreate(
                ['email' => 'klient' . ($i + 1) . '@zrzuty.test'],
                [
                    'imie' => $imie, 'nazwisko' => $nazwisko,
                    'telefon' => '6' . str_pad((string) (10000000 + $i * 1111111), 8, '0', STR_PAD_LEFT),
                    'password' => Hash::make('haslo1234'), 'rola' => 'klient', 'email_verified_at' => now(),
                ]
            );

            $ile = $i % 3 === 0 ? 2 : 1;
            for ($j = 0; $j < $ile; $j++) {
                [$marka, $model] = $auta[($i * 2 + $j) % count($auta)];
                $pojazd = Pojazd::firstOrCreate(
                    ['numer_rejestracyjny' => 'LU' . str_pad((string) (7000 + $numer++), 5, '0', STR_PAD_LEFT)],
                    ['id_uzytkownika' => $klient->id_uzytkownika, 'marka' => $marka, 'model' => $model, 'rok_produkcji' => 2008 + mt_rand(0, 15)]
                );
                $pojazdy->push($pojazd);
                $this->przebiegi[$pojazd->id_pojazdu] = mt_rand(60, 220) * 1000;
            }
        }

        return $pojazdy;
    }

    private function grafik(Uzytkownik $mechanik, Carbon $dzien): void
    {
        GrafikPracownika::firstOrCreate(
            ['id_pracownika' => $mechanik->id_uzytkownika, 'data' => $dzien->toDateString()],
            ['godzina_od' => '08:00', 'godzina_do' => '16:00']
        );
    }

    /**
     * Dodaje wskazaną liczbę wizyt mechanika w danym dniu, bez nachodzenia na istniejące wizyty.
     */
    private function wizytyMechanika(Uzytkownik $mechanik, Carbon $dzien, $uslugi, $pojazdy, int $ile): void
    {
        $mojeSpecjalizacje = $mechanik->specjalizacje->pluck('id_specjalizacji')->all();
        $mojeUslugi = $uslugi->filter(fn ($u) => in_array($u->id_specjalizacji, $mojeSpecjalizacje))->values();
        if ($mojeUslugi->isEmpty() || $ile === 0) {
            return;
        }

        $zajete = Rezerwacja::where('id_mechanika', $mechanik->id_uzytkownika)
            ->whereDate('termin_rozpoczecia', $dzien)
            ->whereIn('status', ['oczekująca', 'zatwierdzona', 'zakończona'])
            ->get(['termin_rozpoczecia', 'termin_zakonczenia']);

        // Losowe godziny rozpoczęcia, rano i po południu
        $start = $dzien->copy()->setTime([8, 9, 10][mt_rand(0, 2)], mt_rand(0, 1) * 30);
        $zamkniecie = $dzien->copy()->setTime(16, 0);
        $dodane = 0;

        while ($start->lt($zamkniecie) && $dodane < $ile) {
            $wybrane = $mojeUslugi->random(min($mojeUslugi->count(), mt_rand(1, 100) <= 30 ? 2 : 1));
            $koniec = $start->copy()->addMinutes((int) $wybrane->sum('czas_trwania'));
            $koliduje = $zajete->contains(fn ($z) => $start->lt($z->termin_zakonczenia) && $koniec->gt($z->termin_rozpoczecia));

            if ($koniec->lte($zamkniecie) && !$koliduje) {
                $this->wizyta($mechanik, $start->copy(), $koniec->copy(), $wybrane, $pojazdy->random());
                $dodane++;
                $start = $koniec->copy()->addMinutes(30 * mt_rand(1, 4));
            } else {
                $start->addMinutes(30);
            }
        }
    }

    private function wizyta(Uzytkownik $mechanik, Carbon $start, Carbon $koniec, $uslugi, Pojazd $pojazd): void
    {
        // Przeszłe – zakończone (rzadko anulowane), przyszłe – zatwierdzone (oczekujące ustawia trzyOczekujace)
        $status = $koniec->lt(now())
            ? (mt_rand(1, 100) <= 90 ? 'zakończona' : 'anulowana')
            : 'zatwierdzona';

        $rezerwacja = Rezerwacja::create([
            'id_klienta'         => $pojazd->id_uzytkownika,
            'id_pojazdu'         => $pojazd->id_pojazdu,
            'id_mechanika'       => $mechanik->id_uzytkownika,
            'termin_rozpoczecia' => $start,
            'termin_zakonczenia' => $koniec,
            'status'             => $status,
            'uwagi'              => mt_rand(1, 100) <= 20 ? 'Proszę o kontakt telefoniczny przed rozpoczęciem prac.' : null,
        ]);

        $rezerwacja->uslugi()->attach(
            $uslugi->mapWithKeys(fn ($u) => [$u->id_uslugi => ['cena' => $u->cena, 'czas_trwania' => $u->czas_trwania]])->all()
        );

        if ($status === 'zakończona') {
            $this->protokol($rezerwacja, $uslugi, $pojazd, $koniec);
        }
    }

    /**
     * Dzisiejsza wizyta Piotra Nowaka (8:00) na Toyocie Jana Zielińskiego z danych demonstracyjnych.
     * Pojazd ma już zakończoną wizytę z zaleceniami, więc formularz protokołu pokaże panel
     * „Zalecenia z poprzedniej wizyty”. Wizyta zostaje zatwierdzona – do zakończenia na zrzucie.
     */
    private function wizytaDoProtokolu($uslugi): void
    {
        $piotr = Uzytkownik::where('email', 'piotr@warsztat.pl')->with('specjalizacje')->first();
        $toyota = Pojazd::where('numer_rejestracyjny', 'LU12345')->first();

        if (!$piotr || !$toyota || today()->isWeekend()) {
            $this->command?->warn('Pominięto wizytę do zrzutu protokołu (brak danych demo albo dziś jest weekend).');
            return;
        }

        $usluga = $uslugi->firstWhere('id_specjalizacji', $piotr->specjalizacje->first()?->id_specjalizacji);
        if (!$usluga) {
            return;
        }

        $this->grafik($piotr, today());
        $start = today()->setTime(8, 0);

        $wizyta = Rezerwacja::create([
            'id_klienta'         => $toyota->id_uzytkownika,
            'id_pojazdu'         => $toyota->id_pojazdu,
            'id_mechanika'       => $piotr->id_uzytkownika,
            'termin_rozpoczecia' => $start,
            'termin_zakonczenia' => $start->copy()->addMinutes($usluga->czas_trwania),
            'status'             => 'zatwierdzona',
        ]);
        $wizyta->uslugi()->attach($usluga->id_uslugi, ['cena' => $usluga->cena, 'czas_trwania' => $usluga->czas_trwania]);
    }

    /**
     * Najbliższe trzy przyszłe wizyty klientów z tego seedera oczekują na zatwierdzenie.
     */
    private function trzyOczekujace($pojazdy): void
    {
        Rezerwacja::whereIn('id_pojazdu', $pojazdy->pluck('id_pojazdu'))
            ->where('status', 'zatwierdzona')
            ->where('termin_rozpoczecia', '>', now())
            ->orderBy('termin_rozpoczecia')
            ->limit(3)
            ->get()
            ->each(fn ($r) => $r->update(['status' => 'oczekująca']));
    }

    /**
     * Usługa wymagająca specjalizacji, której nie ma żaden mechanik.
     */
    private function uslugaBezMechanika(): void
    {
        $geometria = Specjalizacja::firstOrCreate(['nazwa' => 'Geometria']);

        Usluga::firstOrCreate(
            ['nazwa' => 'Geometria kół'],
            ['opis' => 'Ustawienie zbieżności i kątów kół', 'cena' => 150, 'czas_trwania' => 60,
             'id_specjalizacji' => $geometria->id_specjalizacji, 'czy_aktywna' => true]
        );
    }

    private function protokol(Rezerwacja $rezerwacja, $uslugi, Pojazd $pojazd, Carbon $koniec): void
    {
        $this->przebiegi[$pojazd->id_pojazdu] += mt_rand(500, 3000);

        $zalecenia = [
            'Przy następnej wizycie sprawdzić stan klocków hamulcowych.',
            'Zalecana wymiana płynu hamulcowego w ciągu roku.',
            'Opony letnie bliskie minimalnej głębokości bieżnika.',
            null, null, null,
        ];
        $cena = (float) $uslugi->sum('cena');

        $protokol = $rezerwacja->protokol()->create([
            'przebieg'              => mt_rand(1, 100) <= 80 ? $this->przebiegi[$pojazd->id_pojazdu] : null,
            'opis_prac'             => 'Wykonano: ' . $uslugi->pluck('nazwa')->implode(', ') . '. Prace przebiegły bez zastrzeżeń, pojazd sprawdzony po wykonaniu usługi.',
            'zalecenia'             => $zalecenia[array_rand($zalecenia)],
            'data_nastepnej_wizyty' => mt_rand(1, 100) <= 30 ? $koniec->copy()->addMonths(6)->toDateString() : null,
            'koszt_koncowy'         => mt_rand(1, 100) <= 20 ? $cena + 10 * mt_rand(5, 30) : null,
        ]);

        // Protokół „powstał” w chwili zakończenia wizyty
        $protokol->forceFill(['created_at' => $koniec, 'updated_at' => $koniec])->save();
    }
}
