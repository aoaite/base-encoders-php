<?php

namespace Tests\Unit;

use Aoaite\BaseEncoders\Encoder;
use Aoaite\BaseEncoders\Encoders\Base31UnambiguousEncoder;
use Aoaite\BaseEncoders\Exceptions\CapacityExceededException;
use Aoaite\BaseEncoders\Exceptions\InvalidInputException;
use Aoaite\BaseEncoders\Symbol;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Base31UnambiguousTest extends TestCase
{
    protected Encoder $encoder;

    protected function setUp(): void
    {
        $this->encoder = new Base31UnambiguousEncoder(6);
    }

    public function test_encodes_known_values(): void
    {
        $this->assertSame('222222', $this->encoder->encodeInt(0));
        $this->assertSame('222223', $this->encoder->encodeInt(1));
        $this->assertSame('22222z', $this->encoder->encodeInt(30));
        $this->assertSame('222232', $this->encoder->encodeInt(31));
        $this->assertSame('222ev9', $this->encoder->encodeInt(12345));
        $this->assertSame('zzzzzz', $this->encoder->encodeInt('887503680'));
    }

    public function test_decodes_known_values(): void
    {
        $this->assertSame('0', $this->encoder->decodeInt('222222'));
        $this->assertSame('12345', $this->encoder->decodeInt('222ev9'));
        $this->assertSame('887503680', $this->encoder->decodeInt('zzzzzz'));
    }

    public function test_uses_31_distinct_lowercase_symbols_without_look_alikes(): void
    {
        $encoder = new Base31UnambiguousEncoder(1);

        $symbols = array_map(fn (int $value): string => $encoder->encodeInt($value), range(0, 30));

        $this->assertCount(31, array_unique($symbols));
        $this->assertDoesNotMatchRegularExpression('/[01ilo]|[^a-z0-9]/', implode('', $symbols));
    }

    public function test_rejects_input_equal_to_capacity(): void
    {
        $this->expectException(CapacityExceededException::class);
        $this->encoder->encodeInt('887503681');
    }

    #[DataProvider('invalidIntegers')]
    public function test_rejects_invalid_integers(string $input): void
    {
        $this->expectException(InvalidInputException::class);
        $this->encoder->encodeInt($input);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidIntegers(): array
    {
        return [
            'negative' => ['-1'],
            'fractional' => ['26.9'],
        ];
    }

    #[DataProvider('invalidEncodings')]
    public function test_decoder_rejects_invalid_input(string $input): void
    {
        $this->expectException(InvalidInputException::class);
        $this->encoder->decodeInt($input);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidEncodings(): array
    {
        return [
            'zero' => ['222220'],
            'letter o' => ['22222o'],
            'one' => ['222221'],
            'letter l' => ['22222l'],
            'letter i' => ['22222i'],
            'uppercase' => ['22222Z'],
            'too short' => ['22222'],
            'too long' => ['2222222'],
        ];
    }

    public function test_ignores_global_bcmath_scale(): void
    {
        $previousScale = bcscale(4);

        try {
            $capacity = $this->encoder->getCapacity();
            $encoded = $this->encoder->encodeInt(12345);
            $decoded = $this->encoder->decodeInt('222ev9');
        } finally {
            bcscale($previousScale);
        }

        $this->assertSame('887503681', $capacity);
        $this->assertSame('222ev9', $encoded);
        $this->assertSame('12345', $decoded);
    }

    public function test_encodes_to_symbols_named_by_nato_spelling(): void
    {
        $this->assertEquals([
            new Symbol('2', 'Two'),
            new Symbol('2', 'Two'),
            new Symbol('2', 'Two'),
            new Symbol('e', 'Echo'),
            new Symbol('v', 'Victor'),
            new Symbol('9', 'Nine'),
        ], $this->encoder->encodeToSymbols(12345));
    }
}
