<?php

declare(strict_types=1);

namespace Exa\Tests\Support;

use LogicException;
use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use stdClass;

final class QueueClient implements ClientInterface
{
    /**
     * @var list<RequestInterface>
     */
    public array $requests = [];

    /**
     * @var list<ResponseInterface>
     */
    private array $responses = [];

    public function enqueue(stdClass|string $body, int $status = 200): self
    {
        $this->responses[] = new Response(
            $status,
            ['X-Request-Id' => 'header-id', 'Content-Type' => 'application/json'],
            is_string($body) ? $body : json_encode($body, JSON_THROW_ON_ERROR),
        );

        return $this;
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requests[] = $request;

        return array_shift($this->responses) ?? throw new LogicException('No test response was queued.');
    }

    public function last(): RequestInterface
    {
        $index = array_key_last($this->requests) ?? throw new LogicException('No request was sent.');

        return $this->requests[$index] ?? throw new LogicException('No request was sent.');
    }

    public function json(): stdClass
    {
        /**
         * @var mixed $value
         */
        $value = json_decode((string) $this->last()->getBody(), flags: JSON_THROW_ON_ERROR);

        return $value instanceof stdClass ? $value : throw new LogicException('The request body is not a JSON object.');
    }
}
