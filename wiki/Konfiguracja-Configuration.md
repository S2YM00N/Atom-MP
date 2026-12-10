# Konfiguracja / Configuration

## 🇵🇱 Polski

| Plik | Co zawiera |
|---|---|
| `atom-config.yml` | Ustawienia silnika: pamięć, sieć, chunki, sekcje `performance` i `auto-updater` |
| `atom.yml` | AtomGuard: checki, anty-bot, VPN, hitreg, alerty, Discord, MOTD, blokowanie komend |
| `server.properties` | Port, `max-players`, `view-distance`, `xbox-auth` itd. |

- `atom.yml` przeładujesz bez restartu komendą `/atom reload`.
- Zmiany w `atom-config.yml` działają po restarcie serwera.
- Język (PL/ENG) zmienisz komendą `/atomlang pl` lub `/atomlang eng`.

Najważniejsze sekcje `atom.yml`:

| Sekcja | Opis |
|---|---|
| `enabled` | Główny włącznik ochrony |
| `messages` | Wszystkie komunikaty (kody kolorów `§`) |
| `options` | Alerty po wejściu, kick przy wyjątku, reset VL, cooldown alertów |
| `network` | Łapanie crashy z pakietów i zadań pluginów, blokada IP po błędzie |
| `logging` | Zapisywanie alertów do plików i ile dni je trzymać |
| `discord` | Powiadomienia przez webhook |
| `raw` | Limity rozmiaru pakietów przed dekodowaniem |
| `checks` | Ustawienia każdego checka (`enabled`, `punish`, `max-vl`, `punish-commands`, `options`) |
| `mechanics` | Minimalny odstęp między otwieraniem skrzyń |
| `hitreg` | Rejestracja uderzeń: zasięg, kompensacja pingu, cooldown ataku |
| `hide-ip` | Ukrywa adresy IP w logach i alertach |
| `commands` | Komunikat o nieznanej komendzie i lista zablokowanych komend |
| `vpn-blacklist` | Dozwolone kraje, blokada proxy/VPN, wyjątki dla graczy |
| `motd` | Własne MOTD z `{online}` i `{max}` |
| `world-errors-once` | Powtarzające się błędy świata logowane tylko raz |
| `antibot` | Anty-bot: limity IP/podsieć, analiza nicków, wykrywanie fali, tryb ochrony |
| `query-spoof` | Podmiana informacji o serwerze w query (nazwa, software, wersja, liczba graczy) |

## 🇬🇧 English

| File | Contents |
|---|---|
| `atom-config.yml` | Engine settings: memory, network, chunks, the `performance` and `auto-updater` sections |
| `atom.yml` | AtomGuard: checks, anti-bot, VPN, hitreg, alerts, Discord, MOTD, command blocking |
| `server.properties` | Port, `max-players`, `view-distance`, `xbox-auth` etc. |

- Reload `atom.yml` without a restart with `/atom reload`.
- Changes to `atom-config.yml` apply after a server restart.
- Change the language (PL/ENG) with `/atomlang pl` or `/atomlang eng`.

Main `atom.yml` sections:

| Section | Description |
|---|---|
| `enabled` | Master switch for the protection |
| `messages` | All messages (`§` color codes) |
| `options` | Alerts on join, kick on exception, VL reset, alert cooldown |
| `network` | Catching crashes from packets and plugin tasks, IP block after an error |
| `logging` | Storing alerts in files and for how many days |
| `discord` | Webhook notifications |
| `raw` | Packet size limits before decoding |
| `checks` | Per-check settings (`enabled`, `punish`, `max-vl`, `punish-commands`, `options`) |
| `mechanics` | Minimum delay between opening containers |
| `hitreg` | Hit registration: reach, ping compensation, attack cooldown |
| `hide-ip` | Hides IP addresses in logs and alerts |
| `commands` | Unknown command message and the list of blocked commands |
| `vpn-blacklist` | Allowed countries, proxy/VPN blocking, player exceptions |
| `motd` | Custom MOTD with `{online}` and `{max}` |
| `world-errors-once` | Repeated world errors are logged only once |
| `antibot` | Anti-bot: IP/subnet limits, nickname analysis, wave detection, protection mode |
| `query-spoof` | Query info spoofing (name, software, version, player count) |
