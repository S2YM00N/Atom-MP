# WaterdogPE / Proxy

## 🇵🇱 Polski

Gdy gracze wchodzą przez **WaterdogPE**, serwer widzi wszystkie połączenia z jednego adresu: adresu proxy. Bez dopasowania anty-bot, limit połączeń na IP i blokady IP wyrzucałyby wszystkich naraz. Tryb proxy to naprawia.

**Konfiguracja (`atom.yml`):**

```yaml
proxy:
  enabled: true
  trusted-ips:
    - 127.0.0.1
  only-proxy: true
  login-extras: true
```

- `enabled`: włącza tryb proxy.
- `trusted-ips`: adresy IP proxy. Pusta lista = każde połączenie jest traktowane jak proxy, wtedy zamknij port serwera firewallem.
- `only-proxy`: odrzuca graczy, którzy łączą się bezpośrednio, z pominięciem proxy.
- `login-extras`: bierze prawdziwe IP i XUID gracza wysyłane przez WaterdogPE. W configu WaterdogPE ustaw `use_login_extras: true`.

W `server.properties` serwera za proxy ustaw `xbox-auth=off`, bo logowanie Xbox robi WaterdogPE.

**Co Atom zmienia w trybie proxy:**
- Prawdziwe IP gracza zastępuje adres proxy, więc działają bany IP, anty-bot, limit połączeń z jednego IP (`checks.login.c`) i blokada VPN / krajów.
- XUID gracza z proxy jest zachowany, więc działają pluginy, które go używają.
- Adres proxy nigdy nie jest blokowany: ani przez anty-bot, ani po złym pakiecie, ani po zablokowanym crashu.
- Limit pakietów RakNet na jeden adres IP jest zdjęty, bo cały ruch idzie z proxy.
- Hitreg dolicza pełną kompensację pingu, bo serwer widzi tylko ping do proxy, a nie do gracza.
- Gdy `login-extras` jest wyłączone, checki oparte na IP są pomijane, żeby nie wyrzucać graczy za proxy.

## 🇬🇧 English

When players join through **WaterdogPE**, the server sees every connection from one address: the proxy's. Without adjustments the anti-bot, the per-IP connection limit and IP blocks would kick everyone at once. Proxy mode fixes that.

**Configuration (`atom.yml`):** the same `proxy` section as above.

- `enabled`: turns proxy mode on.
- `trusted-ips`: the proxy IP addresses. An empty list = every connection is treated as the proxy, so close the server port with a firewall.
- `only-proxy`: rejects players who connect directly, bypassing the proxy.
- `login-extras`: uses the real player IP and XUID sent by WaterdogPE. Set `use_login_extras: true` in the WaterdogPE config.

Set `xbox-auth=off` in `server.properties` on servers behind the proxy, because WaterdogPE handles Xbox login.

**What Atom changes in proxy mode:**
- The player's real IP replaces the proxy address, so IP bans, the anti-bot, the per-IP connection limit (`checks.login.c`) and VPN / country blocking work.
- The player's XUID from the proxy is kept, so plugins that use it keep working.
- The proxy address is never blocked: not by the anti-bot, not after a bad packet, not after a blocked crash.
- The RakNet per-IP packet limit is lifted, because all traffic comes from the proxy.
- Hitreg adds the full ping compensation, because the server only sees the ping to the proxy, not to the player.
- When `login-extras` is off, IP-based checks are skipped so players behind the proxy aren't kicked.
