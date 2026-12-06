# Ethiopia statutory-source monitoring operations

## Purpose and safety boundary

The scheduled monitor polls only source URLs explicitly stored on tenant-owned regulatory instrument versions. Before any request it requires HTTPS and a hostname matching the issuing tenant authority's registered official-domain allowlist. It refuses redirects, IP-literal hosts, embedded URL credentials and non-default ports. It resolves the allowlisted hostname to public IPv4 addresses only, rejects the hostname if any A record is private, reserved, shared, link-local, loopback, documentation, multicast or otherwise non-public, and pins one deterministic public address into the cURL connection with `CURLOPT_RESOLVE` and IPv4-only resolution. TLS certificate and hostname verification remain enabled. This prevents a second DNS lookup from rebinding the connection to a private/internal address. An unsafe or unavailable DNS result produces an immutable `UNSAFE_DESTINATION` error observation and no HTTP request is sent. Responses are streamed and capped at 10 MiB.

The monitor stores immutable observation metadata and a SHA-256 fingerprint. It does not retain a second copy of the response body, replace the private statutory source document, rewrite the instrument version, change source verification, update a rule payload, or activate/suspend a statutory rule.

A changed fingerprint places that monitor in \`REVIEW_REQUIRED\` and stops further polling for that version. A qualified operator must inspect the official publication, capture a new immutable source version, verify its source bytes and metadata, assess applicability and follow the existing independent proposal/review/approval/activation workflow. A monitor alert is not a legal amendment determination.

## Operator workflow

1. Open the tenant's Regulatory Source Governance workbench and select the instrument and exact immutable version.
2. Confirm the stored official-source URL and registered issuing-authority domain. Enable monitoring only for that version and choose an interval from 1 to 720 hours.
3. Review the observation history. \`BASELINED\` establishes the first response fingerprint; \`UNCHANGED\` means the response bytes match the prior monitor observation; \`NOT_MODIFIED\` is the authority server's conditional HTTP response; \`UNAVAILABLE\` and \`ERROR\` are transport/HTTP or safety outcomes; \`CHANGED\` means response bytes differ from the previous fingerprint.
4. For \`CHANGED\`, capture the new publication as a separate statutory-source document and instrument version. Do not update the existing version or treat the monitor's response hash as official-source verification.
5. Pause monitoring when the source is retired or the tenant no longer relies on it. A \`REVIEW_REQUIRED\` watch cannot be re-enabled; create and monitor a new immutable source version instead.

## Runtime execution

Laravel Scheduler runs \`regulatory:monitor-official-sources\` every 15 minutes. The command processes at most 100 due watches per tenant per pass and takes a PostgreSQL advisory lock to prevent overlapping runs. The application deployment must invoke Laravel Scheduler every minute with the standard \`php artisan schedule:run\` process. Operators may run one tenant explicitly for diagnostics:

\`\`\`sh
php artisan regulatory:monitor-official-sources --tenant=<tenant-uuid>
\`\`\`

The worker runs ordinary reads/writes through the runtime \`pgsql\` connection with transaction-local \`app.current_tenant_id\`. The migration connection is used only to discover the distinct tenant IDs requiring a polling pass. Observation rows are protected by forced RLS and an immutable database trigger.

## Durable event records

Each accepted observation and its monitor-state change commit in one tenant-scoped PostgreSQL transaction. When an observation starts a failure sequence, detects changed bytes or records recovery, the same transaction also writes an internal record to the existing `integration_outbox_events` table:

- A changed response emits `RegulatorySourceMonitorChangeDetected.v1` with the prior and observed SHA-256 values, source-version ID, response metadata and immutable observation ID.
- The first failure in a consecutive failure sequence emits `RegulatorySourceMonitorFailureStarted.v1`. Further failures do not generate repeated start events.
- The first successful observation after one or more failures emits `RegulatorySourceMonitorRecovered.v1` and records how many consecutive failures were recovered.

Event keys are deterministic for the monitor, observation sequence and event type. Events use the internal `REGULATORY_SOURCE_MONITOR` aggregate with no external endpoint attached. They remain durable outbox work until the WP-15 integration dispatcher routes eligible events; this is not represented as email, SMS or external alert delivery. The Angular workbench continues to show the live monitor state and immutable observation history.

A concurrent poll must re-check the due time under the monitor row lock before it appends an observation, preventing a stale result from being recorded after another worker has already rescheduled or held that watch. These events are operational evidence only: they cannot create legal instruments, replace captured source bytes, determine applicability, change rule payloads or activate statutory rules.

## Recovery

- A request failure is recorded as an immutable \`ERROR\` or \`UNAVAILABLE\` observation and retried after the configured interval. No source state is replaced.
- A changed response is held for review. Pause the watch if the source is retired; otherwise create a new instrument version from newly stored bytes and follow the standard source verification workflow.
- If network policy, DNS, certificate, allowlist or source URL configuration changes, correct the issuing authority record through its existing governed workflow, then configure a new eligible source version. Do not bypass the allowlist or follow a redirect to an unregistered domain.
- Observation history is append-only and carries a monotonically increasing per-monitor sequence number, so chronology remains deterministic even when multiple polls share the same timestamp precision. Recovery is by new source version and new decisions, not by deleting or editing historical observations.

## Release verification

Verify the migration against PostgreSQL 18, forced RLS as \`app_runtime\`, HTTP fake tests for baseline/change/redirect handling, API capability checks, Angular service/workbench tests, \`php artisan schedule:list\`, and the exact-SHA ERP CI, migration-static and combined WP-00–WP-16 release workflows.
