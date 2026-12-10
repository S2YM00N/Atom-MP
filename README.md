<h1 align="center">Atom-MP</h1>

<p align="center">
	<b>A faster, crash-proof Minecraft: Bedrock Edition server built to handle more players</b><br>
	Fork of <a href="https://github.com/axolotl-pm/PocketMine-MP">Axolotl-PM</a> / <a href="https://github.com/pmmp/PocketMine-MP">PocketMine-MP</a>
</p>

<p align="center">
	<a href="https://github.com/S2YM00N/Atom-MP/releases/latest"><img alt="Release" src="https://img.shields.io/github/v/release/S2YM00N/Atom-MP?label=release"></a>
	<a href="https://github.com/S2YM00N/Atom-MP/releases"><img alt="Downloads" src="https://img.shields.io/github/downloads/S2YM00N/Atom-MP/total"></a>
</p>

<p align="center"><a href="#-polski">🇵🇱 Polski</a> · <a href="#-english">🇬🇧 English</a></p>

---

## 🇵🇱 Polski

Atom-MP to fork **Axolotl-PM** stworzony dla serwerów, które mają się nie wywracać. Silnik jest lepiej zoptymalizowany i utrzyma więcej graczy niż podstawowy Axolotl-PM czy PocketMine-MP, a wbudowany anti-crash **AtomGuard** chroni serwer bez żadnych dodatkowych pluginów. Pełna zgodność z pluginami PocketMine-MP.

### Co ma Atom-MP, czego nie ma Axolotl-PM ani PocketMine-MP

| | PocketMine-MP | Axolotl-PM | **Atom-MP** |
|---|:---:|:---:|:---:|
| Wbudowany anti-crash (22 checki + limit rozmiaru pakietów) | ❌ | ❌ | ✅ |
| Błąd w pakiecie lub pluginie nie wyłącza serwera | ❌ | ❌ | ✅ |
| Wbudowany anty-bot (flood połączeń, limity na IP i podsieć, analiza nicków, wykrywanie fali botów) | ❌ | ❌ | ✅ |
| Blokada VPN i wybranych krajów | ❌ | ❌ | ✅ |
| Podmiana informacji w query (nazwa, software, wersja, liczba graczy) | ❌ | ❌ | ✅ |
| Lepsza rejestracja uderzeń (hitreg z kompensacją pingu) | ❌ | ❌ | ✅ |
| Alerty w grze, logi i powiadomienia na Discordzie | ❌ | ❌ | ✅ |
| `/tps`, statystyki na żywo, blokowanie komend, własne MOTD | ❌ | ❌ | ✅ |
| Automatyczne zmniejszanie obciążenia przy spadku TPS (zasięg widzenia, tick chunków) | ❌ | ❌ | ✅ |
| Rozłożony autozapis graczy (bez skoków lagu) | ❌ | ❌ | ✅ |
| Automatyczna aktualizacja `.phar` z GitHuba | ❌ | ❌ | ✅ |
| Aktualizacja `atom.yml` i `atom-config.yml` o nowe opcje bez utraty ustawień | ❌ | ❌ | ✅ |
| Powiadomienia „plugin wyrzuca błąd” z przyczyną, zamiast crasha | ❌ | ❌ | ✅ |
| Zgłoszenia błędów `/bugreport` i automatyczne raporty | ❌ | ❌ | ✅ |
| Wsparcie WaterdogPE (prawdziwe IP i XUID graczy, checki dopasowane do proxy) | ❌ | ❌ | ✅ |
| Konfiguracja i komunikaty po polsku i angielsku | ❌ | ❌ | ✅ |

