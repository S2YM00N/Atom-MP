# Changelog

## v1.1.2

### 🇵🇱 Dodano
- Kolorowanie licznikow w statystykach (`/atom stats` i pasek): CPS/s oraz PING/s zmieniaja kolor wraz z obciazeniem (bialy ponizej 4k, zolty 4-8k, czerwony 8-12k, ciemnoczerwony 12k+), zeby od razu bylo widac skale ataku. Liczniki nie maja gornego limitu.
- Wsparcie NetherNet przez rozszerzenie `ext-datachannel` jako alternatywa dla `ext-webrtc` (wczesniej jako wersja testowa). Jesli hosting nie ma `ext-webrtc`, ale ma `ext-datachannel`, serwer uruchomi NetherNet na nim zamiast go pomijac. Gdy brakuje obu, w logu jest czytelny komunikat, a serwer startuje dalej. `ext-webrtc` ma pierwszenstwo.

### 🇬🇧 Added
- Colored stat counters (`/atom stats` and bar): CPS/s and PING/s change color with load (white below 4k, yellow 4-8k, red 8-12k, dark red 12k+) so the scale of an attack is visible at a glance. Counters have no upper cap.
- NetherNet support via the `ext-datachannel` extension as an alternative to `ext-webrtc` (previously a test build). If the host has no `ext-webrtc` but does have `ext-datachannel`, the server runs NetherNet on it instead of skipping it. When both are missing, the log shows a clear message and the server still starts. `ext-webrtc` takes priority.

## v1.1.1-BETA

> ⚠️ Wersja testowa (pre-release). Nie instaluj jej na serwerze produkcyjnym — autoupdater jej nie pobiera. / Test build (pre-release). Do not install it on a production server — the auto-updater does not download it.

### 🇵🇱 Dodano
- Eksperymentalne wsparcie dla NetherNet przez rozszerzenie `ext-datachannel`, jako alternatywa dla `ext-webrtc`. Jeśli hosting nie ma `ext-webrtc`, ale ma `ext-datachannel` (np. standardowe PocketMine), serwer uruchomi NetherNet na tym rozszerzeniu zamiast całkiem go pomijać. Gdy brakuje obu rozszerzeń, w logu pojawia się czytelny komunikat, które pliki (`webrtc.so` / `datachannel.so`) są widoczne, a serwer startuje dalej (bez NetherNet). Transport `ext-webrtc` ma pierwszeństwo, gdy jest dostępny.

### 🇬🇧 Added
- Experimental NetherNet support via the `ext-datachannel` extension, as an alternative to `ext-webrtc`. If the host has no `ext-webrtc` but does have `ext-datachannel` (e.g. stock PocketMine), the server runs NetherNet on that extension instead of skipping it entirely. When both extensions are missing, the log shows a clear message listing which files (`webrtc.so` / `datachannel.so`) are visible, and the server still starts (without NetherNet). The `ext-webrtc` transport takes priority when available.

## v1.1.1

### 🇵🇱 Dodano
- Mocniejszy anty-bot. Oprócz limitów na IP wykrywa falę połączeń (na sekundę i w 10s), liczy połączenia z jednej podsieci /24, analizuje nicki (za dużo cyfr, powtórzenia znaków, wzorce, czarna lista słów, seryjne podobne nicki jak Bot12/Bot47/Bot99), sprawdza to samo ID urządzenia z różnymi nickami i sumuje to w wynik ryzyka. W trybie ochrony nowe IP musi połączyć się ponownie po kilku sekundach (boty prawie nigdy nie wracają), a gracze, którzy już grali, wchodzą bez przeszkód. Boty, które weszły tuż przed wykryciem ataku, są wyrzucane. Wszystko konfigurowalne w sekcji `antibot` w `atom.yml`.
- Podmiana informacji w query (`query-spoof` w `atom.yml`): własna nazwa serwera, software, wersja, mapa, typ gry, ukrycie listy pluginów i nicków, doliczanie graczy i własny limit miejsc widoczny na listach serwerów i stronach statusu.
- `atom.yml` i `atom-config.yml` są uzupełniane o nowe opcje przy każdym starcie serwera, więc po wgraniu nowej wersji nie trzeba konfigurować pluginu od nowa. Twoje ustawienia i komentarze zostają, stary plik jest zapisywany jako `.bak`.

