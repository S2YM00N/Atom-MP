## 🇵🇱 Atom-MP

Fork **Axolotl-PM**: lepiej zoptymalizowany silnik, który utrzyma więcej graczy niż podstawowy, z wbudowanym anti-crashem **AtomGuard**. Zgodny z pluginami PocketMine-MP.

- **Anti-crash:** 22 checki pakietów i limit rozmiaru pakietów sprawdzany przed dekodowaniem
- **Ochrona przed crashami:** błąd w pakiecie lub pluginie nie wyłącza serwera, tylko wyrzuca gracza i na chwilę blokuje jego IP
- **Stabilne pluginy:** zadanie pluginu, które ciągle rzuca błędami, jest wyłączane
- **Anty-bot:** limity połączeń na IP i tryb ochrony przy ataku botów
- **Blokada VPN i krajów**
- **Hitreg:** rejestracja uderzeń z kompensacją pingu
- **Alerty** w grze, logi i powiadomienia na Discordzie
- **`/atom`, `/tps`**, statystyki na żywo, blokowanie komend, własne MOTD
- **Wydajność:** przy spadku TPS serwer sam zmniejsza zasięg widzenia i tick chunków, autozapis graczy rozłożony w czasie
- **Autoupdater:** nowa wersja `.phar` pobiera się sama i działa po restarcie
- Konfiguracja i komunikaty po polsku i angielsku

## 🇬🇧 Atom-MP

A fork of **Axolotl-PM**: a better optimized engine that can hold more players than the stock one, with the **AtomGuard** anti-crash built in. Compatible with PocketMine-MP plugins.

- **Anti-crash:** 22 packet checks and packet size limits checked before decoding
- **Crash protection:** a bad packet or plugin error doesn't shut the server down, it kicks the player and briefly blocks their IP
- **Stable plugins:** a plugin task that keeps throwing errors gets disabled
- **Anti-bot:** per-IP connection limits and a protection mode during bot attacks
- **VPN and country blocking**
- **Hitreg:** hit registration with ping compensation
- **Alerts** in-game, log files and Discord notifications
- **`/atom`, `/tps`**, live stats, command blocking, custom MOTD
- **Performance:** when TPS drops the server lowers view distance and chunk ticking by itself, player autosave is spread over time
- **Auto-updater:** new `.phar` versions download automatically and apply on restart
- Polish and English config and messages

**Instalacja / Installation:** pobierz / download `Atom-MP.phar`, uruchom / run `start.sh` / `start.cmd`.

Wiki: https://github.com/S2YM00N/Atom-MP/wiki

Autor / Author: **Leaventi** & **LionSquad**
