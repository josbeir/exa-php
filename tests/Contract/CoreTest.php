<?php

declare(strict_types=1);

namespace Exa\Tests\Contract;

use Exa\Answer\AnswerOptions;
use Exa\ClientOptions;
use Exa\Contents\ContentsOptions;
use Exa\Exa;
use Exa\Exception\CancelledException;
use Exa\Exception\ExaException;
use Exa\Exception\ProtocolException;
use Exa\Exception\TimeoutException;
use Exa\Search\SearchCategory;
use Exa\Search\SearchOptions;
use Exa\Search\SearchResult;
use Exa\Search\SearchType;
use Exa\Tests\Support\QueueClient;
use Exa\Transport\Cancellation;
use Exa\Transport\RequestContext;
use Exa\Transport\RequestOptions;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use stdClass;

final class CoreTest extends TestCase
{
    public function testSearchUsesExplicitConfigurationAndPreservesWireValues(): void
    {
        $body = file_get_contents(__DIR__ . '/../Fixture/Search/result.json');
        self::assertIsString($body);
        $http = new QueueClient()
            ->enqueue($body)
            ->enqueue($body);
        $warnings = [];
        $warning = static function (stdClass $item, string $method, string $path, ?string $id) use (&$warnings): void {
            $warnings[] = [$item->code, $method, $path, $id];
        };
        $exa = new Exa(
            'explicit-key',
            new ClientOptions(baseUrl: 'https://proxy.example.test/exa/', httpClient: $http, warnings: $warning),
        );
        $result = $exa->search('topic');
        self::assertSame('https://proxy.example.test/exa/search', (string) $http->last()->getUri());
        self::assertSame('Bearer explicit-key', $http->last()->getHeaderLine('authorization'));
        /**
         * @var mixed $contents
         */
        $contents = $http->json()->contents;
        self::assertInstanceOf(stdClass::class, $contents);
        /**
         * @var mixed $text
         */
        $text = $contents->text;
        self::assertInstanceOf(stdClass::class, $text);
        self::assertSame(10_000, $text->maxCharacters);
        self::assertSame('Article', $result->results[0]->title ?? null);
        self::assertSame('https://example.test/related', $result->results[0]->subpages[0]->url ?? null);
        self::assertSame('error', $result->statuses[0]->status ?? null);
        self::assertSame('unknown', $result->decisions->answers->future->type ?? null);
        self::assertSame('new', $result->decisions->answers->future->raw->type ?? null);
        self::assertSame('Article', $result->results[0]->jsonSerialize()->title ?? null);
        self::assertSame('search-1', $result->jsonSerialize()->requestId ?? null);

        $exa->search(
            'topic',
            new SearchOptions(
                type: SearchType::Deep,
                contents: false,
                category: SearchCategory::Company,
                outputSchema: new stdClass(),
                betas: [Exa::DYNAMIC_HIGHLIGHTS_BETA],
            ),
            new RequestOptions(body: ['stream' => true, 'flag' => false], query: [
                'tag' => ['a b', 'z'],
                'active' => false,
                'stream' => true,
            ]),
        );
        self::assertSame('tag=a%20b&tag=z&active=false', $http->last()->getUri()->getQuery());
        self::assertFalse(property_exists($http->json(), 'contents'));
        self::assertFalse(property_exists($http->json(), 'stream'));
        self::assertFalse($http->json()->flag);
        self::assertSame('deep', $http->json()->type);
        self::assertSame('company', $http->json()->category);
        self::assertInstanceOf(stdClass::class, $http->json()->outputSchema);
        self::assertSame(Exa::DYNAMIC_HIGHLIGHTS_BETA, $http->last()->getHeaderLine('exa-beta'));
        self::assertSame(
            [
                ['FUTURE_WARNING', 'POST', '/search', 'search-1'],
                ['FUTURE_WARNING', 'POST', '/search', 'search-1'],
            ],
            $warnings,
        );
    }

    public function testContentsAndAnswerKeepEndpointSpecificPayloads(): void
    {
        $http = new QueueClient()
            ->enqueue('{"results":[]}')
            ->enqueue('{"answer":{"answer":"yes"},"citations":[{"url":"https://example.test"}]}');
        $exa = new Exa('key', new ClientOptions(httpClient: $http));
        $exa->getContents(
            [new SearchResult('https://example.test')],
            new ContentsOptions(highlights: true),
            userIdentifier: 'user',
        );
        self::assertSame('/contents', $http->last()->getUri()->getPath());
        self::assertEquals(
            (object) ['highlights' => true, 'urls' => ['https://example.test'], 'userIdentifier' => 'user'],
            $http->json(),
        );
        $answer = $exa->answer('Question', new AnswerOptions(text: true, outputSchema: (object) ['type' => 'object']));
        self::assertSame('/answer', $http->last()->getUri()->getPath());
        self::assertEquals((object) ['answer' => 'yes'], $answer->answer);
        self::assertSame('https://example.test', $answer->citations[0]->url ?? null);
        self::assertFalse($http->json()->stream);
        self::assertTrue($http->json()->text);
        self::assertSame('exa', $http->json()->model);
        self::assertInstanceOf(stdClass::class, $answer->jsonSerialize()->answer ?? null);
    }

