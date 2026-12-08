# Instalacja / Installation

## 🇵🇱 Polski

1. Pobierz `Atom-MP.phar` z [Releases](https://github.com/S2YM00N/Atom-MP/releases/latest).
2. Pobierz [binarkę PHP](https://github.com/axolotl-pm/PHP-Binaries/releases) dla swojego systemu (ta sama co dla Axolotl-PM) i rozpakuj ją obok pliku `.phar` (powstanie folder `bin`).
3. Skopiuj `start.sh` (Linux/macOS) lub `start.cmd` (Windows) z repozytorium do tego samego folderu.
4. Uruchom serwer. Przy pierwszym starcie wpisz w konsoli `PL` lub `ENG`, żeby wybrać język.

Po pierwszym starcie powstaną pliki:
- `atom-config.yml`: ustawienia silnika (odpowiednik `pocketmine.yml`), w tym [wydajność](Wydajnosc-Performance) i [autoupdater](Autoupdater),
- `atom.yml`: ustawienia [anti-crasha](Anti-crash-AtomGuard),
- `server.properties`: port, liczba graczy, zasięg widzenia itd.

**Przejście z PocketMine-MP / Axolotl-PM:** podmień plik `.phar` na `Atom-MP.phar`. Światy, dane graczy i pluginy zostają bez zmian.

## 🇬🇧 English

1. Download `Atom-MP.phar` from [Releases](https://github.com/S2YM00N/Atom-MP/releases/latest).
2. Download the [PHP binary](https://github.com/axolotl-pm/PHP-Binaries/releases) for your system (the same as for Axolotl-PM) and extract it next to the `.phar` (it creates a `bin` folder).
3. Copy `start.sh` (Linux/macOS) or `start.cmd` (Windows) from the repository into the same folder.
4. Start the server. On the first start type `PL` or `ENG` in the console to choose the language.

After the first start you will have:
- `atom-config.yml`: engine settings (the equivalent of `pocketmine.yml`), including [performance](Wydajnosc-Performance) and the [auto-updater](Autoupdater),
- `atom.yml`: [anti-crash](Anti-crash-AtomGuard) settings,
- `server.properties`: port, max players, view distance etc.

**Switching from PocketMine-MP / Axolotl-PM:** replace the `.phar` with `Atom-MP.phar`. Worlds, player data and plugins stay as they are.
