## 🇵🇱 Atom-MP

Fork **Axolotl-PM**: lepiej zoptymalizowany silnik, który utrzyma więcej graczy niż podstawowy, z wbudowanym anti-crashem **AtomGuard**. Zgodny z pluginami PocketMine-MP.

- **Anti-crash:** 22 checki pakietów i limit rozmiaru pakietów sprawdzany przed dekodowaniem
- **Ochrona przed crashami:** błąd w pakiecie nie wyłącza serwera, tylko wyrzuca gracza i na chwilę blokuje jego IP
- **Stabilne pluginy:** błąd w evencie, komendzie lub zadaniu pluginu nie wyłącza serwera, a administracja widzi „Plugin X wyrzuca błąd: Y spowodowany Z”
- **Raporty:** `/bugreport` dla graczy i automatyczne raporty błędów w `atom/reports` oraz na Discordzie
- **WaterdogPE:** tryb proxy z prawdziwym IP i XUID graczy
- **Anty-bot:** limity połączeń na IP i tryb ochrony przy ataku botów
- **Blokada VPN i krajów**
- **Hitreg:** rejestracja uderzeń z kompensacją pingu
- **Alerty** w grze, logi i powiadomienia na Discordzie
- **`/atom`, `/tps`**, statystyki na żywo, blokowanie komend, własne MOTD
- **Wydajność:** przy spadku TPS serwer sam zmniejsza zasięg widzenia i tick chunków, autozapis graczy rozłożony w czasie
- **Autoupdater:** nowa wersja `.phar` pobiera się sama i działa po restarcie, a `atom.yml` i `atom-config.yml` dostają nowe opcje bez utraty ustawień
- Konfiguracja i komunikaty po polsku i angielsku

## 🇬🇧 Atom-MP

A fork of **Axolotl-PM**: a better optimized engine that can hold more players than the stock one, with the **AtomGuard** anti-crash built in. Compatible with PocketMine-MP plugins.

- **Anti-crash:** 22 packet checks and packet size limits checked before decoding
- **Crash protection:** a bad packet doesn't shut the server down, it kicks the player and briefly blocks their IP
- **Stable plugins:** an error in a plugin event, command or task doesn't shut the server down, and staff see "Plugin X threw an error: Y caused by Z"
- **Reports:** `/bugreport` for players and automatic error reports in `atom/reports` and on Discord
- **WaterdogPE:** proxy mode with the players' real IP and XUID
- **Anti-bot:** per-IP connection limits and a protection mode during bot attacks
- **VPN and country blocking**
- **Hitreg:** hit registration with ping compensation
- **Alerts** in-game, log files and Discord notifications
- **`/atom`, `/tps`**, live stats, command blocking, custom MOTD
- **Performance:** when TPS drops the server lowers view distance and chunk ticking by itself, player autosave is spread over time
- **Auto-updater:** new `.phar` versions download automatically and apply on restart, and `atom.yml` and `atom-config.yml` get new options without losing your settings
- Polish and English config and messages

**Instalacja / Installation:** pobierz / download `Atom-MP.phar`, uruchom / run `start.sh` / `start.cmd`.

Wiki: https://github.com/S2YM00N/Atom-MP/wiki

Autor / Author: **Leaventi** & **LionSquad**
