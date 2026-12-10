# Autoupdater

## 🇵🇱 Polski

Serwer przy starcie i potem co `check-interval` minut sprawdza najnowszy release na GitHubie. Gdy jest nowsza wersja:
1. wypisuje informację w konsoli,
2. pobiera nowy `Atom-MP.phar` (gdy `auto-install: true`),
3. sprawdza sumę SHA-256, poprawność pliku i jego wersję,
4. podmienia plik serwera. **Nowa wersja działa po restarcie.**
5. przy każdym starcie serwera uzupełnia `atom.yml` i `atom-config.yml` o brakujące opcje z domyślnymi wartościami, więc po wgraniu nowej wersji nie trzeba konfigurować pluginu od nowa. Twoje ustawienia i komentarze zostają, a poprzedni plik jest zapisany jako `atom.yml.bak` / `atom-config.yml.bak`.

Wersje mają postać **Atom v1.0.0**, **v1.0.1**, **v1.0.2**… Każdy nowy release podbija ostatnią cyfrę, a po v1.0.9 przychodzi v1.1.0. Aktualną wersję pokazuje `/version` oraz baner w konsoli.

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
3. checks the SHA-256 checksum, that the file is valid and its version,
4. replaces the server file. **The new version is applied after a restart.**
5. on every server start it fills `atom.yml` and `atom-config.yml` with any missing options at their default values, so after installing a new version you don't have to configure the plugin from scratch. Your settings and comments stay, and the previous file is saved as `atom.yml.bak` / `atom-config.yml.bak`.

Versions look like **Atom v1.0.0**, **v1.0.1**, **v1.0.2**… Each new release bumps the last number, and v1.0.9 is followed by v1.1.0. The current version is shown by `/version` and the console banner.

It only works when the server runs from a `.phar` file and can write to it.

Set `auto-install: false` to get notifications only, or `enabled: false` to turn checking off completely.