    public function testKeyProviderIsPerRequestAndCanBeOverridden(): void
    {
        $http = new QueueClient()
            ->enqueue('{}')
            ->enqueue('{}')
            ->enqueue('{}')
            ->enqueue('{}');
        $calls = 0;
        $provider = static function (RequestContext $context) use (&$calls): string {
            $context->check();

            return 'key-' . ++$calls;
        };
        $exa = new Exa($provider, new ClientOptions(httpClient: $http));
        $first = $exa->rawRequest('/one', 'GET');
        self::assertSame('{}', (string) $first->getBody());
        self::assertSame('Bearer key-1', $http->last()->getHeaderLine('authorization'));
        $exa->rawRequest('/two', options: new RequestOptions(headers: ['X-API-KEY' => null, 'User-Agent' => 'custom']));
        self::assertFalse($http->last()->hasHeader('x-api-key'));
        self::assertFalse($http->last()->hasHeader('authorization'));
        self::assertSame('custom', $http->last()->getHeaderLine('user-agent'));
        $exa->rawRequest('/three', options: new RequestOptions(headers: ['Authorization' => 'Bearer explicit']));
        self::assertSame('Bearer explicit', $http->last()->getHeaderLine('authorization'));
        $exa->rawRequest('/four', options: new RequestOptions(headers: ['X-API-KEY' => 'override']));
        self::assertSame('override', $http->last()->getHeaderLine('x-api-key'));
        self::assertFalse($http->last()->hasHeader('authorization'));
        self::assertSame(1, $calls);
    }

    public function testExplicitKeyAndBundledBaseUrlIgnoreAmbientExaSettings(): void
    {
        $http = new QueueClient()->enqueue('{"results":[]}');
        $exa = new Exa('chosen-key', new ClientOptions(httpClient: $http));
        $exa->search('topic');

        self::assertSame('Bearer chosen-key', $http->last()->getHeaderLine('authorization'));
        self::assertSame('https://api.exa.ai/search', (string) $http->last()->getUri());
    }

    public function testCancellationBeforeDispatch(): void
    {
        $http = new QueueClient();
        $cancel = new Cancellation();
        $cancel->cancel();

        $exa = new Exa('key', new ClientOptions(httpClient: $http));
        try {
            $exa->search('topic', request: new RequestOptions(cancellation: $cancel));
            self::fail('Cancellation should stop the HTTP call.');
        } catch (CancelledException) {
            self::assertSame([], $http->requests);
        }
    }

    public function testKeyProviderDeadline(): void
    {
        $http = new QueueClient();
        $exa = new Exa(
            static function (): string {
                usleep(3000);

                return 'key';
            },
            new ClientOptions(timeoutMs: 1, httpClient: $http),
        );

        $this->expectException(TimeoutException::class);
        $exa->search('topic');
    }

    public function testApiErrorIncludesTheRequestIdAndServerCode(): void
    {
        $http = new QueueClient()->enqueue(
            '{"error":{"code":"DENIED","message":"Access denied"},"requestId":"body-id","tag":"FALLBACK"}',
            403,
        );
        try {
            new Exa('key', new ClientOptions(httpClient: $http))->search('topic');
            self::fail('Expected ExaException.');
        } catch (ExaException $exaException) {
            self::assertSame(403, $exaException->statusCode);
            self::assertSame('DENIED', $exaException->errorCode);
            self::assertSame('body-id', $exaException->requestId);
            self::assertSame('Access denied', $exaException->getMessage());
        }
    }

    public function testApiErrorUsesTheTagWhenNoCodeIsAvailable(): void
    {
        $http = new QueueClient()->enqueue(
            '{"error":"Service overloaded","tag":"SERVICE_OVERLOADED","requestId":"body-id"}',
            503,
        );
        try {
            new Exa('key', new ClientOptions(httpClient: $http))->search('topic');
            self::fail('Expected ExaException.');
        } catch (ExaException $exaException) {
            self::assertSame('SERVICE_OVERLOADED', $exaException->errorCode);
            self::assertSame('body-id', $exaException->requestId);
            self::assertSame('Service overloaded', $exaException->getMessage());
        }
    }

    /**
     * @return iterable<array{string}>
     */
    public static function badResponses(): iterable
    {
        yield ['<not JSON>'];
        yield ['[]'];
        yield ['{}'];
        yield ['{"results":null}'];
        yield ['{"results":{}}'];
        yield ['{"results":[{"url":"https://example.test"},false]}'];
    }

    #[DataProvider('badResponses')]
    public function testUnexpectedSuccessPayload(string $body): void
    {
        $http = new QueueClient()->enqueue($body);
        $this->expectException(ProtocolException::class);
        new Exa('key', new ClientOptions(httpClient: $http))->search('topic');
    }

    public function testContentsAcceptsAResponseWithOnlyStatuses(): void
    {
        $http = new QueueClient()->enqueue('{"statuses":[{"id":"https://example.test","status":"error"}]}');
        $contents = new Exa('key', new ClientOptions(httpClient: $http))->getContents('https://example.test');
        self::assertSame([], $contents->results);
        self::assertSame('error', $contents->statuses[0]->status ?? null);
    }

    public function testContentsRejectsMalformedResultsWhenPresent(): void
    {
        $http = new QueueClient()->enqueue('{"results":[{},"malformed"]}');
        $this->expectException(ProtocolException::class);
        $this->expectExceptionMessageIsOrContains('results must be a list of objects');
        new Exa('key', new ClientOptions(httpClient: $http))->getContents('https://example.test');
    }

    /**
     * @return iterable<array{string, string, string}>
     */
    public static function invalidConfiguration(): iterable
    {
        yield ['', 'https://api.exa.ai', '/search'];
        yield ['key', 'file:///tmp', '/search'];
        yield ['key', 'https://api.exa.ai', '//other.example.test'];
    }

    #[DataProvider('invalidConfiguration')]
    public function testInvalidConfigurationOrRequestTarget(string $key, string $base, string $path): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Exa($key, new ClientOptions(baseUrl: $base, httpClient: new QueueClient()))->rawRequest($path);
    }
}
