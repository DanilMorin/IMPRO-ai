<?php

namespace Alver\Impro\AiAssistant;

use InvalidArgumentException;
use PDO;
use PDOException;
use Redis;
use RedisException;
use Throwable;

require_once __DIR__ . '/Settings.php';

final class RequestQuota
{
    public const MAX_OUTPUT_TOKENS = Settings::MAX_OUTPUT_TOKENS;

    private ?PDO $db = null;
    private bool $shared = false;

    public function __construct(
        private readonly string $path = __DIR__ . '/../../../../bitrix/php_interface/impro-ai-quota.sqlite',
    ) {
    }

    /** Returns the number of seconds to retry, or zero when admitted. */
    public function admitPublicRequest(string $ip): int
    {
        $packedIp = inet_pton($ip);
        $visitor = 'public-ip:' . hash('sha256', $packedIp === false ? '' : $packedIp);
        $host = trim((string) getenv('IMPRO_AI_RATE_REDIS_HOST'));
        if ($host !== '') {
            return $this->admitWithRedis($host, $visitor);
        }

        $db = $this->database();
        $this->begin($db);
        try {
            $now = $this->shared ? (int) $db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn() : time();
            $minuteEnd = $now - $now % 60 + 60;
            $retryAfter = $this->consumeAttempts($db, $now, [
                [$visitor, $minuteEnd, Settings::PUBLIC_PER_IP],
                ['public-site', $minuteEnd, Settings::PUBLIC_PER_SITE],
            ]);
            $db->exec($retryAfter === 0 ? 'COMMIT' : 'ROLLBACK');
            return $retryAfter;
        } catch (Throwable $error) {
            $db->exec('ROLLBACK');
            throw $error;
        }
    }

    private function admitWithRedis(string $host, string $visitor): int
    {
        if (!class_exists(Redis::class)) {
            throw new PDOException('The Redis extension is required for public AI request limits.');
        }

        $redis = new Redis();
        $port = (int) (getenv('IMPRO_AI_RATE_REDIS_PORT') ?: 6379);
        $password = (string) getenv('IMPRO_AI_RATE_REDIS_PASSWORD');
        $username = (string) getenv('IMPRO_AI_RATE_REDIS_USER');
        $namespace = trim((string) getenv('IMPRO_AI_RATE_REDIS_PREFIX')) ?: 'impro-ai';
        try {
            if (!$redis->connect($host, $port, 1.0, null, 0, 1.0)
                || ($password !== '' && !$redis->auth($username === '' ? $password : [$username, $password]))) {
                throw new PDOException('Redis connection or authentication failed.');
            }

            // Read both counters before incrementing either. Redis supplies the shared clock.
            $retryAfter = $redis->eval(<<<'LUA'
local time = redis.call('TIME')
local ttl = 60 - tonumber(time[1]) % 60
for i, key in ipairs(KEYS) do
    if tonumber(redis.call('GET', key) or '0') >= tonumber(ARGV[i]) then
        return ttl
    end
end
for _, key in ipairs(KEYS) do
    if redis.call('INCR', key) == 1 then
        redis.call('EXPIRE', key, ttl)
    end
end
return 0
LUA, [
                $namespace . ':rate:' . $visitor,
                $namespace . ':rate:public-site',
                Settings::PUBLIC_PER_IP,
                Settings::PUBLIC_PER_SITE,
            ], 2);
            if (!is_int($retryAfter)) {
                throw new PDOException('Redis did not return an AI rate limit decision.');
            }
            return $retryAfter;
        } catch (RedisException $error) {
            throw new PDOException('Redis AI rate limits are unavailable.', 0, $error);
        }
    }

