# Short, supervised demonstration on the existing server

Run locally by default. The optional container is a standalone FrankenPHP classic-mode server with one PHP thread, its own SQLite ledger and sessions, no Octane, database server, Redis or queue worker. The container binds only to host loopback port 8082; Atlas uses 8081. It has a 128 MiB memory limit, a matching no-swap limit, 0.10 CPU, no automatic restart and bounded logs. Combined with Atlas's 96 MiB cap, the provisional RAM allocation is 224 MiB. These are ceilings, not a guarantee of adequate memory for PHP and Caddy.

## Acceptance before shared hosting

1. Build both ARM64 images on a workstation or other approved existing environment, never simultaneously on the production host. Test the exact MarketDesk image at its 128 MiB cap with the running Atlas image. Repeated checkout, verification, retry and refund must succeed, with no OOM, unhealthy service, or excessive latency. If it does not fit, run locally. Do not increase limits on the shared server without checking new headroom.
2. Check TruApi's health, queue latency, CPU and available memory, free Docker storage and swap activity. As in the Atlas hosting guide, require at least 768 MiB available memory and 5 GiB free Docker storage before starting, with no active swap-out and no service using port 8082. Do not treat swap as extra operational RAM.
3. Create and review the temporary Cloudflare routes for `atlas.truapi.dev` and `marketdesk.truapi.dev` only when approved. Use HTTPS, disable caching of dynamic responses and restrict storefront and operator access to the demonstration audience. Keep the Atlas OpenAPI document available to TruApi's monitoring system as appropriate. Authenticated Atlas merchant API requests must reach the provider from MarketDesk without requiring interactive login.
4. Set distinct host-specific app and merchant tokens using `php scripts/setup.php` on a suitable PHP workstation or generate them in the approved secret store. Set `APP_URL=https://marketdesk.truapi.dev`, `SESSION_SECURE_COOKIE=true`, and populate `ATLAS_API_KEY` with the matching Atlas sandbox merchant key. Compose forces the canonical HTTPS Atlas origin. Never put credentials inside the container image. Never transfer the local demo ledger to AWS.

Example for the workstation (requires Docker with ARM64 build support):

```sh
docker buildx build --platform linux/arm64 --load -t marketdesk:1.0.0 .
docker image save --output marketdesk-arm64.tar marketdesk:1.0.0
```

After image transfer, reviewed configuration and local resource checks, on the host:

```sh
docker load -i marketdesk-arm64.tar
docker compose up -d --no-build --pull never marketdesk
docker compose ps
docker stats --no-stream
```

Confirm the container starts with a healthy status. Measure memory and latency throughout the session; if the process cannot function at its strict cap, stop it. Keep the Atlas session guard running, monitor available memory independently and stop **both** applications if host memory falls below 384 MiB, Docker storage drops below 5 GiB, swap-out activity resumes, either demo becomes unhealthy, or TruApi degrades. End the attended session after at most 30 minutes. Do not configure an unattended restart policy.

```sh
docker compose --project-name marketdesk stop marketdesk
docker compose --project-name marketdesk ps
```

Stop Atlas separately from its project directory. Keep separate volumes and networks. Do not run global pruning or remove another application's resources. A normal stop preserves the demo ledger. Remove the temporary public routes and revoke temporary access after recording. Verify TruApi's health again.

The container recipe uses the documented FrankenPHP Debian image and classic PHP thread limit. The local PHP and actual HTTP integration were exercised; the ARM64 container itself requires a separate build and runtime acceptance check. No cloud instance, credit or paid service is provisioned by the source archive.
