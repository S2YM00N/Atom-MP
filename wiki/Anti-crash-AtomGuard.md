# Anti-crash (AtomGuard)

## 🇵🇱 Polski

AtomGuard jest wbudowany w silnik i działa bez pluginów. Pakiet od gracza przechodzi przez:

1. **raw a**: limit rozmiaru pakietu, zanim serwer go zdekoduje (sekcja `raw` w `atom.yml`),
2. **checki** z poniższej tabeli,
3. **łapanie crashy**: jeśli obsługa pakietu (silnik albo plugin) rzuci błędem, gracz jest wyrzucany, a jego IP blokowane na `network.block-seconds` sekund. Serwer działa dalej.

Zadanie pluginu, które ciągle rzuca błędami, jest wyłączane po `network.max-task-failures` błędach, zamiast wyłączać serwer.

Każdy check ma VL (naruszenia). Po przekroczeniu `max-vl` gracz jest wyrzucany (gdy `punish: true`) i mogą zostać wykonane `punish-commands` (`%player%` = nick).

## 🇬🇧 English

AtomGuard is built into the engine and needs no plugins. A packet from a player goes through:

1. **raw a**: a packet size limit before the server decodes it (the `raw` section in `atom.yml`),
2. the **checks** in the table below,
3. **crash catching**: if handling the packet (engine or plugin) throws an error, the player is kicked and their IP is blocked for `network.block-seconds` seconds. The server keeps running.

A plugin task that keeps throwing errors is disabled after `network.max-task-failures` failures instead of shutting the server down.

Each check has a VL (violation level). Above `max-vl` the player is kicked (when `punish: true`) and `punish-commands` can run (`%player%` = name).

## Checki / Checks

| Check | 🇵🇱 | 🇬🇧 |
|---|---|---|
| raw a | Rozmiar pakietu przed dekodowaniem | Packet size before decoding |
| flood a | Za dużo pakietów na sekundę | Too many packets per second |
| flood b | Za dużo pakietów danego typu na sekundę | Too many packets of one type per second |
| invalid a | Niepoprawna pozycja / rotacja | Invalid position / rotation |
| invalid b | Za dużo akcji na blokach | Too many block actions |
| item a | Niebezpieczne NBT itemu | Dangerous item NBT |
| item b | Za dużo CanPlaceOn / CanDestroy | Too many CanPlaceOn / CanDestroy |
| item c | Niepoprawna ilość itemu | Invalid item count |
| window a | Za dużo akcji w transakcji | Too many actions in a transaction |
| window b | Niepoprawny ItemStackRequest | Invalid ItemStackRequest |
| book a | Exploit książki | Book exploit |
| text a | Niepoprawna wiadomość | Invalid chat message |
| text b | Niepoprawna komenda | Invalid command |
| text c | Niepoprawna odpowiedź formularza | Invalid form response |
| text d | Niebezpieczne NBT bloku | Dangerous block NBT |
| skin a | Niepoprawny skin / spam skinami | Invalid skin / skin spam |
| skin b | Niepoprawny pakiet logowania | Invalid login packet |
| login a | Exploit odpowiedzi resource packów | Resource pack response exploit |
| login b | Powtórzony pakiet logowania | Repeated login packet |
| login c | Za dużo połączeń z jednego IP | Too many connections from one IP |
| misc a | Niepoprawny chunk radius | Invalid chunk radius |
| misc b | Za dużo hashy blob cache | Too many blob cache hashes |
| misc c | Niepoprawna strona pulpitu (lectern) | Invalid lectern page |

## Anty-bot / Anti-bot

**🇵🇱** Sekcja `antibot`: maksymalnie `max-per-ip` połączeń naraz z jednego IP i `ip-rate` połączeń w `ip-window` sekund. Gdy połączeń na sekundę jest więcej niż `attack-threshold`, włącza się tryb ochrony na `attack-duration` sekund; wtedy wchodzą tylko gracze, którzy grali już na serwerze (`attack-allow-verified`).

**🇬🇧** The `antibot` section: at most `max-per-ip` simultaneous connections per IP and `ip-rate` connections within `ip-window` seconds. When connections per second exceed `attack-threshold`, protection mode turns on for `attack-duration` seconds; during it only players who have played before can join (`attack-allow-verified`).

## VPN / kraje / countries

**🇵🇱** Sekcja `vpn-blacklist` (domyślnie wyłączona): wpuszcza tylko graczy z `allowed-countries` i blokuje proxy/hosting (`block-proxy`). Korzysta z ip-api.com; z kluczem `api-key` używa wersji pro. Wyjątki: `bypass-players`.

**🇬🇧** The `vpn-blacklist` section (off by default): lets in only players from `allowed-countries` and blocks proxies/hosting (`block-proxy`). Uses ip-api.com; with an `api-key` it uses the pro version. Exceptions: `bypass-players`.
