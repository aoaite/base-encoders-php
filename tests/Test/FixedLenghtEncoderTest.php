<?php

namespace Tests\Unit;

use Aoaite\BaseEncoders\FixedLenghtEncoder;
use Aoaite\BaseEncoders\Symbol;
use PHPUnit\Framework\TestCase;

class FixedLenghtEncoderTest extends TestCase
{
    public function test_splits_the_encoded_string_into_symbols_named_by_themselves(): void
    {
        $this->assertEquals([new Symbol('4', '4'), new Symbol('2', '2')], $this->decimalEncoder()->encodeToSymbols(42));
    }

    public function test_decodes_symbols_and_plain_characters(): void
    {
        $this->assertSame('42', $this->decimalEncoder()->decodeSymbols(['4', new Symbol('2', 'two')]));
    }

    private function decimalEncoder(): FixedLenghtEncoder
    {
        return new class(2) extends FixedLenghtEncoder
        {
            public function encodeInt(string|int $input): string
            {
                return str_pad((string) $input, $this->length, '0', STR_PAD_LEFT);
            }

            public function decodeInt(string $input): string
            {
                return (string) (int) $input;
            }

            public function getBase(): int
            {
                return 10;
            }

            public function getCapacity(): string
            {
                return '100';
            }
        };
    }
}
