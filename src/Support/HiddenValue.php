<?php

declare(strict_types=1);

namespace Shakil\AadhaarOffline\Support;

use SensitiveParameter;
use SensitiveParameterValue;

/**
 * Holds a secret so that no dump of the object around it can print it.
 *
 * __debugInfo() is not enough: Laravel's dd() and dump() show an object's real
 * properties next to it. PHP keeps the value of a SensitiveParameterValue out
 * of var_dump(), print_r(), var_export(), array casts and those dumpers.
 *
 * @internal
 */
final readonly class HiddenValue
{
    private SensitiveParameterValue $value;

    public function __construct(#[SensitiveParameter] ?string $value)
    {
        $this->value = new SensitiveParameterValue($value);
    }

    /**
     * SensitiveParameterValue can't be serialized, but the payload always could be.
     *
     * @return array{value: string|null}
     */
    public function __serialize(): array
    {
        return ['value' => $this->reveal()];
    }

    /**
     * @param array{value: string|null} $data
     */
    public function __unserialize(#[SensitiveParameter] array $data): void
    {
        $this->value = new SensitiveParameterValue($data['value']);
    }

    public function reveal(): ?string
    {
        $value = $this->value->getValue();

        return is_string($value) ? $value : null;
    }
}
