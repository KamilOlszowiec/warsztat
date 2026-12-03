<?php

// ustawienia działania warsztatu, można do enuma dać
return [

    // Na ile dni naprzód można rezerwować wizyty
    'dni_naprzod' => (int) env('WARSZTAT_DNI_NAPRZOD', 60),

    // Najpóźniej ile godzin przed wizytą klient może ją sam anulować lub przełożyć
    'limit_zmian_godzin' => (int) env('WARSZTAT_LIMIT_ZMIAN_GODZIN', 2),

];
