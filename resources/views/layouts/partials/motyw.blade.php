{{-- Motyw ustawiany przed wyrenderowaniem strony, żeby przy jasnym motywie nie mignął ciemny ekran.
     Wybór użytkownika jest zapamiętywany w przeglądarce, a bez wyboru obowiązuje ustawienie systemu. --}}
<script>
    (function () {
        var motyw = null;
        try { motyw = localStorage.getItem('motyw'); } catch (e) {}
        if (motyw !== 'jasny' && motyw !== 'ciemny') {
            motyw = window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'jasny' : 'ciemny';
        }
        document.documentElement.dataset.motyw = motyw;

        document.addEventListener('click', function (e) {
            if (!e.target.closest('[data-przelacz-motyw]')) {
                return;
            }
            var nowy = document.documentElement.dataset.motyw === 'jasny' ? 'ciemny' : 'jasny';
            document.documentElement.dataset.motyw = nowy;
            try { localStorage.setItem('motyw', nowy); } catch (e) {}
        });
    })();
</script>