### Najważniejsze funkcje
- **Ochrona przed crashami.** Pakiety są sprawdzane, zanim trafią do silnika. Błąd, który zwykle wyłączyłby cały serwer, kończy się wyrzuceniem gracza i krótką blokadą jego IP.
- **Stabilne pluginy.** Błąd w evencie, komendzie lub zadaniu pluginu nie wyłącza serwera. Konsola i administracja widzą od razu: `Plugin X wyrzuca błąd: Y spowodowany Z`, bez przekopywania logów.
- **Raporty.** Gracze zgłaszają błędy przez `/bugreport`, a błędy pluginów i zablokowane crashe zapisują się same w `atom/reports` (opcjonalnie na Discorda).
- **WaterdogPE.** `proxy.enabled: true` w `atom.yml`: Atom bierze prawdziwe IP i XUID gracza od proxy i nie blokuje adresu proxy.
- **Więcej graczy.** Gdy TPS spada, serwer sam zmniejsza zasięg widzenia i tick chunków, a potem je przywraca. Szczegóły w [wiki](https://github.com/S2YM00N/Atom-MP/wiki/Wydajnosc-Performance).
- **Mniej spamu w konsoli.** Powtarzające się błędy świata są logowane tylko raz.
- **Konfiguracja bez przepisywania od nowa.** Po wgraniu nowej wersji Atom sam dopisuje nowe opcje do `atom.yml` i `atom-config.yml`, zachowując twoje ustawienia i komentarze (stary plik zostaje jako `.bak`).
- **Konfiguracja** w pliku `atom.yml`, obsługa komendą `/atom`.

### Instalacja
1. Pobierz `Atom-MP.phar` z [Releases](https://github.com/S2YM00N/Atom-MP/releases/latest).
2. Użyj [binarki PHP](https://github.com/axolotl-pm/PHP-Binaries/releases) tak jak dla Axolotl-PM i uruchom serwer przez `start.sh` lub `start.cmd`.
3. Nowe wersje są pobierane automatycznie i działają po restarcie serwera (sekcja `auto-updater` w `atom-config.yml`).

Pełna dokumentacja: [Wiki](https://github.com/S2YM00N/Atom-MP/wiki).

### Jak Atom radzi sobie z atakiem botów

PocketMine-MP i Axolotl-PM nie mają żadnej ochrony przed floodem połączeń na poziomie serwera — każde przychodzące połączenie tworzy sesję gracza, więc przy fali botów (rzędu tysięcy połączeń na sekundę) CPU rośnie do maksimum i serwer przestaje odpowiadać. Atom-MP odrzuca niezweryfikowane połączenia zanim staną się pełną sesją i włącza tryb ochrony.

| Silnik | Ochrona przed floodem połączeń | Zachowanie podczas ataku botów | Serwer online |
|---|:---:|---|:---:|
| PocketMine-MP | ❌ brak | tworzy sesję dla każdego bota, CPU rośnie aż do zadławienia | ❌ nie do zagrania |
| Axolotl-PM | ❌ brak | to samo co PocketMine-MP | ❌ nie do zagrania |
| **Atom-MP** | ✅ wielowarstwowa | limit na IP i podsieć, analiza nicków, wykrycie fali → tryb ochrony z wyzwaniem „połącz się ponownie”, boty wpuszczone tuż przed atakiem są wyrzucane | ✅ działa dalej |

Warstwy anty-bota: limit połączeń na IP, limit na podsieć /24, limit jednoczesnych sesji z jednego IP, analiza nicków (cyfry, powtórzenia, wzorce, czarna lista, seryjne podobne nicki), sprawdzanie ID urządzenia, wykrywanie fali połączeń i wynik ryzyka. W trybie ochrony nowe IP musi połączyć się ponownie po kilku sekundach (boty prawie nigdy nie wracają), a gracze, którzy już grali, wchodzą bez przeszkód. Szczegóły i wszystkie opcje: [wiki](https://github.com/S2YM00N/Atom-MP/wiki/Anti-crash-AtomGuard).

---

## 🇬🇧 English

Atom-MP is a fork of **Axolotl-PM** built for servers that must not go down. The engine is better optimized and can hold more players than stock Axolotl-PM or PocketMine-MP, and the built-in **AtomGuard** anti-crash protects the server without any extra plugins. Fully compatible with PocketMine-MP plugins.

### What Atom-MP has that Axolotl-PM and PocketMine-MP don't

| | PocketMine-MP | Axolotl-PM | **Atom-MP** |
|---|:---:|:---:|:---:|
| Built-in anti-crash (22 checks + packet size limits) | ❌ | ❌ | ✅ |
| A bad packet or plugin error doesn't shut the server down | ❌ | ❌ | ✅ |
| Built-in anti-bot (connection flood, per-IP and per-subnet limits, nickname analysis, bot-wave detection) | ❌ | ❌ | ✅ |
| VPN and country blocking | ❌ | ❌ | ✅ |
| Query info spoofing (name, software, version, player count) | ❌ | ❌ | ✅ |
| Better hit registration (hitreg with ping compensation) | ❌ | ❌ | ✅ |
| In-game alerts, log files and Discord notifications | ❌ | ❌ | ✅ |
| `/tps`, live stats, command blocking, custom MOTD | ❌ | ❌ | ✅ |
| Automatic load reduction when TPS drops (view distance, chunk ticking) | ❌ | ❌ | ✅ |
| Spread player autosave (no lag spikes) | ❌ | ❌ | ✅ |
| Automatic `.phar` updates from GitHub | ❌ | ❌ | ✅ |
| `atom.yml` and `atom-config.yml` get new options without losing your settings | ❌ | ❌ | ✅ |
| "Plugin threw an error" notifications with the cause, instead of a crash | ❌ | ❌ | ✅ |
| `/bugreport` bug reports and automatic reports | ❌ | ❌ | ✅ |
| WaterdogPE support (real player IP and XUID, checks adjusted for the proxy) | ❌ | ❌ | ✅ |
| Polish and English config and messages | ❌ | ❌ | ✅ |

### Key features
- **Crash protection.** Packets are checked before they reach the engine. An error that would normally shut the whole server down instead kicks the player and briefly blocks their IP.
- **Stable plugins.** An error in a plugin event, command or task doesn't take the server down. The console and staff see right away: `Plugin X threw an error: Y caused by Z`, no digging through logs.
- **Reports.** Players report bugs with `/bugreport`, and plugin errors and blocked crashes are saved automatically in `atom/reports` (optionally to Discord).
- **WaterdogPE.** `proxy.enabled: true` in `atom.yml`: Atom takes the player's real IP and XUID from the proxy and never blocks the proxy address.
- **More players.** When TPS drops, the server lowers view distance and chunk ticking by itself, then restores them. Details in the [wiki](https://github.com/S2YM00N/Atom-MP/wiki/Wydajnosc-Performance).
- **Less console spam.** Repeated world errors are logged only once.
- **No reconfiguring from scratch.** After you install a new version, Atom adds the new options to `atom.yml` and `atom-config.yml` by itself, keeping your settings and comments (the old file is left as `.bak`).
- **Configuration** in `atom.yml`, managed with the `/atom` command.

### Installation
1. Download `Atom-MP.phar` from [Releases](https://github.com/S2YM00N/Atom-MP/releases/latest).
2. Use the same [PHP binary](https://github.com/axolotl-pm/PHP-Binaries/releases) as for Axolotl-PM and start the server with `start.sh` or `start.cmd`.
3. New versions are downloaded automatically and applied on the next restart (the `auto-updater` section in `atom-config.yml`).

Full documentation: [Wiki](https://github.com/S2YM00N/Atom-MP/wiki).

### How Atom handles a bot attack

PocketMine-MP and Axolotl-PM have no server-level connection-flood protection — every incoming connection becomes a player session, so during a bot wave (thousands of connections per second) CPU climbs to the maximum and the server stops responding. Atom-MP rejects unverified connections before they become a full session and enters a protection mode.

| Engine | Connection-flood protection | Behaviour during a bot attack | Stays online |
|---|:---:|---|:---:|
| PocketMine-MP | ❌ none | builds a session for every bot, CPU climbs until it chokes | ❌ unplayable |
| Axolotl-PM | ❌ none | same as PocketMine-MP | ❌ unplayable |
| **Atom-MP** | ✅ multi-layer | per-IP and per-subnet limits, nickname analysis, wave detected → protection mode with a "reconnect" challenge, bots that got in just before the attack are kicked | ✅ keeps running |

Anti-bot layers: per-IP connection limit, per-/24-subnet limit, simultaneous-session limit per IP, nickname analysis (digits, repeats, patterns, blacklist, serial lookalike names), device-ID check, connection-wave detection and a risk score. In protection mode a new IP must reconnect after a few seconds (bots almost never come back), while players who have already played get in untouched. Details and all options: [wiki](https://github.com/S2YM00N/Atom-MP/wiki/Anti-crash-AtomGuard).

---

<p align="center">
	Atom-MP: <b>Leaventi</b> & <b>LionSquad</b> · Based on <a href="https://github.com/axolotl-pm/PocketMine-MP">Axolotl-PM</a> and <a href="https://github.com/pmmp/PocketMine-MP">PocketMine-MP</a> · <a href="LICENSE">LGPL-3.0</a>
</p>
