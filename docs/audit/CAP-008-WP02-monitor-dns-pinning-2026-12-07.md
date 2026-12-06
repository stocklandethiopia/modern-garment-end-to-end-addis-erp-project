# CAP-008 — WP-02 official-source monitor DNS rebinding hardening

**Date:** 7 December 2026  
**Canonical base:** `21b357c16621472e37a0dca1d02a0af15c2a54bd`  
**Existing task linkage:** `PROD-WP02-008`, CAP-006/CAP-007, REG-001–REG-005.  
**Scope:** constrain the outbound network destination of the existing official-source monitor.

## Finding

The source monitor already enforced HTTPS, issuing-authority hostname allowlisting, no redirects, no IP-literal URLs, no embedded credentials, a default HTTPS port and a streamed 10 MiB response ceiling. However, the hostname was not resolved and pinned by the monitor. A tenant-controlled or compromised allowlisted DNS domain could therefore return a private/internal address or change its DNS answer between hostname validation and connection.

## Implementation

- Introduce `PublicOfficialSourceAddressResolver` with strict hostname validation, A-record resolution and public IPv4 address classification.
- Reject a DNS answer set if it is empty, invalid or contains any non-public address, including private, shared, loopback, link-local, documentation, benchmarking, multicast and reserved ranges.
- Select one deterministic public IPv4 address and pin it with cURL `CURLOPT_RESOLVE`; force IPv4 resolution so a later DNS lookup cannot select a different address.
- Keep the URL hostname unchanged and TLS verification enabled, preserving certificate/SNI hostname verification.
- Record an immutable `UNSAFE_DESTINATION` observation and issue no HTTP request if resolution fails the safety policy.
- Preserve existing monitor review holds, immutable observations, tenant isolation and the no-automatic-rule-update/no-automatic-activation invariant.

## Verification required on the final PR head

- Unit tests: public address accepted; each reserved/private class rejected; DNS result deterministic; mixed public/private A-record set rejected; empty DNS answer rejected.
- Feature test: unsafe DNS resolution is recorded and Laravel HTTP client sends no request.
- Existing baseline/change, failure/recovery, redirect, tenant-capability, forced-RLS and legal-rule non-activation tests remain green.
- Exact-SHA ERP CI, migration static integrity and combined WP-00–WP-16 verification all pass before merge.
