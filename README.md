# HealthBundle

Health checks for Symfony apps that run in containers:

- `/health` asks the database, Redis and whatever else your app can't do without. It answers 200 or 503.
- Messenger workers touch a heartbeat file, so a worker that hangs is noticed too.

## Installation

```bash
composer require stijnhau/health-bundle
```

```yaml
# config/packages/stijnhau_health.yaml
stijnhau_health:
    redis: '%env(REDIS_URL)%'
```

```yaml
# config/routes/stijnhau_health.yaml
stijnhau_health:
    resource: '@StijnhauHealthBundle/config/routes.php'
```

`/health` must be reachable without being signed in. If your `access_control` closes the whole site, open it first:

```yaml
- { path: ^/health$, roles: PUBLIC_ACCESS }
```

## Configuration

```yaml
stijnhau_health:
    database: true                                    # ask Doctrine's default connection
    redis: ~                                          # DSN of one Redis or Valkey server
    heartbeat_file: /tmp/messenger-worker-heartbeat   # null: none
```

## The page

```json
{"status": "unhealthy", "checks": {"database": true, "redis": false}}
```

Everybody can read it, so it only says what failed. The reason is in the log.

In Docker Compose:

```yaml
healthcheck:
    test: ["CMD", "curl", "-f", "http://localhost/health"]
    interval: 10s
    timeout: 5s
```

`curl -f` also accepts a redirect. If your web server sends HTTP to HTTPS, ask the HTTPS address.

## Workers

```yaml
healthcheck:
    test: ["CMD-SHELL", "find /tmp/messenger-worker-heartbeat -mmin -1 | grep -q ."]
    interval: 10s
    timeout: 5s
    retries: 6
    start_period: 15s
```

The file isn't touched while a message is being handled. If yours can take longer than this allows (two minutes here),
raise `-mmin`.

## Your own checks

```php
use Stijnhau\HealthBundle\Check\HealthCheck;

final readonly class SearchCheck implements HealthCheck
{
    public function __construct(private SearchClient $search)
    {
    }

    public function name(): string
    {
        return 'search';
    }

    public function check(): void
    {
        $this->search->ping(); // throws when it is down
    }
}
```

## License

MIT
