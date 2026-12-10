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

**🇵🇱** Sekcja `antibot` to kilka warstw sprawdzanych przy każdym logowaniu:
- **Limity IP:** maksymalnie `max-per-ip` jednoczesnych połączeń z jednego IP i `ip-rate` połączeń w `ip-window` sekund (po przekroczeniu — blokada IP na `block-seconds`).
- **Limit podsieci:** `subnet-limit` nowych połączeń z jednej podsieci /24 w oknie `ip-window` (atak z wielu IP z jednej sieci).
- **Wykrywanie fali:** gdy nowych (niezweryfikowanych) połączeń na sekundę jest więcej niż `attack-threshold` albo w 10 s więcej niż `attack-threshold-10s`, włącza się tryb ochrony na `attack-duration` sekund.
- **Analiza nicków** (`names`): za dużo cyfr (`max-digits`), podkreśleń (`max-underscores`), powtórzeń znaku (`max-repeated`), wzorce (`patterns`), słowa z czarnej listy (`blacklist`) i seryjne podobne nicki (`similar`, np. Bot12/Bot47/Bot99 — same w sobie włączają tryb ochrony).
- **ID urządzenia** (`device-check`): to samo urządzenie z różnymi nickami.
- **Wynik ryzyka:** sygnały sumują się; połączenie jest odrzucane przy wyniku `kick-score` i co najmniej dwóch sygnałach (mniej fałszywych trafień).

W trybie ochrony niezweryfikowane IP musi połączyć się ponownie po `reconnect-check.min-seconds`–`max-seconds` (boty prawie nigdy nie wracają), a gracze, którzy już grali, wchodzą bez przeszkód (`attack-allow-verified`). IP staje się zweryfikowane po `verify-after` sekundach gry. Gdy atak zostanie wykryty, boty, które weszły w ciągu ostatnich `recent-seconds` sekund, są wyrzucane (`kick-recent-on-attack`).

**🇬🇧** The `antibot` section is several layers checked on every login:
- **IP limits:** at most `max-per-ip` simultaneous connections per IP and `ip-rate` connections within `ip-window` seconds (exceeding it blocks the IP for `block-seconds`).
- **Subnet limit:** `subnet-limit` new connections from one /24 subnet within `ip-window` (an attack from many IPs in one network).
- **Wave detection:** when new (unverified) connections per second exceed `attack-threshold`, or exceed `attack-threshold-10s` over 10 s, protection mode turns on for `attack-duration` seconds.
- **Nickname analysis** (`names`): too many digits (`max-digits`), underscores (`max-underscores`), repeated characters (`max-repeated`), patterns (`patterns`), blacklisted words (`blacklist`) and serial lookalike names (`similar`, e.g. Bot12/Bot47/Bot99 — these alone turn on protection mode).
- **Device ID** (`device-check`): the same device used with different nicknames.
- **Risk score:** signals add up; a connection is rejected at `kick-score` with at least two signals (fewer false positives).

In protection mode an unverified IP must reconnect after `reconnect-check.min-seconds`–`max-seconds` (bots almost never come back), while players who have already played get in untouched (`attack-allow-verified`). An IP becomes verified after `verify-after` seconds of play. When an attack is detected, bots that joined within the last `recent-seconds` seconds are kicked (`kick-recent-on-attack`).

## VPN / kraje / countries

**🇵🇱** Sekcja `vpn-blacklist` (domyślnie wyłączona): wpuszcza tylko graczy z `allowed-countries` i blokuje proxy/hosting (`block-proxy`). Korzysta z ip-api.com; z kluczem `api-key` używa wersji pro. Wyjątki: `bypass-players`.

**🇬🇧** The `vpn-blacklist` section (off by default): lets in only players from `allowed-countries` and blocks proxies/hosting (`block-proxy`). Uses ip-api.com; with an `api-key` it uses the pro version. Exceptions: `bypass-players`.

## Query / lista serwerów / server lists

**🇵🇱** Sekcja `query-spoof` (domyślnie wyłączona) podmienia informacje, które serwer wysyła w odpowiedzi na zapytanie query (listy serwerów, strony statusu): własna `server-name`, `software`, `version`, `map`, `game-type`, ukrycie listy pluginów (`hide-plugins`) i nicków (`hide-players`), doliczenie graczy (`extra-players`) i własny limit miejsc (`max-players`). Puste pole = prawdziwa wartość.

**🇬🇧** The `query-spoof` section (off by default) replaces the info the server sends in a query response (server lists, status sites): a custom `server-name`, `software`, `version`, `map`, `game-type`, hiding the plugin list (`hide-plugins`) and nicknames (`hide-players`), adding players (`extra-players`) and a custom slot count (`max-players`). An empty field = the real value.
