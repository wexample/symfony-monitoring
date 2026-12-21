## Configuration

```yaml
wexample_symfony_monitoring:
  alerts:
    roles: [ROLE_ADMIN]        # who is told — through the role hierarchy; empty: nobody
    min_severity: warning      # info, warning, error
  heartbeats:
    app.import.senat:
      label: Sénat import
      every: '26 hours'        # how often it must succeed at least
      severity: error          # of the incident it opens when it does not
  retention_days: 180          # closed incidents deleted after; 0 keeps them
```

The alert is the notification category `monitoring.incident`, declared by the bundle: the recipients turn it off on their preferences page like any other; its link opens the incident when symfony-monitoring-ds is installed.

## Remotes

Nothing to do: every remote reporting through php-remote's `RemoteReporter` — the guard, the registry, the `symfony-remote-*` packages — is followed. A failure opens an `error`, an anomaly a `warning`, a recovery closes the incident of its code. The signal's fingerprint tells two anomalies of one code apart: two misdated reports, two incidents.

### Remotes of another process

A Python process reporting its remotes (`wexample-remote`) leaves its signals in `monitoring_pending_signal`, through `wexample-remote-orm`. Every minute on the Scheduler — or by hand, `bin/console monitoring:signals:consume` — they are handed to this application, the oldest first, as if they had been told here: the same incidents, the same alerts. Each is deleted once read; one that cannot be read is logged and deleted, so that it never holds the others back.

## Heartbeats

```php
public function __construct(private HeartbeatService $heartbeats) {}

$this->heartbeats->beat('app.import.senat');                              // it ran
$this->heartbeats->beat('app.import.senat', false, 'The source failed.'); // it ran and failed
```

A key not declared is refused. Every ten minutes, the watch opens `missed` for a heartbeat without a success for longer than its `every` — counted from when it was first watched for one never run —; a success closes `missed` and `failed`.

## Reporting from the application

```php
$this->incidents->raise(new IncidentSource('invoice', $invoice->getNumber()), 'unpaid_after_due', Severity::Warning, 'Unpaid ten days after its due date.');
$this->incidents->recover(new IncidentSource('invoice', $invoice->getNumber()), 'unpaid_after_due');
```

Both are cheap and safe from anywhere — a listener, a flush, a loop —: they write through the connection, never flushing what the caller has pending. Only an alert does, symfony-notification creating its notifications through the ORM.

## Decisions

```php
$this->incidents->acknowledge($incident, $user, 'Looking into it.');   // no alert while it lasts
$this->incidents->resolve($incident, $user);                          // opened again if it comes back
$this->incidents->ignore($incident, $user, 'Known, accepted.');        // repeats counted, nothing more
```

Each change dispatches `IncidentChangedEvent` — the incident, what changed, who decided —, which the alert and the history listen to. With symfony-activity, the application keeps them by enabling the `monitoring` category.

From the command line, with no one as author — the incidents of a heartbeat or a remote renamed or removed, which nothing will recover:

```bash
php bin/console monitoring:incident:resolve 01a21838-0462-77f4-97fd-93e2e56e1c5b
php bin/console monitoring:incident:resolve --source=app:import:portraits --source=app:import:an-debates --note="Heartbeats renamed."
```

`--source` takes every active incident of that source key, whatever its type.
