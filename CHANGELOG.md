# Changelog

## v1.1.7

### 🇵🇱 Dodano
- Profiler lagow (`/atom lag`): pokazuje ktore pluginy / taski / tiki swiatow powoduja lag (peak i srednia na tik), z `/atom lag reset`. Nowa sekcja `performance.profiler` w atom.yml.

### 🇵🇱 Naprawiono
- NetherNet (`ext-datachannel`): serwery ICE (STUN/TURN) z `ice-servers` sa teraz przekazywane do transportu datachannel, a przy braku konfiguracji uzywany jest publiczny STUN - naprawia polaczenia z innej sieci (blad "door"/InitialConnection). Bledna lista ICE nie wywala juz polaczen (bezpieczny fallback).

### 🇬🇧 Added
- Lag profiler (`/atom lag`): shows which plugins / tasks / world ticks cause lag (peak and average per tick), with `/atom lag reset`. New `performance.profiler` section in atom.yml.

### 🇬🇧 Fixed
- NetherNet (`ext-datachannel`): ICE servers (STUN/TURN) from `ice-servers` are now forwarded to the datachannel transport, and a public STUN server is used when none is configured - fixes cross-network connections (the "door"/InitialConnection error). A bad ICE list no longer breaks connections (safe fallback).

## v1.1.6

### 🇵🇱 Zmieniono
- Komenda `/help` w stylu Atom-MP: stylizowana lista komend ze stronami oraz szczegoly komendy (`/help <komenda>`).

### 🇬🇧 Changed
- `/help` command restyled in Atom-MP style: a paginated, styled command list plus per-command details (`/help <command>`).

## v1.1.5

### 🇵🇱 Dodano
- Komendy `/gamemode` (alias `/gm`) oraz `/fly` (wlacz/wylacz latanie), z opcjonalnym celem (uprawnienia `.others`).
- `/atom worldtp <swiat> [gracz]`: teleport na bezpieczny spawn swiata, z automatycznym zaladowaniem swiata, jesli nie jest wczytany.
- Konfigurowalne aliasy komend w sekcji `command-aliases` w atom.yml.

### 🇵🇱 Zmieniono
- Dopracowany, spojny wyglad komunikatow komend i panelu `/atom`.
- Numer wersji pokazywany w panelu `/atom`.

### 🇬🇧 Added
- `/gamemode` (alias `/gm`) and `/fly` commands, with an optional target player (`.others` permissions).
- `/atom worldtp <world> [player]`: teleport to a world's safe spawn, auto-loading the world if it is not loaded.
- Configurable command aliases under `command-aliases` in atom.yml.

### 🇬🇧 Changed
- Polished, consistent styling of command messages and the `/atom` panel.
- Version number now shown in the `/atom` panel.

## v1.1.4

### 🇵🇱 Dodano
- Query-spoof: mnożnik slotów `slot-multiplier` (0.1–5.0) oraz `dynamic-slots` (max = pokazana liczba graczy + 1).

### 🇵🇱 Naprawiono
- Wyciek pamięci: cache geolokalizacji rósł bez limitu przy wielu unikalnych adresach IP; teraz ograniczony do 10000 wpisów, co zapobiega narastaniu zużycia RAM i CPU w czasie.

### 🇬🇧 Added
- Query-spoof: `slot-multiplier` (0.1–5.0) and `dynamic-slots` (max = shown player count + 1).

### 🇬🇧 Fixed
- Memory leak: the geo-lookup cache grew without bound across many unique IPs; it is now capped at 10000 entries, preventing RAM/CPU creep over time.

## v1.1.3

### 🇵🇱 Naprawiono
- MiscA (`RequestChunkRadiusPacket`) nie wyrzuca już przy wejściu graczy z wysokim render distance. Za duży radius jest po cichu przycinany, karany jest tylko radius ujemny (spreparowany pakiet).

### 🇵🇱 Dodano
- Komenda `/atom verify <gracz>`: otwiera graczowi okno GUI z blokami (trawa wśród ziemi). Po poprawnym kliknięciu IP trafia na listę zweryfikowanych anty-bota, po 3 błędach gracz jest wyrzucany.

### 🇵🇱 Zmieniono
- Domyślny `max-radius` checka `misc a` podniesiony z 64 na 128.

### 🇬🇧 Fixed
- MiscA (`RequestChunkRadiusPacket`) no longer kicks joining players with a high render distance. A too-large radius is silently clamped; only a negative radius (a crafted packet) is punished.

### 🇬🇧 Added
- `/atom verify <player>` command: opens a block-picker GUI for the player (grass among dirt). A correct click adds the IP to the anti-bot verified list; after 3 wrong clicks the player is kicked.

### 🇬🇧 Changed
- Default `max-radius` of the `misc a` check raised from 64 to 128.

## v1.1.2

### 🇵🇱 Dodano
- Kolorowe liczniki CPS/s i PING/s w statystykach (biały <4k, żółty 4-8k, czerwony 8-12k, ciemnoczerwony 12k+), bez górnego limitu.
- Wsparcie NetherNet przez `ext-datachannel` jako alternatywa dla `ext-webrtc` (`ext-webrtc` ma pierwszeństwo).

