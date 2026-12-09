{{-- Przełącznik motywu na stronach bez menu bocznego (logowanie, rejestracja, podgląd rezerwacji) --}}
<button type="button" data-przelacz-motyw aria-label="Zmień motyw" title="Zmień motyw (jasny / ciemny)"
        class="fixed top-4 right-4 z-50 w-11 h-11 flex items-center justify-center bg-karta border border-zinc-700 text-zinc-400 hover:text-orange-400 hover:border-orange-600 transition" style="border-radius: 2px;">
    <svg aria-hidden="true" class="tylko-ciemny" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"></circle><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"></path></svg>
    <svg aria-hidden="true" class="tylko-jasny" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"></path></svg>
</button>
