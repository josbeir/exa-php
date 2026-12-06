<?php

declare(strict_types=1);

namespace Exa\Tests\Unit\Transport;

use Exa\Exception\CancelledException;
use Exa\Exception\TransportException;
use Exa\Transport\Cancellation;
use Exa\Transport\PsrStreamingTransport;
use Exa\Transport\RequestContext;
use Nyholm\Psr7\Request;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use RuntimeException;
use Symfony\Component\HttpClient\Exception\TransportException as SymfonyException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Psr18Client;

final class PsrStreamingTransportTest extends TestCase
{
    public function testExposesResponseMetadataAndClosesTheBody(): void
    {
        $response = new Response(202, ['Content-Type' => 'text/event-stream'], 'event bytes');
        $transport = new PsrStreamingTransport(static fn(): ResponseInterface => $response);
        $stream = $transport->open(new Request('GET', 'https://example.test/'), new RequestContext(null, null));

        self::assertSame(202, $stream->statusCode());
        self::assertSame('text/event-stream', $stream->headerLine('content-type'));
        self::assertSame(['event bytes'], iterator_to_array($stream->chunks()));
        $stream->close();
        $stream->close();
        self::assertFalse($response->getBody()->isReadable());
    }

    public function testYieldsCompleteLinesAndBoundsUnterminatedChunks(): void
    {
        $longLine = str_repeat('a', times: 8192);
        $response = new Response(body: "data: first\n\n" . $longLine . 'last');
        $transport = new PsrStreamingTransport(static fn(): ResponseInterface => $response);
        $stream = $transport->open(new Request('GET', 'https://example.test/'), new RequestContext(null, null));

        self::assertSame(["data: first\n", "\n", $longLine, 'last'], iterator_to_array($stream->chunks()));
        $stream->close();
    }

    public function testClosesResponseWhenCancelledDuringOpening(): void
    {
        $cancellation = new Cancellation();
        $response = new Response(body: 'event bytes');
        $transport = new PsrStreamingTransport(static function () use ($cancellation, $response): ResponseInterface {
            $cancellation->cancel();

            return $response;
        });

        try {
            $transport->open(new Request('GET', 'https://example.test/'), new RequestContext(null, $cancellation));
            self::fail('Expected cancellation during opening.');
        } catch (CancelledException) {
            self::assertFalse($response->getBody()->isReadable());
        }
    }

    public function testWrapsPsrClientExceptions(): void
    {
        $client = new Psr18Client(new MockHttpClient(static function (): never {
            throw new SymfonyException('Network error');
        }));
        $transport = new PsrStreamingTransport($client->sendRequest(...));

        $this->expectException(TransportException::class);
        $transport->open(new Request('GET', 'https://example.test/'), new RequestContext(null, null));
    }

    public function testWrapsResponseBodyReadErrors(): void
    {
        $body = $this->createMock(StreamInterface::class);
        $body->method('eof')->willReturn(false);
        $body->expects(self::once())->method('read')->willThrowException(new RuntimeException('Read failed'));
        $response = new Response(body: $body);
        $transport = new PsrStreamingTransport(static fn(): ResponseInterface => $response);
        $stream = $transport->open(new Request('GET', 'https://example.test/'), new RequestContext(null, null));

        $this->expectException(TransportException::class);
        iterator_to_array($stream->chunks());
    }
}