### 🇬🇧 Added
- Colored CPS/s and PING/s stat counters (white <4k, yellow 4-8k, red 8-12k, dark red 12k+), no upper cap.
- NetherNet support via `ext-datachannel` as an alternative to `ext-webrtc` (`ext-webrtc` takes priority).

## v1.1.1-BETA

> ⚠️ Wersja testowa (pre-release), autoupdater jej nie pobiera. / Test build (pre-release), the auto-updater does not download it.

### 🇵🇱 Dodano
- Eksperymentalne wsparcie NetherNet przez `ext-datachannel` jako alternatywa dla `ext-webrtc`.

### 🇬🇧 Added
- Experimental NetherNet support via `ext-datachannel` as an alternative to `ext-webrtc`.

## v1.1.1

### 🇵🇱 Dodano
- Mocniejszy anty-bot: wykrywanie fali połączeń, limit podsieci /24, analiza nicków, wykrywanie ID urządzenia, wynik ryzyka, tryb ochrony z wymuszonym reconnectem, kick botów sprzed wykrycia (sekcja `antibot`).
- Podmiana informacji w query (`query-spoof`): nazwa, software, wersja, mapa, typ gry, ukrycie pluginów i nicków, własny licznik i limit graczy.
- Dopisywanie nowych opcji do `atom.yml` i `atom-config.yml` przy starcie (stary plik jako `.bak`).

### 🇬🇧 Added
- Stronger anti-bot: connection-wave detection, /24 subnet limit, nickname analysis, device-ID detection, risk score, protection mode with forced reconnect, kicking bots that joined right before detection (the `antibot` section).
- Query info spoofing (`query-spoof`): name, software, version, map, game type, hiding plugins and nicknames, custom player count and slot limit.
- New options appended to `atom.yml` and `atom-config.yml` on startup (old file saved as `.bak`).

## v1.1.0

### 🇵🇱 Naprawiono
- Czytelny komunikat zamiast `has a broken signature` przy uszkodzonym `.phar`; jeśli jest kopia, uruchamiana jest poprzednia wersja.
- Jasny komunikat przy braku miejsca na dysku podczas startu.
- Autoupdater sprawdza kompletność pobrania i zostawia `.phar.bak` przed podmianą.

### 🇬🇧 Fixed
- Clear message instead of `has a broken signature` for a damaged `.phar`; the previous version is started if a copy exists.
- Clear message when running out of disk space on startup.
- The auto-updater verifies the download is complete and keeps a `.phar.bak` before replacing.

## v1.0.9

### 🇵🇱 Dodano
- API dla pluginów `AtomGuard::getInstance()->checkConnection($session)` dla graczy tworzonych bez pakietu logowania (boty, NPC, proxy).

### 🇬🇧 Added
- Plugin API `AtomGuard::getInstance()->checkConnection($session)` for players created without a login packet (bots, NPCs, proxies).

## v1.0.8

### 🇵🇱 Dodano
- Statystyki liczą zablokowane połączenia (CPS/s i PING/s nie spadają do zera w czasie ataku).
- Nowy licznik „Zablokowane".
- IP odrzucone przez anty-bota i blokadę lokalną trafiają na blacklistę.
- Anty-bot liczy połączenia z adresu lokalnego (127.0.0.1).

