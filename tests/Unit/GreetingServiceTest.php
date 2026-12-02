<?php

/*
 * Copyright 2026 VoroDeveloper
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://apache.org
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\GreetingService;
use PHPUnit\Framework\TestCase;

final class GreetingServiceTest extends TestCase
{
    /** Checks the greeting and its transformations for a supported language. */
    public function testReturnsGreetingForSupportedLanguage(): void
    {
        $service = new GreetingService();

        $result = $service->getByLanguageCode('en');

        self::assertSame([
            'code' => 'en',
            'language' => 'English',
            'english_name' => 'English',
            'direction' => 'ltr',
            'greeting' => [
                'original' => 'Hello world',
                'lowercase' => 'hello world',
                'titleCase' => 'Hello World',
                'uppercase' => 'HELLO WORLD',
            ],
        ], $result);
    }

    /** Checks that an unsupported language code returns null. */
    public function testReturnsNullForUnsupportedLanguage(): void
    {
        $service = new GreetingService();

        self::assertNull($service->getByLanguageCode('xx'));
    }

    /** Checks that the language code is normalized to lowercase. */
    public function testNormalizesUppercaseLanguageCode(): void
    {
        $service = new GreetingService();

        $result = $service->getByLanguageCode('EN');

        self::assertNotNull($result);
        self::assertSame('en', $result['code']);
    }

    /** Checks that RTL direction metadata is returned correctly. */
    public function testReturnsRtlLanguageMetadata(): void
    {
        $service = new GreetingService();

        $result = $service->getByLanguageCode('ar');

        self::assertNotNull($result);
        self::assertSame('العربية', $result['language']);
        self::assertSame('Arabic', $result['english_name']);
        self::assertSame('rtl', $result['direction']);
    }

    /** Checks that leading and trailing whitespace is removed from the code. */
    public function testTrimsWhitespaceAroundLanguageCode(): void
    {
        $service = new GreetingService();

        $result = $service->getByLanguageCode(' EN ');

        self::assertNotNull($result);
        self::assertSame('en', $result['code']);
    }

    /** Checks the complete list of supported languages and their order. */
    public function testReturnsSupportedLanguages(): void
    {
        $service = new GreetingService();

        $supported = $service->getSupportedLanguages();

        self::assertCount(183, $supported);
        self::assertSame([
            'code' => 'aa',
            'language' => 'Qafaraf',
            'english_name' => 'Afar',
            'direction' => 'ltr',
        ], $supported[0]);
        self::assertSame([
            'code' => 'zu',
            'language' => 'isiZulu',
            'english_name' => 'Zulu',
            'direction' => 'ltr',
        ], $supported[array_key_last($supported)]);
        self::assertArrayNotHasKey('bh', require __DIR__ . '/../../src/Config/languages.php');
    }

    /** Checks that every catalog entry has the required ISO metadata. */
    public function testLanguageCatalogIsCompleteAndWellFormed(): void
    {
        $languages = require __DIR__ . '/../../src/Config/languages.php';

        self::assertCount(183, $languages);
        self::assertSame(
            ['language', 'english_name', 'direction', 'greeting'],
            array_keys($languages['en'])
        );
        self::assertArrayNotHasKey('bh', $languages);

        foreach ($languages as $code => $language) {
            self::assertMatchesRegularExpression('/^[a-z]{2}$/', $code);
            self::assertContains($language['direction'], ['ltr', 'rtl']);
            self::assertNotSame('', $language['language']);
            self::assertNotSame('', $language['english_name']);
            self::assertNotSame('', $language['greeting']);
        }
    }

    /** Checks that transformations preserve accented characters correctly. */
    public function testTransformsAccentedGreetingCorrectly(): void
    {
        $service = new GreetingService();

        $result = $service->getByLanguageCode('pt');

        self::assertNotNull($result);
        self::assertSame([
            'original' => 'Olá mundo',
            'lowercase' => 'olá mundo',
            'titleCase' => 'Olá Mundo',
            'uppercase' => 'OLÁ MUNDO',
        ], $result['greeting']);
    }
}
