<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('kod') – @yield('tytul') · Warsztat</title>
    @include('layouts.partials.motyw')
    <style>
        /* Strona błędu nie korzysta z Vite (może się wyświetlić także przy problemie z zasobami),
           dlatego kolory obu motywów są zdefiniowane tutaj */
        :root { color-scheme: dark; --tlo: #15161A; --karta: #1F2128; --ramka: #27272A; --tekst: #F4F4F5;
            --tekst-mocny: #FAFAFA; --tekst-slaby: #A1A1AA; --link: #D4D4D8; --akcent: #F97316; --przycisk: #EA580C; --przycisk-hover: #C2410C; }
        :root[data-motyw="jasny"] { color-scheme: light; --tlo: #F4F4F5; --karta: #FFFFFF; --ramka: #E4E4E7; --tekst: #18181B;
            --tekst-mocny: #18181B; --tekst-slaby: #52525B; --link: #3F3F46; --akcent: #1D4ED8; --przycisk: #2563EB; --przycisk-hover: #1D4ED8; }
        html, body { margin: 0; min-height: 100%; background: var(--tlo); color: var(--tekst);
            font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; }
        .strona { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; box-sizing: border-box; }
        .karta { max-width: 440px; width: 100%; background: var(--karta); border: 1px solid var(--ramka); border-radius: 2px; padding: 36px 32px; }
        .logo { display: inline-flex; align-items: center; gap: 10px; margin-bottom: 28px; color: var(--tekst-mocny); font-weight: 700; text-decoration: none; }
        .logo span { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; background: var(--przycisk); border-radius: 2px; }
        .kod { font-family: ui-monospace, Menlo, Consolas, monospace; font-size: 12px; letter-spacing: 1px; color: var(--akcent); margin: 0 0 8px; }
        h1 { font-size: 24px; line-height: 1.25; margin: 0 0 12px; }
        p.opis { font-size: 15px; line-height: 1.6; color: var(--tekst-slaby); margin: 0 0 28px; }
        .przycisk { display: inline-flex; align-items: center; min-height: 44px; padding: 0 20px; background: var(--przycisk); color: #FFFFFF;
            font-size: 14px; font-weight: 600; text-decoration: none; border-radius: 2px; }
        .przycisk:hover { background: var(--przycisk-hover); }
        .link { margin-left: 16px; color: var(--link); font-size: 14px; text-decoration: none; }
        .link:hover { color: var(--tekst-mocny); }
        .motyw { position: fixed; top: 16px; right: 16px; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center;
            background: var(--karta); border: 1px solid var(--ramka); border-radius: 2px; color: var(--tekst-slaby); cursor: pointer; }
        .motyw:hover { color: var(--akcent); }
        :root[data-motyw="jasny"] .tylko-ciemny, :root:not([data-motyw="jasny"]) .tylko-jasny { display: none; }
    </style>
</head>
<body>
    <button type="button" class="motyw" data-przelacz-motyw aria-label="Zmień motyw" title="Zmień motyw (jasny / ciemny)">
        <svg aria-hidden="true" class="tylko-ciemny" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path></svg>
        <svg aria-hidden="true" class="tylko-jasny" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"></path></svg>
    </button>
    <main class="strona">
        <div class="karta">
            <a href="{{ url('/') }}" class="logo">
                <span>
                    <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z"></path>
                    </svg>
                </span>
                Warsztat
            </a>
            <p class="kod">BŁĄD @yield('kod')</p>
            <h1>@yield('tytul')</h1>
            <p class="opis">@yield('opis')</p>
            <a href="{{ url('/') }}" class="przycisk">Strona główna</a>
            <a href="javascript:history.back()" class="link">← Wróć</a>
        </div>
    </main>
</body>
</html>
