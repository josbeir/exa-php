<?php

declare(strict_types=1);

namespace Exa\Transport;

use Http\Discovery\Exception\NotFoundException;
use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use LogicException;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/** @internal Finds optional HTTP clients and factories in the application's install. */
final class TransportDiscovery
{
    public static function client(): ClientInterface
    {
        try {
            return Psr18ClientDiscovery::find();
        } catch (NotFoundException $notFoundException) {
            throw new LogicException(
                'Install a discoverable PSR-18 HTTP client or pass one in ClientOptions::$httpClient.',
                previous: $notFoundException,
            );
        }
    }

    public static function requestFactory(): RequestFactoryInterface
    {
        try {
            return Psr17FactoryDiscovery::findRequestFactory();
        } catch (NotFoundException $notFoundException) {
            throw new LogicException(
                'Install a discoverable PSR-17 request factory or pass one in ClientOptions::$requestFactory.',
                previous: $notFoundException,
            );
        }
    }

    public static function streamFactory(): StreamFactoryInterface
    {
        try {
            return Psr17FactoryDiscovery::findStreamFactory();
        } catch (NotFoundException $notFoundException) {
            throw new LogicException(
                'Install a discoverable PSR-17 stream factory or pass one in ClientOptions::$streamFactory.',
                previous: $notFoundException,
            );
        }
    }
}
