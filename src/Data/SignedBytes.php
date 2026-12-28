<?php

declare(strict_types=1);

namespace Shakil\AadhaarOffline\Data;

use Error;
use SensitiveParameter;
use Shakil\AadhaarOffline\Support\HiddenValue;

/**
 * The signed bytes and RSA signature of an Aadhaar Secure QR payload.
 *
 * The data contains personal information, so it is hidden from dumps.
 *
 * @property-read string $data
 * @property-read string $signature
 */
final readonly class SignedBytes
{
    private HiddenValue $hiddenData;

    private HiddenValue $hiddenSignature;

    public function __construct(#[SensitiveParameter] string $data, #[SensitiveParameter] string $signature)
    {
        $this->hiddenData = new HiddenValue($data);
        $this->hiddenSignature = new HiddenValue($signature);
    }

    public function __get(string $name): string
    {
        return (string) match ($name) {
            'data' => $this->hiddenData->reveal(),
            'signature' => $this->hiddenSignature->reveal(),
            default => throw new Error('Undefined property: ' . self::class . '::$' . $name),
        };
    }

    public function __isset(string $name): bool
    {
        return in_array($name, ['data', 'signature'], true);
    }

    /**
     * @return array<string, int>
     */
    public function __debugInfo(): array
    {
        return ['data_bytes' => mb_strlen($this->data, '8bit'), 'signature_bytes' => mb_strlen($this->signature, '8bit')];
    }
}
