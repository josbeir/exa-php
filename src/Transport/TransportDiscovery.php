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

/**
 * Finds optional HTTP clients and factories in the application's install.
 *
 * @internal
 */
final class TransportDiscovery
{
    /**
     * Find a PSR-18 client in the application’s Composer install.
     *
     * @throws LogicException If no compatible HTTP client can be discovered.
     */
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

    /**
     * Find a PSR-17 request factory in the application’s Composer install.
     *
     * @throws LogicException If no compatible request factory can be discovered.
     */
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

    /**
     * Find a PSR-17 stream factory in the application’s Composer install.
     *
     * @throws LogicException If no compatible stream factory can be discovered.
     */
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
