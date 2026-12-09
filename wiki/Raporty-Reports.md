# Błędy pluginów i raporty / Plugin errors and reports

## 🇵🇱 Polski

### Błędy pluginów
Gdy plugin rzuci błąd w evencie, komendzie, zadaniu lub przy obsłudze pakietu, serwer się nie wyłącza. Konsola i gracze z `atom.command` dostają jedną czytelną linię:

```
Plugin MojPlugin wyrzuca blad: DivisionByZeroError: Division by zero spowodowany event PlayerJoinEvent (src/Moj/Listener.php:42) [raport #12]
```

- **plugin**: wykrywany po pliku, w którym powstał błąd, więc działa też, gdy plugin wywoła inny plugin.
- **przyczyna**: event, komenda, zadanie albo pakiet oraz plik i linia w pluginie.
- Ten sam błąd jest pokazywany raz na `cooldown` sekund, potem z liczbą powtórzeń.
- Pełny stack trace jest w raporcie, więc nie trzeba przekopywać logów.

Gracz, którego komenda się wysypała, widzi „Wystąpił błąd podczas wykonywania tej komendy”.

```yaml
plugin-errors:
  enabled: true
  catch: true
  notify-console: true
  notify-players: true
  cooldown: 60
```

`catch: false` przywraca zachowanie PocketMine-MP (błąd pluginu wyłącza serwer).

### Raporty
- **`/bugreport <opis>`** (`/bug`): gracz zgłasza błąd. Zapisuje się jego pozycja, świat, ping, TPS i lista pluginów. Administracja z `atom.command` dostaje powiadomienie.
- **Automatyczne raporty**: każdy błąd pluginu, zablokowany crash i błąd zadania zapisuje raport z pełnym stack trace.
- Raporty leżą w `atom/reports/` (`12-bug.txt`, `13-plugin-error.txt`…), lista: `/atom reports`.
- Z `discord.enabled: true` raporty trafiają też na webhook Discorda.

```yaml
reports:
  enabled: true
  auto: true
  auto-cooldown: 300
  cooldown: 60
  max-files: 200
  discord: true
```

## 🇬🇧 English

### Plugin errors
When a plugin throws an error in an event, a command, a task or while handling a packet, the server doesn't go down. The console and players with `atom.command` get one readable line:

```
Plugin MyPlugin threw an error: DivisionByZeroError: Division by zero caused by event PlayerJoinEvent (src/My/Listener.php:42) [report #12]
```

- **plugin**: detected from the file where the error happened, so it also works when one plugin calls another.
- **cause**: the event, command, task or packet, plus the file and line in the plugin.
- The same error is shown once per `cooldown` seconds, then with a repeat count.
- The full stack trace is in the report, so there's no need to dig through logs.

A player whose command failed sees "An error occurred while running this command".

`catch: false` restores the PocketMine-MP behavior (a plugin error shuts the server down).

### Reports
- **`/bugreport <description>`** (`/bug`): a player reports a bug. Their position, world, ping, TPS and the plugin list are saved. Staff with `atom.command` get a notification.
- **Automatic reports**: every plugin error, blocked crash and task error saves a report with the full stack trace.
- Reports are stored in `atom/reports/` (`12-bug.txt`, `13-plugin-error.txt`…), list them with `/atom reports`.
- With `discord.enabled: true` reports are also sent to the Discord webhook.
