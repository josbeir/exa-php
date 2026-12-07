<?php

declare(strict_types=1);

namespace Exa\Tests\Unit\Transport;

use Closure;
use Exa\ClientOptions;
use Exa\Exa;
use Exa\Tests\Support\QueueClient;
use Exa\Transport\TransportDiscovery;
use Http\Discovery\ClassDiscovery;
use LogicException;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TransportDiscoveryTest extends TestCase
{
    public function testExplicitClientAndFactoriesWorkWithoutDiscovery(): void
    {
        $strategies = ClassDiscovery::getStrategies();
        ClassDiscovery::setStrategies([]);
        try {
            $httpClient = new QueueClient()->enqueue('{"results":[]}');
            $factory = new Psr17Factory();
            $exa = new Exa(
                'key',
                new ClientOptions(httpClient: $httpClient, requestFactory: $factory, streamFactory: $factory),
            );

            self::assertSame([], $exa->search('topic')->results);
            self::assertCount(1, $httpClient->requests);
        } finally {
            ClassDiscovery::setStrategies([...$strategies]);
        }
    }

    /**
     * @return iterable<string, array{Closure(): object, string}>
     */
    public static function discoveryMethods(): iterable
    {
        yield 'client' => [TransportDiscovery::client(...), 'ClientOptions::$httpClient'];
        yield 'request factory' => [TransportDiscovery::requestFactory(...), 'ClientOptions::$requestFactory'];
        yield 'stream factory' => [TransportDiscovery::streamFactory(...), 'ClientOptions::$streamFactory'];
    }

    /**
     * @param Closure(): object $discover
     */
    #[DataProvider('discoveryMethods')]
    public function testMissingImplementationNamesTheConfigurationOption(Closure $discover, string $option): void
    {
        $strategies = ClassDiscovery::getStrategies();
        ClassDiscovery::setStrategies([]);
        try {
            $discover();
            self::fail('Expected discovery to fail.');
        } catch (LogicException $logicException) {
            self::assertStringContainsString($option, $logicException->getMessage());
        } finally {
            ClassDiscovery::setStrategies([...$strategies]);
        }
    }
}
