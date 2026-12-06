<?php

declare(strict_types=1);

namespace Exa\Transport;

use Exa\Exception\TransportException;
use Generator;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\ChunkInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface as SymfonyHttpResponse;
use Throwable;

/** @internal Default transport with request deadlines and incremental reads. */
final class SymfonyTransport implements StreamingTransport
{
    private readonly HttpClientInterface $client;

    public function __construct(?HttpClientInterface $client = null)
    {
        $this->client = $client ?? HttpClient::create();
    }

    public function open(RequestInterface $request, RequestContext $context): SymfonyResponse
    {
        $context->check();
        $response = null;

        try {
            $response = $this->client->request($request->getMethod(), (string) $request->getUri(), [
                'headers' => $request->getHeaders(),
                'body' => (string) $request->getBody(),
                'buffer' => false,
                'max_redirects' => 0,
            ]);

            $stream = $this->chunks($response, $context);
            $stream->rewind();

            $context->check();

            return new SymfonyResponse(
                $response,
                $stream,
                $context,
                $response->getStatusCode(),
                $response->getHeaders(false),
            );
        } catch (TransportExceptionInterface $exception) {
            $response?->cancel();
            $context->check();
            throw new TransportException('Could not open the Exa response.', previous: $exception);
        } catch (Throwable $exception) {
            $response?->cancel();
            throw $exception;
        }
    }

    /** @return Generator<int, ChunkInterface> */
    private function chunks(SymfonyHttpResponse $response, RequestContext $context): Generator
    {
        do {
            $context->check();
            $remaining = $context->remainingSeconds();
            $quantum = $remaining === null ? 0.1 : max(0.001, min(0.1, $remaining));
            foreach ($this->client->stream($response, $quantum) as $chunk) {
                if ($chunk->isTimeout()) {
                    // Symfony removes an idle response from the current stream iterator.
                    continue 2;
                }

                yield $chunk;
            }

            return;
        } while (true);
    }

    /** Read a full response within the request deadline. */
    public function send(RequestInterface $request, RequestContext $context): ResponseInterface
    {
        $stream = $this->open($request, $context);
        try {
            $factory = new Psr17Factory();
            $body = $factory->createStream();
            foreach ($stream->chunks() as $chunk) {
                $body->write($chunk);
            }

            $body->rewind();
            $response = $factory->createResponse($stream->statusCode())->withBody($body);
            foreach ($stream->headers as $name => $values) {
                $response = $response->withHeader($name, $values);
            }

            return $response;
        } finally {
            $stream->close();
        }
    }
}