### 🇬🇧 Added
- Stronger anti-bot. On top of per-IP limits it detects a connection wave (per second and over 10s), counts connections from one /24 subnet, analyses nicknames (too many digits, repeated characters, patterns, a word blacklist, serial lookalike names like Bot12/Bot47/Bot99), checks the same device ID used with different nicknames and sums it into a risk score. In protection mode a new IP must reconnect after a few seconds (bots almost never come back), while players who have already played get in untouched. Bots that got in just before the attack was detected are kicked. Everything is configurable in the `antibot` section of `atom.yml`.
- Query info spoofing (`query-spoof` in `atom.yml`): a custom server name, software, version, map, game type, hiding the plugin list and nicknames, adding to the player count and a custom slot limit shown on server lists and status sites.
- `atom.yml` and `atom-config.yml` get new options added on every server start, so after installing a new version you don't have to configure the plugin from scratch. Your settings and comments are kept, and the old file is saved as `.bak`.

## v1.1.0

### 🇵🇱 Naprawiono
- Uszkodzony plik `.phar` (np. niepełne wgranie albo wgranie w trybie tekstowym) kończył się niezrozumiałym błędem `has a broken signature`. Teraz serwer pisze po polsku i angielsku, że plik jest uszkodzony i skąd pobrać nowy, a jeśli jest kopia poprzedniej wersji, uruchamia ją.
- Brak miejsca na dysku przy starcie (kopiowanie do `/tmp`) daje jasny komunikat zamiast błędu podpisu.
- Autoupdater sprawdza, czy pobrany plik zapisał się w całości, i przed podmianą zostawia kopię poprzedniej wersji (`.phar.bak`).

### 🇬🇧 Fixed
- A damaged `.phar` file (e.g. an incomplete upload or an upload in text mode) ended with an unclear `has a broken signature` error. The server now says in Polish and English that the file is damaged and where to download a new one, and if a copy of the previous version exists, it starts that one.
- Running out of disk space on startup (copying to `/tmp`) gives a clear message instead of a signature error.
- The auto-updater checks that the downloaded file was written completely and keeps a copy of the previous version (`.phar.bak`) before replacing it.

## v1.0.9

### 🇵🇱 Dodano
- API dla pluginów: `AtomGuard::getInstance()->checkConnection($session)`. Pluginy, które tworzą graczy bez pakietu logowania (boty, NPC, własne proxy), mogą przepuścić takie połączenie przez anty-bota, blokadę adresu lokalnego i VPN. Zwraca powód odrzucenia albo `null`. Połączenie jest liczone w CPS, a odrzucone także w blackliście i liczniku „Zablokowane”.

### 🇬🇧 Added
- Plugin API: `AtomGuard::getInstance()->checkConnection($session)`. Plugins that create players without a login packet (bots, NPCs, custom proxies) can run such a connection through the anti-bot, the local address block and VPN blocking. Returns the rejection reason or `null`. The connection counts towards CPS, and rejected ones also towards the blacklist and the "Blocked" counter.

## v1.0.8

### 🇵🇱 Dodano
- Statystyki na żywo (`/atom stats`) liczą też zablokowane połączenia: próby połączeń i pingi z zablokowanych IP są wliczane do CPS/s i PING/s, więc w czasie ataku liczniki nie spadają do zera.
- Nowy licznik „Zablokowane” w statystykach: wszystkie odrzucone połączenia (anty-bot, blokada IP, VPN/kraj, adres lokalny).
- IP odrzucone przez anty-bota i blokadę adresu lokalnego trafiają na blacklistę.
- Anty-bot liczy też połączenia z adresu lokalnego (127.0.0.1), więc boty uruchomione na maszynie serwera nie omijają limitów.

### 🇬🇧 Added
- Live stats (`/atom stats`) also count blocked connections: connection attempts and pings from blocked IPs are included in CPS/s and PING/s, so the counters don't drop to zero during an attack.
- A new "Blocked" counter in the stats: every rejected connection (anti-bot, IP block, VPN/country, local address).
- IPs rejected by the anti-bot and the local address block are added to the blacklist.
- The anti-bot also counts connections from the local address (127.0.0.1), so bots started on the server machine don't bypass the limits.

## v1.0.7

### 🇵🇱 Dodano
- Blokada połączeń z adresu lokalnego (127.0.0.1 / ::1): boty uruchomione na maszynie serwera nie omijają już checków, tylko są od razu rozłączane. Opcja `block-localhost` w sekcji `vpn-blacklist` w `atom.yml` (domyślnie włączona, nie dotyczy adresów z `proxy.trusted-ips`).