    /**
     * @param callable(int): array{input: int, output: int} $priorUsage
     * @return array{ticket: string, startedAt: int}|array{reason: string, retryAfter: int}
     */
    public function reserve(
        int|string $visitorId,
        string $ip,
        callable $priorUsage,
        int $requestBytes = Settings::MAX_MODEL_REQUEST_BYTES,
    ): array {
        if ($requestBytes < 1 || $requestBytes > Settings::MAX_MODEL_REQUEST_BYTES) {
            throw new InvalidArgumentException('Invalid model request size.');
        }
        // Budget one token per serialized byte and allow for provider message framing.
        $reserved = self::cost($requestBytes + Settings::MODEL_FRAMING_TOKENS, Settings::MAX_OUTPUT_TOKENS);
        $db = $this->database();
        $this->begin($db);
        try {
            $now = $this->shared ? (int) $db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn() : time();
            $minuteEnd = $now - $now % 60 + 60;
            $dayStart = $now - $now % 86400;
            $dayEnd = $dayStart + 86400;
            $monthStart = gmmktime(0, 0, 0, (int) gmdate('n', $now), 1, (int) gmdate('Y', $now));
            $monthEnd = gmmktime(0, 0, 0, (int) gmdate('n', $now) + 1, 1, (int) gmdate('Y', $now));
            $visitor = hash('sha256', (string) $visitorId);
            $limits = [
                ['visitor-minute:' . $visitor, $minuteEnd, Settings::MODEL_VISITOR_PER_MINUTE],
                ['visitor-day:' . $visitor, $dayEnd, Settings::MODEL_VISITOR_PER_DAY],
                ['ip:' . hash('sha256', $ip), $minuteEnd, Settings::MODEL_PER_IP_PER_MINUTE],
                ['site-minute', $minuteEnd, Settings::MODEL_SITE_PER_MINUTE],
                ['site-day', $dayEnd, Settings::MODEL_SITE_PER_DAY],
            ];

            $expireLeases = $db->prepare('DELETE FROM model_call_lease WHERE expires_at <= ?');
            $expireLeases->execute([$now]);
            $active = $db->query('SELECT COUNT(*) AS count, MIN(expires_at) AS next_expiry FROM model_call_lease')
                ->fetch(PDO::FETCH_ASSOC);
            if ((int) $active['count'] >= Settings::MAX_CONCURRENT) {
                $db->exec('ROLLBACK');
                return ['reason' => 'busy', 'retryAfter' => min(5, (int) $active['next_expiry'] - $now)];
            }

            $budgets = [
                ['model_monthly_budget', 'month_start', $monthStart, $monthEnd, Settings::MONTHLY_BUDGET, 'budget'],
                ['model_daily_budget', 'day_start', $dayStart, $dayEnd, Settings::DAILY_BUDGET, 'dailyBudget'],
            ];
            foreach ($budgets as [$table, $key, $start, $end, $cap, $reason]) {
                $budget = $db->prepare("SELECT charged FROM $table WHERE $key = ?");
                $budget->execute([$start]);
                $charged = $budget->fetchColumn();
                if ($charged === false) {
                    $usage = $priorUsage($start);
                    $charged = self::cost($usage['input'], $usage['output']);
                    if ($key === 'day_start') {
                        // Include still active reservations made just before the daily ledger was introduced.
                        $leases = $db->prepare('SELECT COALESCE(SUM(COALESCE(r.reserved_cost, ?)), 0)
                            FROM model_call_lease AS l LEFT JOIN model_call_reservation AS r ON r.ticket = l.ticket
                            WHERE l.expires_at >= ?');
                        $leases->execute([Settings::LEGACY_RESERVATION, $start + Settings::LEASE_SECONDS]);
                        $charged += (int) $leases->fetchColumn();
                    }
                    $initial = $db->prepare("INSERT INTO $table ($key, charged) VALUES (?, ?)");
                    $initial->execute([$start, $charged]);
                }
                if ($charged > $cap - $reserved) {
                    $db->exec('COMMIT');
                    return ['reason' => $reason, 'retryAfter' => (int) $active['count'] > 0 ? 5 : $end - $now];
                }
            }
            foreach ($budgets as [$table, $key, $start]) {
                $charge = $db->prepare("UPDATE $table SET charged = charged + ? WHERE $key = ?");
                $charge->execute([$reserved, $start]);
            }

            $retryAfter = $this->consumeAttempts($db, $now, $limits);
            if ($retryAfter !== 0) {
                $db->exec('ROLLBACK');
                return ['reason' => 'rate', 'retryAfter' => $retryAfter];
            }

            $ticket = bin2hex(random_bytes(16));
            $lease = $db->prepare('INSERT INTO model_call_lease (ticket, expires_at, month_start) VALUES (?, ?, ?)');
            $lease->execute([$ticket, $now + Settings::LEASE_SECONDS, $monthStart]);
            $reservation = $db->prepare(
                'INSERT INTO model_call_reservation (ticket, started_at, reserved_cost) VALUES (?, ?, ?)',
            );
            $reservation->execute([$ticket, $now, $reserved]);
            $db->exec('COMMIT');
        } catch (Throwable $error) {
            $db->exec('ROLLBACK');
            throw $error;
        }

        return ['ticket' => $ticket, 'startedAt' => $now];
    }

    /** @param list<array{string, int, int}> $limits */
    private function consumeAttempts(PDO $db, int $now, array $limits): int
    {
        $expire = $db->prepare('DELETE FROM request_quota WHERE expires_at <= ?');
        $expire->execute([$now]);
        $read = $db->prepare('SELECT attempts FROM request_quota WHERE scope = ?');
        $insert = $db->prepare('INSERT INTO request_quota (scope, expires_at, attempts) VALUES (?, ?, 1)');
        $increment = $db->prepare('UPDATE request_quota SET attempts = attempts + 1 WHERE scope = ?');
        foreach ($limits as [$scope, $expiresAt, $maximum]) {
            $read->execute([$scope]);
            $attempts = $read->fetchColumn();
            if ($attempts !== false && (int) $attempts >= $maximum) {
                return $expiresAt - $now;
            }
            if ($attempts === false) {
                $insert->execute([$scope, $expiresAt]);
            } else {
                $increment->execute([$scope]);
            }
        }
        return 0;
    }

    /** @param array{input: int, output: int}|null $usage */
    public function finish(string $ticket, ?array $usage, ?string $providerRequestId = null): void
    {
        $db = $this->database();
        $this->begin($db);
        try {
            $read = $db->prepare('SELECT started_at, reserved_cost FROM model_call_reservation WHERE ticket = ?');
            $read->execute([$ticket]);
            $reservation = $read->fetch(PDO::FETCH_ASSOC);
            if ($reservation === false) {
                $lease = $db->prepare('SELECT expires_at FROM model_call_lease WHERE ticket = ?');
                $lease->execute([$ticket]);
                $expiry = $lease->fetchColumn();
                if ($expiry === false) {
                    $db->exec('COMMIT');
                    return;
                }
                $reservation = [
                    'started_at' => (int) $expiry - Settings::LEASE_SECONDS,
                    'reserved_cost' => Settings::LEGACY_RESERVATION,
                ];
                $insert = $db->prepare(
                    'INSERT INTO model_call_reservation (ticket, started_at, reserved_cost) VALUES (?, ?, ?)',
                );
                $insert->execute([$ticket, $reservation['started_at'], $reservation['reserved_cost']]);
            }

            if ($usage === null) {
                $update = $db->prepare('UPDATE model_call_reservation SET provider_request_id = COALESCE(?, provider_request_id)
                    WHERE ticket = ?');
                $update->execute([$providerRequestId, $ticket]);
            } else {
                $startedAt = (int) $reservation['started_at'];
                $monthStart = gmmktime(0, 0, 0, (int) gmdate('n', $startedAt), 1, (int) gmdate('Y', $startedAt));
                $delta = self::cost($usage['input'], $usage['output']) - (int) $reservation['reserved_cost'];
                $month = $db->prepare('UPDATE model_monthly_budget SET charged = charged + ? WHERE month_start = ?');
                $month->execute([$delta, $monthStart]);
                $day = $db->prepare('UPDATE model_daily_budget SET charged = charged + ? WHERE day_start = ?');
                $day->execute([$delta, $startedAt - $startedAt % 86400]);
                $delete = $db->prepare('DELETE FROM model_call_reservation WHERE ticket = ?');
                $delete->execute([$ticket]);
            }

            $release = $db->prepare('DELETE FROM model_call_lease WHERE ticket = ?');
            $release->execute([$ticket]);
            $db->exec('COMMIT');
        } catch (Throwable $error) {
            $db->exec('ROLLBACK');
            throw $error;
        }
    }

    public static function cost(int $input, int $output): int
    {
        return $input * Settings::INPUT_PRICE + $output * Settings::OUTPUT_PRICE;
    }

    /** @return list<array{ticket: string, started_at: int, reserved_cost: int, provider_request_id: ?string}> */
    public function unknownCalls(int $since, int $until): array
    {
        $db = $this->database();
        $now = $this->shared ? (int) $db->query('SELECT UNIX_TIMESTAMP()')->fetchColumn() : time();
        $read = $db->prepare('SELECT r.ticket, r.started_at, r.reserved_cost, r.provider_request_id
            FROM model_call_reservation AS r
            LEFT JOIN model_call_lease AS l ON l.ticket = r.ticket AND l.expires_at > ?
            WHERE l.ticket IS NULL AND r.started_at >= ? AND r.started_at < ?
            ORDER BY r.started_at, r.ticket');
        $read->execute([$now, $since, $until]);
        return $read->fetchAll(PDO::FETCH_ASSOC);
    }

    private function database(): PDO
    {
        if ($this->db !== null) {
            return $this->db;
        }

        $dsn = trim((string) getenv('IMPRO_AI_QUOTA_DSN'));
        if ($dsn === '') {
            $db = new PDO('sqlite:' . $this->path);
            $db->exec('PRAGMA busy_timeout = 1500');
            $this->createTables($db, '');
            return $this->db = $db;
        }
        if (!str_starts_with($dsn, 'mysql:')) {
            throw new PDOException('Invalid AI quota database driver.');
        }

        $db = new PDO($dsn, (string) getenv('IMPRO_AI_QUOTA_USER'), (string) getenv('IMPRO_AI_QUOTA_PASSWORD'), [
            PDO::ATTR_TIMEOUT => 3,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $db->exec('SET SESSION innodb_lock_wait_timeout = 3');
        if ($db->query("SELECT 1 FROM information_schema.tables
            WHERE table_schema = DATABASE() AND table_name = 'impro_ai_quota_mutex'")->fetchColumn() === false) {
            $this->createTables($db, ' ENGINE=InnoDB');
            $db->exec('CREATE TABLE IF NOT EXISTS impro_ai_quota_mutex (
                id INTEGER PRIMARY KEY, initialized INTEGER NOT NULL
            ) ENGINE=InnoDB');
        }
        if ($db->query("SELECT 1 FROM information_schema.tables
            WHERE table_schema = DATABASE() AND table_name = 'model_daily_budget'")->fetchColumn() === false) {
            $this->createDailyBudget($db, ' ENGINE=InnoDB');
        }
        if ($db->query("SELECT 1 FROM information_schema.tables
            WHERE table_schema = DATABASE() AND table_name = 'model_call_reservation'")->fetchColumn() === false) {
            $this->createReservationTable($db, ' ENGINE=InnoDB');
        }
        $this->shared = true;
        return $this->db = $db;
    }

    private function createTables(PDO $db, string $engine): void
    {
        $db->exec('CREATE TABLE IF NOT EXISTS request_quota (
            scope VARCHAR(96) PRIMARY KEY, expires_at BIGINT NOT NULL, attempts INTEGER NOT NULL
        )' . $engine);
        $db->exec('CREATE TABLE IF NOT EXISTS model_monthly_budget (
            month_start BIGINT PRIMARY KEY, charged BIGINT NOT NULL
        )' . $engine);
        $db->exec('CREATE TABLE IF NOT EXISTS model_call_lease (
            ticket VARCHAR(32) PRIMARY KEY, expires_at BIGINT NOT NULL, month_start BIGINT NOT NULL
        )' . $engine);
        $this->createDailyBudget($db, $engine);
        $this->createReservationTable($db, $engine);
    }

    private function createReservationTable(PDO $db, string $engine): void
    {
        $db->exec('CREATE TABLE IF NOT EXISTS model_call_reservation (
            ticket VARCHAR(32) PRIMARY KEY,
            started_at BIGINT NOT NULL,
            reserved_cost BIGINT NOT NULL,
            provider_request_id VARCHAR(128) NULL
        )' . $engine);
    }

    private function createDailyBudget(PDO $db, string $engine): void
    {
        $db->exec('CREATE TABLE IF NOT EXISTS model_daily_budget (
            day_start BIGINT PRIMARY KEY, charged BIGINT NOT NULL
        )' . $engine);
    }

    private function begin(PDO $db): void
    {
        if (!$this->shared) {
            $db->exec('BEGIN IMMEDIATE');
            return;
        }

        $db->exec('START TRANSACTION');
        try {
            $db->exec('INSERT INTO impro_ai_quota_mutex (id, initialized) VALUES (1, 0)
                ON DUPLICATE KEY UPDATE id = 1');
            $initialized = $db->query('SELECT initialized FROM impro_ai_quota_mutex WHERE id = 1 FOR UPDATE')->fetchColumn();
            if ((int) $initialized === 0) {
                $this->importLocalCounters($db);
                $db->exec('UPDATE impro_ai_quota_mutex SET initialized = 1 WHERE id = 1');
            }
        } catch (Throwable $error) {
            $db->exec('ROLLBACK');
            throw $error;
        }
    }

    private function importLocalCounters(PDO $db): void
    {
        if (!is_file($this->path)) {
            return;
        }

        $local = new PDO('sqlite:' . $this->path);
        $local->beginTransaction();
        $exists = $local->prepare("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ?");
        foreach ([
            'request_quota' => ['scope', 'expires_at', 'attempts'],
            'model_monthly_budget' => ['month_start', 'charged'],
            'model_daily_budget' => ['day_start', 'charged'],
            'model_call_lease' => ['ticket', 'expires_at', 'month_start'],
            'model_call_reservation' => ['ticket', 'started_at', 'reserved_cost', 'provider_request_id'],
        ] as $table => $columns) {
            $exists->execute([$table]);
            if ($exists->fetchColumn() === false) {
                continue;
            }
            $names = implode(', ', $columns);
            $parameters = implode(', ', array_fill(0, count($columns), '?'));
            $insert = $db->prepare("INSERT INTO $table ($names) VALUES ($parameters)");
            foreach ($local->query("SELECT $names FROM $table", PDO::FETCH_NUM) as $row) {
                $insert->execute($row);
            }
        }
        $local->commit();
    }
}
