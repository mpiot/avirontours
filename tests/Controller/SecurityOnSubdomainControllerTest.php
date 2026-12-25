<?php

declare(strict_types=1);

/*
 * Copyright 2020 Mathieu Piot
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *    http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace App\Tests\Controller;

use App\Tests\AppWebTestCase;
use Symfony\Bridge\PhpUnit\Attribute\TimeSensitive;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\Policy\FixedWindowLimiter;
use Symfony\Component\Security\Http\EventListener\LoginThrottlingListener;

use function Zenstruck\Foundry\faker;

class SecurityOnSubdomainControllerTest extends AppWebTestCase
{
    public function testLogin(): void
    {
        static::ensureKernelShutdown();
        $client = static::createClient([], ['REMOTE_ADDR' => self::getIpV4()]);
        $client->request('GET', '/logbook-entry', server: [
            'HTTP_HOST' => 'cahierdesorties.avirontours.wip',
            'PHP_AUTH_USER' => 'logbook',
            'PHP_AUTH_PW' => 'engage',
        ]);

        $this->assertResponseIsSuccessful();
    }

    public function testLoginWithBadUsername(): void
    {
        static::ensureKernelShutdown();
        $client = static::createClient([], ['REMOTE_ADDR' => self::getIpV4()]);
        $client->request('GET', '/logbook-entry', server: [
            'HTTP_HOST' => 'cahierdesorties.avirontours.wip',
            'PHP_AUTH_USER' => 'IDoNotExist',
            'PHP_AUTH_PW' => 'engage',
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    public function testLoginWithBadPassword(): void
    {
        static::ensureKernelShutdown();
        $client = static::createClient([], ['REMOTE_ADDR' => self::getIpV4()]);
        $client->request('GET', '/logbook-entry', server: [
            'HTTP_HOST' => 'cahierdesorties.avirontours.wip',
            'PHP_AUTH_USER' => 'logbook',
            'PHP_AUTH_PW' => 'IDoNotExist',
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    #[TimeSensitive(FixedWindowLimiter::class)]
    #[TimeSensitive(LoginThrottlingListener::class)]
    public function testLoginWithBadPasswordAndIPTooManyTimes(): void
    {
        static::ensureKernelShutdown();
        $client = static::createClient([], ['REMOTE_ADDR' => self::getIpV4()]);

        for ($i = 0; $i < 5; ++$i) {
            $client->request('GET', '/logbook-entry', server: [
                'HTTP_HOST' => 'cahierdesorties.avirontours.wip',
                'PHP_AUTH_USER' => 'logbook',
                'PHP_AUTH_PW' => 'IDoNotExist',
            ]);

            $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
        }

        $client->request('GET', '/logbook-entry', server: [
            'HTTP_HOST' => 'cahierdesorties.avirontours.wip',
            'PHP_AUTH_USER' => 'logbook',
            'PHP_AUTH_PW' => 'engage',
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    #[TimeSensitive(FixedWindowLimiter::class)]
    #[TimeSensitive(LoginThrottlingListener::class)]
    public function testLoginWithIPTooManyTimes(): void
    {
        static::ensureKernelShutdown();
        $client = static::createClient([], ['REMOTE_ADDR' => self::getIpV4()]);

        for ($i = 0; $i < 25; ++$i) {
            $client->request('GET', '/logbook-entry', server: [
                'HTTP_HOST' => 'cahierdesorties.avirontours.wip',
                'PHP_AUTH_USER' => faker()->userName(),
                'PHP_AUTH_PW' => 'IDoNotExist',
            ]);

            $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
        }

        $client->request('GET', '/logbook-entry', server: [
            'HTTP_HOST' => 'cahierdesorties.avirontours.wip',
            'PHP_AUTH_USER' => 'logbook',
            'PHP_AUTH_PW' => 'engage',
        ]);

        $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    #[TimeSensitive(FixedWindowLimiter::class)]
    #[TimeSensitive(LoginThrottlingListener::class)]
    public function testLoginFromAnotherIPIsNotThrottled(): void
    {
        static::ensureKernelShutdown();
        $client = static::createClient([], ['REMOTE_ADDR' => self::getIpV4()]);

        for ($i = 0; $i < 5; ++$i) {
            $client->request('GET', '/logbook-entry', server: [
                'HTTP_HOST' => 'cahierdesorties.avirontours.wip',
                'PHP_AUTH_USER' => 'logbook',
                'PHP_AUTH_PW' => 'IDoNotExist',
            ]);

            $this->assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
        }

        $client->request('GET', '/logbook-entry', server: [
            'HTTP_HOST' => 'cahierdesorties.avirontours.wip',
            'REMOTE_ADDR' => self::getIpV4(),
            'PHP_AUTH_USER' => 'logbook',
            'PHP_AUTH_PW' => 'engage',
        ]);

        $this->assertResponseIsSuccessful();
    }
}
