# Komendy i uprawnienia / Commands and permissions

| Komenda / Command | 🇵🇱 | 🇬🇧 |
|---|---|---|
| `/atom` | Panel anti-crasha | Anti-crash panel |
| `/atom alerts` | Włącz / wyłącz alerty | Toggle alerts |
| `/atom vl <gracz>` | Naruszenia gracza | Player's violations |
| `/atom reset <gracz>` | Reset VL gracza | Reset a player's VL |
| `/atom checks` | Lista aktywnych checków | List of active checks |
| `/atom stats` | Statystyki na żywo na actionbarze | Live stats on the action bar |
| `/atom reports` | Ostatnie raporty (zgłoszenia i automatyczne) | Recent reports (bug reports and automatic ones) |
| `/atom reload` | Przeładuj `atom.yml` | Reload `atom.yml` |
| `/atom load <plugin>` | Włącz wyłączony plugin albo wczytaj nowy `.phar` z folderu `plugins` | Enable a disabled plugin or load a new `.phar` from the `plugins` folder |
| `/atom unload <plugin>` | Wyłącz plugin (bez restartu serwera) | Disable a plugin (without restarting the server) |
| `/pl` (`/plugins`) | Lista pluginów w stylu Atom-MP: włączone na zielono, wyłączone na czerwono, z wersjami | Atom-MP styled plugin list: enabled in green, disabled in red, with versions |
| `/tps` (`/lag`) | TPS, lagi, online, chunki, światy | TPS, lag, online, chunks, worlds |
| `/bugreport <opis>` (`/bug`) | Zgłoszenie błędu do administracji | Report a bug to the staff |
| `/atomlang <pl\|eng>` | Zmiana języka | Change language |

| Uprawnienie / Permission | 🇵🇱 | 🇬🇧 |
|---|---|---|
| `atom.command` | `/atom` i `/atomlang` (domyślnie OP) | `/atom` and `/atomlang` (OP by default) |
| `atom.command.tps` | `/tps` (domyślnie OP) | `/tps` (OP by default) |
| `atom.alerts` | Otrzymywanie alertów (domyślnie OP) | Receiving alerts (OP by default) |
| `atom.commands` | Używanie wszystkich zablokowanych komend (domyślnie OP) | Using all blocked commands (OP by default) |
| `atom.commands.<komenda>` | Używanie jednej zablokowanej komendy | Using one blocked command |
| `atom.report` | `/bugreport` (domyślnie wszyscy) | `/bugreport` (everyone by default) |
| `atom.bypass` | Pomijanie checków (oprócz raw) | Bypassing checks (except raw) |

**🇵🇱** `unload` wyłącza plugin, ale PHP nie pozwala usunąć jego kodu z pamięci. Nowej wersji tego samego pluginu nie wczytasz bez restartu. Pluginy w folderach (DevTools) można wczytać tylko przy starcie. `unload` odmówi, jeśli inny włączony plugin wymaga tego pluginu.

**🇬🇧** `unload` disables the plugin, but PHP can't remove its code from memory. A new version of the same plugin can't be loaded without a restart. Folder plugins (DevTools) can only be loaded on startup. `unload` refuses if another enabled plugin depends on it.
