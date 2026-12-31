<?php

namespace Nip\Logger\Tests\Manager;

use Monolog\Handler\RotatingFileHandler;
use Monolog\Handler\StreamHandler;
use Nip\Logger\Logger;
use Nip\Logger\Tests\AbstractTest;

/**
 * Class CreateDriversTest
 * @package Nip\Logger\Tests\Manager
 */
class CreateDriversTest extends AbstractTest
{
    public function test_createDriver_with_param()
    {
        $manager = $this->generateBaseManager();

        $config = require TEST_FIXTURE_PATH . '/config/stack.php';
        $manager::setConfig(['logging' => $config]);

        $logger = $manager->driver('stderr');
        self::assertInstanceOf(Logger::class, $logger);

        $handlers = $logger->getLogger()->getHandlers();
        static::assertCount(1, $handlers);
        $handler = $handlers[0];

        static::assertInstanceOf(StreamHandler::class, $handler);
        self::assertFalse($handler->getBubble());

    }

    public function test_createStackDriver()
    {
        $manager = $this->generateBaseManager();

        $config = require TEST_FIXTURE_PATH . '/config/stack.php';
        $manager::setConfig(['logging' => $config]);

        $logger = $manager->driver('stack');
        self::assertInstanceOf(Logger::class, $logger);

        $handlers = $logger->getLogger()->getHandlers();

        static::assertCount(2, $handlers);
        static::assertInstanceOf(StreamHandler::class, $handlers[0]);
        static::assertInstanceOf(StreamHandler::class, $handlers[1]);
    }

    public function test_createDailyDriver()
    {
        $manager = $this->generateBaseManager();

        $config = require TEST_FIXTURE_PATH . '/config/stack.php';
        $manager::setConfig(['logging' => $config]);

        $logger = $manager->driver('daily');

        $handlers = $logger->getLogger()->getHandlers();

        static::assertCount(1, $handlers);

        $handler = $handlers[0];
        static::assertInstanceOf(RotatingFileHandler::class, $handler);
    }

    public function test_createNewRelicDriver()
    {
        $manager = $this->generateBaseManager();

        $config = require TEST_FIXTURE_PATH . '/config/stack.php';
        $manager::setConfig(['logging' => $config]);

        $logger = $manager->driver('newrelic');
        self::assertInstanceOf(Logger::class, $logger);

        $handlers = $logger->getLogger()->getHandlers();

        static::assertCount(1, $handlers);
        static::assertInstanceOf(\ByTIC\NewRelic\Monolog\Handler::class, $handlers[0]);
    }

    public function test_createMonologDriver_uses_the_options()
    {
        $manager = $this->generateBaseManager();
        $manager::setConfig(['logging' => ['default' => 'remote', 'channels' => [
            'remote' => [
                'driver' => 'monolog',
                'handler' => \Monolog\Handler\SyslogUdpHandler::class,
                'handler_with' => ['host' => '127.0.0.1', 'port' => 5140],
                'level' => 'error',
                'formatter' => \Monolog\Formatter\JsonFormatter::class,
            ],
        ]]]);

        $handler = $manager->driver()->getLogger()->getHandlers()[0];
        self::assertInstanceOf(\Monolog\Handler\SyslogUdpHandler::class, $handler);
        self::assertSame(\Monolog\Level::Error, $handler->getLevel());
        self::assertInstanceOf(\Monolog\Formatter\JsonFormatter::class, $handler->getFormatter());
    }

    public function test_createSymfonyDriver()
    {
        $handler = new \Monolog\Handler\TestHandler();
        $manager = $this->generateBaseManager();
        $manager->getContainer()->set('bundles.monolog.logger', new \Monolog\Logger('app', [$handler]));
        $manager->getContainer()->set('bundles.monolog.logger.payments', new \Monolog\Logger('payments', [$handler]));
        $manager::setConfig(['logging' => ['default' => 'symfony', 'channels' => [
            'symfony' => ['driver' => 'symfony'],
            'payments' => ['driver' => 'symfony', 'channel' => 'payments'],
            'both' => ['driver' => 'stack', 'channels' => ['symfony']],
        ]]]);

        $manager->info('one');
        $manager->channel('payments')->info('two');
        $manager->channel('both')->info('three');

        $records = array_map(fn ($record) => $record['channel'] . ' ' . $record['message'], $handler->getRecords());
        self::assertSame(['app one', 'payments two', 'production three'], $records);
    }
}