### 🇬🇧 Added
- Blocking connections from a local address (127.0.0.1 / ::1): bots started on the server machine no longer bypass the checks, they are disconnected right away. The `block-localhost` option in the `vpn-blacklist` section of `atom.yml` (on by default, doesn't apply to addresses in `proxy.trusted-ips`).

## v1.0.6

### 🇵🇱 Dodano
- Wsparcie dla pluginów z nowszym API: plugin wymagający np. API 5.52.0 wczyta się na Atom-MP, z ostrzeżeniem w konsoli (`plugins.allow-newer-api` w `atom-config.yml`).
- Plugin, który nie da się wczytać lub włączyć, nie wyłącza już serwera. Zostaje pominięty, a w konsoli widać, którego pliku dotyczy błąd (`plugins.stop-on-load-error`).

### 🇬🇧 Added
- Support for plugins with a newer API: a plugin that requires e.g. API 5.52.0 loads on Atom-MP, with a warning in the console (`plugins.allow-newer-api` in `atom-config.yml`).
- A plugin that fails to load or enable no longer shuts the server down. It's skipped, and the console shows which file the error is about (`plugins.stop-on-load-error`).

## v1.0.5

### 🇵🇱 Dodano
- Wsparcie dla starszych pluginów: stałe `ResourcePackClientResponsePacket::STATUS_REFUSED`, `STATUS_SEND_PACKS`, `STATUS_HAVE_ALL_PACKS` i `STATUS_COMPLETED` znowu działają i wskazują na nowe wartości protokołu.

### 🇬🇧 Added
- Support for older plugins: the `ResourcePackClientResponsePacket::STATUS_REFUSED`, `STATUS_SEND_PACKS`, `STATUS_HAVE_ALL_PACKS` and `STATUS_COMPLETED` constants work again and point to the new protocol values.

## v1.0.4

### 🇵🇱 Dodano
- Wsparcie dla starszych pluginów: stałe `ResourcePackClientResponsePacket::STATUS_REFUSED`, `STATUS_SEND_PACKS`, `STATUS_HAVE_ALL_PACKS` i `STATUS_COMPLETED` znowu działają i wskazują na nowe wartości protokołu.

### 🇬🇧 Added
- Support for older plugins: the `ResourcePackClientResponsePacket::STATUS_REFUSED`, `STATUS_SEND_PACKS`, `STATUS_HAVE_ALL_PACKS` and `STATUS_COMPLETED` constants work again and point to the new protocol values.

## v1.0.3

### 🇵🇱 Dodano
- Aktualizacja configów: po aktualizacji Atom dopisuje do `atom.yml` i `atom-config.yml` nowe opcje z domyślnymi wartościami. Twoje ustawienia i komentarze zostają, poprzedni plik jest zapisany jako `.bak`.
- Powiadomienia o błędach pluginów: konsola i gracze z `atom.command` widzą „Plugin X wyrzuca błąd: Y spowodowany Z” z plikiem i linią, bez przekopywania logów. Błąd w evencie, komendzie lub zadaniu pluginu nie wyłącza serwera (sekcja `plugin-errors`).
- Zgłoszenia błędów: `/bugreport <opis>` (`/bug`) zapisuje zgłoszenie z pozycją, pingiem, TPS i listą pluginów i powiadamia administrację.
- Automatyczne raporty: błędy pluginów, zablokowane crashe i błędy zadań zapisują raport z pełnym stack trace w `atom/reports`, opcjonalnie też na Discorda. Lista: `/atom reports` (sekcja `reports`).
- Wsparcie WaterdogPE: `proxy.enabled: true` w `atom.yml`. Atom bierze prawdziwe IP i XUID gracza od proxy, nigdy nie blokuje adresu proxy, zdejmuje limit pakietów na IP, a anty-bot, limit połączeń, blokada VPN i hitreg działają poprawnie za proxy (sekcja `proxy`).
- `/atom` pokazuje tryb proxy i liczbę błędów pluginów.

### 🇵🇱 Naprawiono
- Nie dało się wejść na serwer w v1.0.2: wyrzucało z błędem „A server-side error occurred” przez uszkodzone wczytywanie ekwipunku kreatywnego. Test przed wydaniem sprawdza to teraz.
- Opcja `max-per-ip` checka `login c` była źle wcięta w `atom.yml`, więc nie działała.

### 🇬🇧 Added
- Config updates: after an update Atom adds new options with default values to `atom.yml` and `atom-config.yml`. Your settings and comments stay, the previous file is saved as `.bak`.
- Plugin error notifications: the console and players with `atom.command` see "Plugin X threw an error: Y caused by Z" with the file and line, no digging through logs. An error in a plugin event, command or task doesn't shut the server down (the `plugin-errors` section).
- Bug reports: `/bugreport <description>` (`/bug`) saves a report with the position, ping, TPS and plugin list and notifies the staff.
- Automatic reports: plugin errors, blocked crashes and task errors save a report with the full stack trace in `atom/reports`, optionally to Discord too. List: `/atom reports` (the `reports` section).
- WaterdogPE support: `proxy.enabled: true` in `atom.yml`. Atom takes the player's real IP and XUID from the proxy, never blocks the proxy address, lifts the per-IP packet limit, and the anti-bot, connection limit, VPN blocking and hitreg work correctly behind the proxy (the `proxy` section).
- `/atom` shows the proxy mode and the number of plugin errors.

### 🇬🇧 Fixed
- Players couldn't join on v1.0.2: they were kicked with "A server-side error occurred" because loading the creative inventory was broken. The pre-release test now checks this.
- The `max-per-ip` option of the `login c` check was indented wrong in `atom.yml`, so it didn't work.

## v1.0.2

### 🇵🇱 Naprawiono
- Przy języku angielskim część komunikatów była po polsku: opisy checków, logi zablokowanych crashy, wyłączonych zadań pluginów i blokad VPN, opisy uprawnień, pola alertów na Discordzie, opis `/tps` i `<gracz>` w pomocy `/atom`.
- `/atom alerts` wpisane w konsoli pokazywało mylący komunikat „Console only.”; teraz „Tylko w grze.” / „In-game only.”.

### 🇵🇱 Zmieniono
- Z kodu usunięto komentarze. Zostały tylko nagłówki licencyjne i adnotacje, których silnik potrzebuje do działania.
- Nowa numeracja wersji: po v1.0.9 przychodzi v1.1.0.
- Opis każdego release'u zawiera listę zmian.

### 🇬🇧 Fixed
- With English selected, some messages were still in Polish: check descriptions, logs of blocked crashes, disabled plugin tasks and VPN blocks, permission descriptions, Discord alert fields, the `/tps` description and `<gracz>` in the `/atom` help.
- `/atom alerts` typed in the console showed a misleading "Console only." message; it now says "In-game only.".

### 🇬🇧 Changed
- Comments were removed from the code. Only license headers and annotations the engine needs at runtime remain.
- New version numbering: v1.0.9 is followed by v1.1.0.
- Every release description lists its changes.

## v1.0.1

### 🇵🇱 Dodano
- Nowy wygląd `/pl` (`/plugins`) w stylu Atom-MP: liczba pluginów, włączone na zielono, wyłączone na czerwono, wersje.
- `/atom load <plugin>`: włącza wyłączony plugin albo wczytuje nowy `.phar` z folderu `plugins` bez restartu.
- `/atom unload <plugin>`: wyłącza plugin bez restartu (odmawia, gdy inny plugin go wymaga).
- Test komend `/pl`, `/atom load` i `/atom unload` na prawdziwym serwerze przed każdym releasem.

### 🇬🇧 Added
- New Atom-MP styled `/pl` (`/plugins`): plugin count, enabled in green, disabled in red, versions.
- `/atom load <plugin>`: enables a disabled plugin or loads a new `.phar` from the `plugins` folder without a restart.
- `/atom unload <plugin>`: disables a plugin without a restart (refuses when another plugin depends on it).
- `/pl`, `/atom load` and `/atom unload` are tested on a real server before every release.

## v1.0.0

### 🇵🇱 Dodano
- Pierwsze wydanie pod nazwą Atom: wersje v1.0.0, v1.0.1 itd. zamiast numerów buildów.
- Autoupdater: sprawdza GitHub co godzinę, pobiera nowy `Atom-MP.phar`, weryfikuje sumę SHA-256 i wersję, nowa wersja działa po restarcie.
- Automatyczne wydania: każdy push do `main` buduje `.phar`, uruchamia serwer testowo i publikuje release tylko, gdy serwer wstał poprawnie.
- Równoważenie obciążenia: przy spadku TPS serwer sam zmniejsza zasięg widzenia i tick chunków, a potem je przywraca (sekcja `performance` w `atom-config.yml`).
- Rozłożony autozapis graczy: zapis trwa 5 sekund zamiast jednego ticku, bez skoku lagu.
- Wiki po polsku i angielsku oraz nowe README.

### 🇵🇱 Naprawiono
- Skrypty `start.sh`, `start.cmd` i `start.ps1` szukają `Atom-MP.phar`.
- Ustawienia autoupdatera są w `atom-config.yml`, który Atom faktycznie czyta.

### 🇬🇧 Added
- First release under the Atom name: versions v1.0.0, v1.0.1 etc. instead of build numbers.
- Auto-updater: checks GitHub every hour, downloads the new `Atom-MP.phar`, verifies the SHA-256 checksum and version, the new version applies after a restart.
- Automatic releases: every push to `main` builds the `.phar`, test-starts the server and publishes a release only if the server started correctly.
- Load balancing: when TPS drops the server lowers view distance and chunk ticking by itself, then restores them (the `performance` section in `atom-config.yml`).
- Spread player autosave: saving takes 5 seconds instead of one tick, with no lag spike.
- Polish and English wiki and a new README.

### 🇬🇧 Fixed
- `start.sh`, `start.cmd` and `start.ps1` look for `Atom-MP.phar`.
- Auto-updater settings are in `atom-config.yml`, which Atom actually reads.
