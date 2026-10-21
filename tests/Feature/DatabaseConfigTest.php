<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\DetectsApplicationDeprecations;
use Tests\TestCase;

/**
 * config/database.php picks Pdo\Mysql::ATTR_SSL_CA on PHP >= 8.5 (where PDO::MYSQL_ATTR_SSL_CA is
 * deprecated) and the legacy constant on older runtimes. The file is re-evaluated here so the branch
 * for the running PHP version is exercised with the SSL CA env var set, as on production.
 */
class DatabaseConfigTest extends TestCase
{
    use DetectsApplicationDeprecations;

    private const SSL_CA_ENV = 'MYSQL_ATTR_SSL_CA';

    protected function tearDown(): void
    {
        $this->setSslCaEnvironment(null);

        parent::tearDown();
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function mysqlCompatibleConnectionProvider(): array
    {
        return [
            'mysql' => ['mysql'],
            'mariadb' => ['mariadb'],
        ];
    }

    #[DataProvider('mysqlCompatibleConnectionProvider')]
    public function test_ssl_ca_option_uses_the_pdo_mysql_ssl_ca_attribute(string $connection): void
    {
        $this->requirePdoMysql();
        $this->setSslCaEnvironment('/etc/ssl/certs/test-ca.pem');

        $config = null;
        $deprecations = $this->collectApplicationDeprecations(function () use (&$config): void {
            $config = require config_path('database.php');
        });

        $this->assertSame([], $deprecations, 'config/database.php raised a PHP deprecation on PHP '.PHP_VERSION);
        $this->assertSame(
            [$this->sslCaAttribute() => '/etc/ssl/certs/test-ca.pem'],
            $config['connections'][$connection]['options'],
        );
    }

    #[DataProvider('mysqlCompatibleConnectionProvider')]
    public function test_ssl_ca_option_is_omitted_when_not_configured(string $connection): void
    {
        $this->requirePdoMysql();
        $this->setSslCaEnvironment(null);

        $config = require config_path('database.php');

        $this->assertSame([], $config['connections'][$connection]['options']);
    }

    private function requirePdoMysql(): void
    {
        if (! extension_loaded('pdo_mysql')) {
            $this->markTestSkipped('pdo_mysql is not loaded on this PHP runtime.');
        }
    }

    private function sslCaAttribute(): int
    {
        return defined('Pdo\Mysql::ATTR_SSL_CA')
            ? constant('Pdo\Mysql::ATTR_SSL_CA')
            : constant('PDO::MYSQL_ATTR_SSL_CA');
    }

    private function setSslCaEnvironment(?string $value): void
    {
        if ($value === null) {
            unset($_ENV[self::SSL_CA_ENV], $_SERVER[self::SSL_CA_ENV]);
            putenv(self::SSL_CA_ENV);

            return;
        }

        $_ENV[self::SSL_CA_ENV] = $value;
        $_SERVER[self::SSL_CA_ENV] = $value;
        putenv(self::SSL_CA_ENV.'='.$value);
    }
}
