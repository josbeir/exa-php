<?php

declare(strict_types=1);

namespace Exa\Tests\Unit\Transport;

use Exa\Exception\TimeoutException;
use Exa\Exception\TransportException;
use Exa\Transport\RequestContext;
use Exa\Transport\SymfonyTransport;
use Generator;
use Nyholm\Psr7\Request;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\Exception\TransportException as SymfonyException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SymfonyTransportTest extends TestCase
{
    public function testBufferedResponseRetainsBodyAndHeader(): void
    {
        $http = new MockHttpClient(new MockResponse('{"ok":true}', [
            'http_code' => 202,
            'response_headers' => ['Content-Type: application/json', 'X-Request-Id: test-id'],
        ]));
        $transport = new SymfonyTransport($http);
        $response = $transport->send(new Request('GET', 'http://example.test/'), new RequestContext(1000, null));
        self::assertSame(202, $response->getStatusCode());
        self::assertSame('test-id', $response->getHeaderLine('x-request-id'));
        self::assertSame('{"ok":true}', (string) $response->getBody());
    }

    public function testStreamingBytesAfterAnIdleChunk(): void
    {
        $http = new MockHttpClient(new MockResponse(self::withIdle(), ['response_headers' => [
            'Content-Type: text/event-stream',
        ]]));
        $transport = new SymfonyTransport($http);
        $context = new RequestContext(200, null);
        $response = $transport->open(new Request('POST', 'http://example.test/'), $context);
        self::assertSame('text/event-stream', $response->headerLine('content-type'));
        self::assertSame(200, $response->statusCode());
        $context->streamStarted();
        self::assertSame(['first', 'next'], iterator_to_array($response->chunks()));
        $response->close();
    }

    public function testOpeningFailureBecomesAnSdkTransportException(): void
    {
        $http = new MockHttpClient(static function (): never {
            throw new SymfonyException('Network error');
        });
        $this->expectException(TransportException::class);
        new SymfonyTransport($http)->open(new Request('GET', 'https://example.test'), new RequestContext(null, null));
    }

    public function testResponseReadFailureBecomesAnSdkTransportException(): void
    {
        $http = new MockHttpClient(new MockResponse(self::withError()));
        $this->expectException(TransportException::class);
        new SymfonyTransport($http)->send(new Request('GET', 'https://example.test'), new RequestContext(null, null));
    }

    public function testBufferedResponseDeadline(): void
    {
        $http = new MockHttpClient(new MockResponse(self::withDelay()));
        $this->expectException(TimeoutException::class);
        new SymfonyTransport($http)->send(new Request('GET', 'https://example.test'), new RequestContext(1, null));
    }

    /** @return Generator<int, string> */
    private static function withIdle(): Generator
    {
        yield 'first';
        yield '';
        yield 'next';
    }

    /** @return Generator<int, string|SymfonyException> */
    private static function withError(): Generator
    {
        yield 'before error';
        yield new SymfonyException('network read failed');
    }

    /** @return Generator<int, string> */
    private static function withDelay(): Generator
    {
        yield 'start';
        usleep(3000);
        yield 'end';
    }
}
