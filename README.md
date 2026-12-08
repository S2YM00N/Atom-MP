<h1 align="center">Atom-MP</h1>

<p align="center">
	<b>Minecraft: Bedrock Edition server software with built-in anti-crash protection</b><br>
	Fork of <a href="https://github.com/axolotl-pm/PocketMine-MP">Axolotl-PM</a> / <a href="https://github.com/pmmp/PocketMine-MP">PocketMine-MP</a>
</p>

<p align="center">
	<a href="https://github.com/S2YM00N/Atom-MP/releases/latest"><img alt="Release" src="https://img.shields.io/github/v/release/S2YM00N/Atom-MP?label=release"></a>
	<a href="https://github.com/S2YM00N/Atom-MP/releases"><img alt="Downloads" src="https://img.shields.io/github/downloads/S2YM00N/Atom-MP/total"></a>
</p>

<p align="center"><a href="#-polski">🇵🇱 Polski</a> · <a href="#-english">🇬🇧 English</a></p>

---

## 🇵🇱 Polski

Atom-MP to Axolotl-PM z wbudowanym w silnik anti-crashem **AtomGuard**. Działa bez dodatkowych pluginów i jest w pełni zgodny z pluginami PocketMine-MP.

### Co ma Atom-MP, czego nie ma Axolotl-PM ani PocketMine-MP

| | PocketMine-MP | Axolotl-PM | **Atom-MP** |
|---|:---:|:---:|:---:|
| Wbudowany anti-crash (22 checki + limit rozmiaru pakietów) | ❌ | ❌ | ✅ |
| Błąd w pakiecie lub pluginie nie wyłącza serwera | ❌ | ❌ | ✅ |
| Wbudowany anty-bot (limity połączeń na IP) | ❌ | ❌ | ✅ |
| Blokada VPN i wybranych krajów | ❌ | ❌ | ✅ |
| Lepsza rejestracja uderzeń (hitreg z kompensacją pingu) | ❌ | ❌ | ✅ |
| Alerty w grze, logi i powiadomienia na Discordzie | ❌ | ❌ | ✅ |
| `/tps`, statystyki na żywo, blokowanie komend, własne MOTD | ❌ | ❌ | ✅ |
| Automatyczna aktualizacja `.phar` z GitHuba | ❌ | ❌ | ✅ |
| Konfiguracja i komunikaty po polsku i angielsku | ❌ | ❌ | ✅ |

### Najważniejsze funkcje
- **Ochrona przed crashami.** Pakiety są sprawdzane, zanim trafią do silnika. Błąd, który zwykle wyłączyłby cały serwer, kończy się wyrzuceniem gracza i krótką blokadą jego IP.
- **Stabilne pluginy.** Zadanie pluginu, które ciągle rzuca błędami, zostaje wyłączone zamiast wyłączać serwer.
- **Mniej spamu w konsoli.** Powtarzające się błędy świata są logowane tylko raz.
- **Konfiguracja** w pliku `atom.yml`, obsługa komendą `/atom`.

### Instalacja
1. Pobierz `Atom-MP.phar` z [Releases](https://github.com/S2YM00N/Atom-MP/releases/latest).
2. Użyj [binarki PHP](https://github.com/axolotl-pm/PHP-Binaries/releases) tak jak dla Axolotl-PM i uruchom serwer przez `start.sh` lub `start.cmd`.
3. Nowe wersje są pobierane automatycznie i działają po restarcie serwera (sekcja `auto-updater` w `pocketmine.yml`).

---

## 🇬🇧 English

Atom-MP is Axolotl-PM with the **AtomGuard** anti-crash built into the engine. It needs no extra plugins and is fully compatible with PocketMine-MP plugins.

### What Atom-MP has that Axolotl-PM and PocketMine-MP don't

| | PocketMine-MP | Axolotl-PM | **Atom-MP** |
|---|:---:|:---:|:---:|
| Built-in anti-crash (22 checks + packet size limits) | ❌ | ❌ | ✅ |
| A bad packet or plugin error doesn't shut the server down | ❌ | ❌ | ✅ |
| Built-in anti-bot (per-IP connection limits) | ❌ | ❌ | ✅ |
| VPN and country blocking | ❌ | ❌ | ✅ |
| Better hit registration (hitreg with ping compensation) | ❌ | ❌ | ✅ |
| In-game alerts, log files and Discord notifications | ❌ | ❌ | ✅ |
| `/tps`, live stats, command blocking, custom MOTD | ❌ | ❌ | ✅ |
| Automatic `.phar` updates from GitHub | ❌ | ❌ | ✅ |
| Polish and English config and messages | ❌ | ❌ | ✅ |

### Key features
- **Crash protection.** Packets are checked before they reach the engine. An error that would normally shut the whole server down instead kicks the player and briefly blocks their IP.
- **Stable plugins.** A plugin task that keeps throwing errors gets disabled instead of shutting the server down.
- **Less console spam.** Repeated world errors are logged only once.
- **Configuration** in `atom.yml`, managed with the `/atom` command.

### Installation
1. Download `Atom-MP.phar` from [Releases](https://github.com/S2YM00N/Atom-MP/releases/latest).
2. Use the same [PHP binary](https://github.com/axolotl-pm/PHP-Binaries/releases) as for Axolotl-PM and start the server with `start.sh` or `start.cmd`.
3. New versions are downloaded automatically and applied on the next restart (the `auto-updater` section in `pocketmine.yml`).

---

<p align="center">
	Atom-MP: <b>Leaventi</b> & <b>LionSquad</b> · Based on <a href="https://github.com/axolotl-pm/PocketMine-MP">Axolotl-PM</a> and <a href="https://github.com/pmmp/PocketMine-MP">PocketMine-MP</a> · <a href="LICENSE">LGPL-3.0</a>
</p>
