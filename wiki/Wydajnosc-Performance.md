# Wydajność / Performance

## 🇵🇱 Polski

Atom-MP pilnuje TPS i sam zmniejsza obciążenie, gdy serwer nie wyrabia, a potem przywraca ustawienia. Gracze dalej grają, tylko widzą trochę mniej chunków, zamiast cały serwer lagował.

Co 5 sekund serwer sprawdza średni TPS:
- **TPS poniżej `tps-low`** (domyślnie 18): poziom obciążenia rośnie o 1 (maksymalnie 5),
- **TPS powyżej `tps-high`** (domyślnie 19.5) przez 15 sekund: poziom spada o 1.

Na każdym poziomie:
- **dynamiczny zasięg widzenia:** maksymalny zasięg spada o 2 chunki na poziom, ale nie poniżej `min-distance`. Każdy gracz dostaje i trzyma w pamięci mniej chunków, więc spada zużycie CPU, RAM i łącza,
- **dynamiczny tick chunków:** promień, w którym rosną uprawy, rozprzestrzenia się ogień, opadają liście itd., spada o 1 na poziom, ale nie poniżej `min-radius`.

Dodatkowo **rozłożony autozapis**: przy autozapisie dane graczy są zapisywane stopniowo przez 5 sekund, a nie wszystkie w jednym ticku. Przy dużej liczbie graczy usuwa to skok lagu co kilka minut.

Zmiany poziomu widać w konsoli jako `[Atom Performance]`.

Ustawienia w `atom-config.yml`:

```yaml
performance:
  enabled: true
  tps-low: 18.0
  tps-high: 19.5
  dynamic-view-distance:
    enabled: true
    min-distance: 6
  dynamic-tick-radius:
    enabled: true
    min-radius: 1
  spread-autosave: true
```

**Wskazówki dla dużych serwerów:**
- `view-distance` w `server.properties`: 8–10 zwykle wystarcza; to największy pojedynczy koszt na gracza,
- `chunk-ticking.tick-radius` w `atom-config.yml`: 2–3,
- `settings.async-workers`: liczba rdzeni procesora,
- trzymaj `memory.main-hard-limit` powyżej realnego zużycia RAM.

## 🇬🇧 English

Atom-MP watches TPS and lowers the load by itself when the server can't keep up, then restores the settings. Players keep playing and just see a few fewer chunks, instead of the whole server lagging.

Every 5 seconds the server checks the average TPS:
- **TPS below `tps-low`** (default 18): the load level goes up by 1 (up to 5),
- **TPS above `tps-high`** (default 19.5) for 15 seconds: the level goes down by 1.

At each level:
- **dynamic view distance:** the maximum view distance drops by 2 chunks per level, but never below `min-distance`. Each player is sent and keeps fewer chunks, so CPU, RAM and bandwidth use go down,
- **dynamic chunk ticking:** the radius in which crops grow, fire spreads, leaves decay etc. drops by 1 per level, but never below `min-radius`.

Also **spread autosave**: during autosave, player data is saved gradually over 5 seconds instead of all in one tick. With many players this removes a lag spike every few minutes.

Level changes show in the console as `[Atom Performance]`.

**Tips for big servers:**
- `view-distance` in `server.properties`: 8–10 is usually enough; it is the biggest single per-player cost,
- `chunk-ticking.tick-radius` in `atom-config.yml`: 2–3,
- `settings.async-workers`: the number of CPU cores,
- keep `memory.main-hard-limit` above your real RAM usage.
