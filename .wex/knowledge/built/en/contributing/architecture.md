## Architecture

Under `Wexample\SymfonyMonitoring\` (PSR-4 on `src/`).

### Incidents

src/Entity/Incident.php is one row per fingerprint — src/Class/IncidentSource.php's hash of the source, the code and the discriminator —, unique in the table. Its src/Enum/IncidentStatus.php says whether it is active (open, acknowledged); its severity is symfony-check's `Severity`, not a scale of its own.

src/Service/IncidentService.php holds two kinds of writes. Reports — `raise()`, `recover()` — come from listeners and tasks, in the middle of someone else's unit of work: they go through the connection, as symfony-activity's `ActivityRecorder` does, so a report never flushes what its caller has pending. `raise()` reads the row's state, then inserts, counts a repeat, raises the severity, or reopens a resolved one; a unique violation — another process opening it meanwhile — turns into a repeat. `recover()` is a single update, cheap enough to follow every call that works. Decisions — acknowledge, resolve, ignore — come from a person and go through the entity. Each change is dispatched as src/Event/IncidentChangedEvent.php, the incident read back whole, with an src/Enum/IncidentChange.php.

### Listeners

- src/EventSubscriber/RemoteSignalSubscriber.php turns php-remote's `RemoteSignal` into reports: the signal is the event, so no remote knows of this bundle.
- src/EventSubscriber/IncidentAlertSubscriber.php sends `monitoring.incident` on an opening or a reopening at `min_severity` and above, to src/Service/IncidentRecipientService.php's recipients: the enabled users holding a role of `alerts.roles`, through symfony-user's reversed role hierarchy and `queryByRoles()`. The category is prepended to symfony-notification's configuration by the extension, its route set when symfony-monitoring-ds is registered.
- src/EventSubscriber/IncidentHistorySubscriber.php records each change with symfony-activity; the extension removes it when that bundle is not registered.

### Heartbeats

src/Entity/Heartbeat.php keeps the last success and failure of a key declared in the configuration (src/Class/HeartbeatDefinition.php). src/Service/HeartbeatService.php writes it through the connection, for the same reason as the reports. `getStates()` gives each declared heartbeat as it stands (src/Class/HeartbeatState.php: since when it is counted, whether it is late) — what the watch acts on and a screen shows; `watch()` is an `#[AsPeriodicTask('10 minutes')]`.

### Signals of another process

src/Entity/PendingSignal.php is a `RemoteSignal` as a row, the table a Python process writes in: this bundle declares it, the other process writes through the entity `wexample-remote-orm` generates from its export (assets/data/entity/pending_signal.json, `api:export:entities --with-orm`, checked against the mapping by `EntityExportTest`). src/Service/PendingSignalConsumer.php dispatches each as a `RemoteSignal`, so that src/EventSubscriber/RemoteSignalSubscriber.php handles it like any other — opening, reopening and alerting stay written once —, by when it happened, then deletes it; src/Command/MonitoringSignalsConsumeCommand.php runs it every minute. It does not log the signal again: the process that told it did.

### Retention

src/Service/IncidentPurgeService.php deletes the closed incidents older than `retention_days`, an active one never — 0 keeps them for good; src/Command/MonitoringPurgeCommand.php runs it, daily on the Scheduler.

src/Service/IncidentRetentionPolicy.php is the same purge as a policy of `symfony-retention` (`monitoring_incidents`), registered when the application has that bundle and removed by the extension otherwise, as the history subscriber is without `symfony-activity`: the incidents then expire in the one pass of every retention of the application, where it may also say how long they are kept.

### Tests

Integration tests on a fixture kernel (`tests/Fixtures/App/`): loader, translations, mail, notification and this bundle, a `Member` as the user, and `IncidentRecipientService` replaced by one giving every member, symfony-user's accounts not being there. They cover the opening and its repeats, the recovery and the reopening, severities and discriminators, decisions and ignored incidents, the remote signals, the heartbeats and the purge.
