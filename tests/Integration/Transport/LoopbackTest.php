<?php

declare(strict_types=1);

namespace Exa\Tests\Integration\Transport;

use Closure;
use Exa\ClientOptions;
use Exa\Exa;
use Exa\Exception\CancelledException;
use Exa\Exception\TimeoutException;
use Exa\Transport\Cancellation;
use Exa\Transport\PsrStreamingTransport;
use Exa\Transport\RequestContext;
use Exa\Transport\RequestOptions;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpClient\Psr18Client;

final class LoopbackTest extends TestCase
{
    public function testIncrementalReadCancellationAndStartupDeadline(): void
    {
        $probe = $this->trySocket(static fn() => stream_socket_server('tcp://127.0.0.1:0'));
        if ($probe === false) {
            if (getenv('EXA_REQUIRE_LOOPBACK') === '1') {
                self::fail('Loopback sockets are required in integration CI.');
            }
            self::markTestSkipped('This environment blocks loopback sockets.');
        }

        $address = stream_socket_get_name($probe, remote: false);
        fclose($probe);
        self::assertIsString($address);
        $router = __DIR__ . '/../../Fixture/Transport/router.php';
        $null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $pipes = [];
        $server = proc_open(
            [PHP_BINARY, '-d', 'output_buffering=0', '-S', $address, $router],
            [
                ['file', $null, 'r'],
                ['file', $null, 'w'],
                ['file', $null, 'w'],
            ],
            $pipes,
        );
        self::assertIsResource($server);
        try {
            for ($attempt = 0; $attempt < 50; $attempt++) {
                $connection = $this->trySocket(static fn() => stream_socket_client('tcp://' . $address, timeout: 0.02));
                if (is_resource($connection)) {
                    fclose($connection);
                    break;
                }

                usleep(20_000);
            }

            $client = new Exa('key', new ClientOptions(baseUrl: 'http://' . $address));
            self::assertSame('https://example.test/loopback', $client->search('query')->results[0]->url ?? null);
            $httpClient = new Psr18Client()->withOptions(['buffer' => false, 'max_redirects' => 0]);
            $client = new Exa('key', new ClientOptions(baseUrl: 'http://'
            . $address, streamingTransport: new PsrStreamingTransport(
                static fn(
                    RequestInterface $request,
                    RequestContext $context,
                ): ResponseInterface => $httpClient->withOptions([
                    'timeout' => ceil(($context->remainingSeconds() ?? 1) * 1000) / 1000,
                ])->sendRequest($request),
            )));
            $cancel = new Cancellation();
            $stream = $client->streamSearch(
                'query',
                request: new RequestOptions(timeoutMs: 200, cancellation: $cancel),
            );
            $started = hrtime(true);
            $iterator = $stream->getIterator();
            $iterator->rewind();
            self::assertSame('first', $iterator->current()->content ?? null);
            self::assertLessThan(275, (hrtime(true) - $started) / 1e6);
            $cancel->cancel();
            try {
                $iterator->next();
                self::fail('Expected stream cancellation.');
            } catch (CancelledException) {
                self::assertFalse($iterator->valid());
            }
            $slow = $client->streamSearch('query', request: new RequestOptions(timeoutMs: 20, query: [
                'scenario' => 'startup-delay',
            ]));
            $started = hrtime(true);
            try {
                $slow->getIterator()->rewind();
                self::fail('Expected the configured HTTP client to enforce the startup deadline.');
            } catch (TimeoutException) {
                self::assertLessThan(275, (hrtime(true) - $started) / 1e6);
            }
        } finally {
            proc_terminate($server);
            proc_close($server);
        }
    }

    /**
     * @param \Closure(): (resource|false) $open
     * @return resource|false
     */
    private function trySocket(Closure $open): mixed
    {
        set_error_handler(static fn(): bool => true, E_WARNING);
        try {
            return $open();
        } finally {
            restore_error_handler();
        }
    }
}
