<?php

declare(strict_types=1);

namespace Shakil\AadhaarOffline\Tests\Unit\Data;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shakil\AadhaarOffline\Data\OfflineKyc;
use Shakil\AadhaarOffline\Data\SignedBytes;
use Shakil\AadhaarOffline\Exceptions\InvalidShareCodeException;
use Shakil\AadhaarOffline\Parsers\ZipReader;
use Shakil\AadhaarOffline\Testing\Fixtures;

/**
 * Dumpers such as Laravel's dd() read an object's real properties, not only __debugInfo().
 */
class SecretsInDumpsTest extends TestCase
{
    private const string REFERENCE = '123420261008153045123';

    /**
     * @return iterable<string, array{callable(mixed): string}>
     */
    public static function dumpers(): iterable
    {
        yield 'real properties, as dd() reads them' => [self::properties(...)];
        yield 'print_r' => [static fn (mixed $value): string => print_r($value, true)];
        yield 'var_export' => [static fn (mixed $value): string => var_export($value, true)];
    }

    /**
     * @param callable(mixed): string $dump
     */
    #[DataProvider('dumpers')]
    public function test_a_dump_shows_no_secret(callable $dump): void
    {
        $output = $dump($this->kyc());

        $this->assertStringContainsString(self::REFERENCE, $output);

        foreach (['7391', 'MOBILE-HASH', 'EMAIL-HASH', 'RAW-XML', 'SIGNED-DATA', 'QR-SIGNATURE'] as $secret) {
            $this->assertStringNotContainsString($secret, $output);
        }
    }

    public function test_the_values_are_still_available_to_the_caller(): void
    {
        $kyc = $this->kyc();

        $this->assertSame('RAW-XML', $kyc->rawXml());
        $this->assertTrue($kyc->hasMobile());
        $this->assertTrue($kyc->hasEmail());
        $this->assertSame('SIGNED-DATA', $kyc->signedBytes()?->data);
        $this->assertSame('QR-SIGNATURE', $kyc->signedBytes()->signature);
    }

    public function test_a_payload_can_still_be_serialized(): void
    {
        $restored = unserialize(serialize($this->kyc()));

        $this->assertInstanceOf(OfflineKyc::class, $restored);
        $this->assertSame('RAW-XML', $restored->rawXml());
        $this->assertSame('SIGNED-DATA', $restored->signedBytes()?->data);
    }

    public function test_a_wrong_share_code_is_not_in_the_stack_trace(): void
    {
        $previous = ini_set('zend.exception_ignore_args', '0');

        try {
            (new ZipReader())->read(Fixtures::zip(Fixtures::signedXml()), '7391');
            $this->fail('Expected InvalidShareCodeException');
        } catch (InvalidShareCodeException $exception) {
            $frames = array_filter($exception->getTrace(), static fn (array $frame): bool => ($frame['class'] ?? '') === ZipReader::class);

            $this->assertNotSame([], array_column($frames, 'args'));
            $this->assertStringNotContainsString('7391', print_r(array_column($frames, 'args'), true));
        } finally {
            ini_set('zend.exception_ignore_args', (string) $previous);
        }
    }

    private static function properties(mixed $value): string
    {
        if (is_object($value) || is_array($value)) {
            return implode("\n", array_map(self::properties(...), (array) $value));
        }

        return is_scalar($value) ? (string) $value : '';
    }

    private function kyc(): OfflineKyc
    {
        return new OfflineKyc(
            referenceId: self::REFERENCE,
            mobileHash: 'MOBILE-HASH',
            emailHash: 'EMAIL-HASH',
            shareCode: '7391',
            rawXml: 'RAW-XML',
            signedBytes: new SignedBytes('SIGNED-DATA', 'QR-SIGNATURE'),
        );
    }
}