### 🇬🇧 Added
- Live stats count blocked connections (CPS/s and PING/s don't drop to zero during an attack).
- New "Blocked" counter.
- IPs rejected by the anti-bot and local-address block are added to the blacklist.
- The anti-bot counts connections from the local address (127.0.0.1).

## v1.0.7

### 🇵🇱 Dodano
- Blokada połączeń z adresu lokalnego (`block-localhost` w sekcji `vpn-blacklist`).

### 🇬🇧 Added
- Blocking connections from a local address (`block-localhost` in the `vpn-blacklist` section).

## v1.0.6

### 🇵🇱 Dodano
- Wsparcie pluginów z nowszym API (`plugins.allow-newer-api`).
- Błąd wczytania/włączenia pluginu nie wyłącza serwera (`plugins.stop-on-load-error`).

### 🇬🇧 Added
- Support for plugins with a newer API (`plugins.allow-newer-api`).
- A plugin that fails to load or enable no longer shuts the server down (`plugins.stop-on-load-error`).

## v1.0.5

### 🇵🇱 Dodano
- Przywrócone stałe `ResourcePackClientResponsePacket::STATUS_REFUSED`, `STATUS_SEND_PACKS`, `STATUS_HAVE_ALL_PACKS`, `STATUS_COMPLETED`.

### 🇬🇧 Added
- Restored `ResourcePackClientResponsePacket::STATUS_REFUSED`, `STATUS_SEND_PACKS`, `STATUS_HAVE_ALL_PACKS`, `STATUS_COMPLETED` constants.

## v1.0.4

### 🇵🇱 Dodano
- Przywrócone stałe `ResourcePackClientResponsePacket::STATUS_REFUSED`, `STATUS_SEND_PACKS`, `STATUS_HAVE_ALL_PACKS`, `STATUS_COMPLETED`.

### 🇬🇧 Added
- Restored `ResourcePackClientResponsePacket::STATUS_REFUSED`, `STATUS_SEND_PACKS`, `STATUS_HAVE_ALL_PACKS`, `STATUS_COMPLETED` constants.

## v1.0.3

### 🇵🇱 Dodano
- Aktualizacja configów przy starcie (stary plik jako `.bak`).
- Powiadomienia o błędach pluginów z plikiem i linią; błąd pluginu nie wyłącza serwera (sekcja `plugin-errors`).
- `/bugreport <opis>` (`/bug`) zapisuje zgłoszenie z pozycją, pingiem, TPS i listą pluginów.
- Automatyczne raporty ze stack trace w `atom/reports`, opcjonalnie Discord (`/atom reports`).
- Wsparcie WaterdogPE (`proxy.enabled`): prawdziwe IP i XUID zza proxy.
- `/atom` pokazuje tryb proxy i liczbę błędów pluginów.

### 🇵🇱 Naprawiono
- Nie dało się wejść na serwer w v1.0.2 (uszkodzone wczytywanie ekwipunku kreatywnego).
- Źle wcięta opcja `max-per-ip` checka `login c`.

### 🇬🇧 Added
- Config updates on startup (old file saved as `.bak`).
- Plugin error notifications with file and line; a plugin error no longer shuts the server down (the `plugin-errors` section).
- `/bugreport <description>` (`/bug`) saves a report with position, ping, TPS and plugin list.
- Automatic reports with full stack trace in `atom/reports`, optionally to Discord (`/atom reports`).
- WaterdogPE support (`proxy.enabled`): real IP and XUID from behind the proxy.
- `/atom` shows the proxy mode and plugin error count.

### 🇬🇧 Fixed
- Players couldn't join on v1.0.2 (broken creative inventory loading).
- The `max-per-ip` option of the `login c` check was indented wrong.

## v1.0.2

### 🇵🇱 Naprawiono
- Część komunikatów była po polsku przy języku angielskim (opisy checków, logi, uprawnienia, pola Discorda, `/tps`, pomoc `/atom`).
- `/atom alerts` w konsoli: „Tylko w grze." zamiast mylącego „Console only.".

### 🇵🇱 Zmieniono
- Usunięto komentarze z kodu (zostały tylko nagłówki licencyjne i wymagane adnotacje).
- Nowa numeracja wersji: po v1.0.9 przychodzi v1.1.0.
- Opis każdego release'u to lista zmian.

### 🇬🇧 Fixed
- Some messages were in Polish with English selected (check descriptions, logs, permissions, Discord fields, `/tps`, `/atom` help).
- `/atom alerts` in the console now says "In-game only." instead of the misleading "Console only.".

### 🇬🇧 Changed
- Comments removed from the code (only license headers and required annotations remain).
- New version numbering: v1.0.9 is followed by v1.1.0.
- Every release description is a list of changes.

## v1.0.1

### 🇵🇱 Dodano
- Nowy wygląd `/pl` (`/plugins`): liczba pluginów, włączone na zielono, wyłączone na czerwono, wersje.
- `/atom load <plugin>`: włącza wyłączony plugin lub wczytuje nowy `.phar` bez restartu.
- `/atom unload <plugin>`: wyłącza plugin bez restartu.

### 🇬🇧 Added
- New Atom-MP styled `/pl` (`/plugins`): plugin count, enabled in green, disabled in red, versions.
- `/atom load <plugin>`: enables a disabled plugin or loads a new `.phar` without a restart.
- `/atom unload <plugin>`: disables a plugin without a restart.

## v1.0.0

### 🇵🇱 Dodano
- Pierwsze wydanie pod nazwą Atom (wersje zamiast numerów buildów).
- Autoupdater: sprawdza GitHub co godzinę, weryfikuje SHA-256 i wersję.
- Automatyczne wydania przy każdym push do `main` (release tylko po poprawnym starcie serwera).
- Równoważenie obciążenia: zmniejszanie zasięgu widzenia i ticku chunków przy spadku TPS (sekcja `performance`).
- Rozłożony autozapis graczy (5 sekund zamiast jednego ticku).
- Wiki po polsku i angielsku oraz nowe README.

### 🇵🇱 Naprawiono
- Skrypty `start.sh`, `start.cmd` i `start.ps1` szukają `Atom-MP.phar`.
- Ustawienia autoupdatera w `atom-config.yml`.

### 🇬🇧 Added
- First release under the Atom name (versions instead of build numbers).
- Auto-updater: checks GitHub hourly, verifies SHA-256 and version.
- Automatic releases on every push to `main` (release only if the server started correctly).
- Load balancing: lowers view distance and chunk ticking when TPS drops (the `performance` section).
- Spread player autosave (5 seconds instead of one tick).
- Polish and English wiki and a new README.

### 🇬🇧 Fixed
- `start.sh`, `start.cmd` and `start.ps1` look for `Atom-MP.phar`.
- Auto-updater settings are in `atom-config.yml`.
