# Autoupdater

## 🇵🇱 Polski

Serwer przy starcie i potem co `check-interval` minut sprawdza najnowszy release na GitHubie. Gdy jest nowsza wersja:
1. wypisuje informację w konsoli,
2. pobiera nowy `Atom-MP.phar` (gdy `auto-install: true`),
3. sprawdza sumę SHA-256, poprawność pliku i numer buildu,
4. podmienia plik serwera. **Nowa wersja działa po restarcie.**

Działa tylko, gdy serwer jest uruchomiony z pliku `.phar` i ma prawo zapisu do niego.

```yaml
auto-updater:
  enabled: true
  repository: S2YM00N/Atom-MP
  check-interval: 60
  auto-install: true
  on-update:
    warn-console: true
```

Ustaw `auto-install: false`, jeśli chcesz tylko powiadomienia, albo `enabled: false`, żeby całkiem wyłączyć sprawdzanie.

## 🇬🇧 English

On startup and then every `check-interval` minutes the server checks the latest release on GitHub. When there is a newer version it:
1. prints a message in the console,
2. downloads the new `Atom-MP.phar` (when `auto-install: true`),
3. checks the SHA-256 checksum, that the file is valid and the build number,
4. replaces the server file. **The new version is applied after a restart.**

It only works when the server runs from a `.phar` file and can write to it.

Set `auto-install: false` to get notifications only, or `enabled: false` to turn checking off completely.
