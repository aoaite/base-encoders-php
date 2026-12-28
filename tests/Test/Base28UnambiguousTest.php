<?php

namespace Tests\Unit;

use Aoaite\BaseEncoders\Encoders\Base28UnambiguousEncoder;
use Aoaite\BaseEncoders\Exceptions\CapacityExceededException;
use Aoaite\BaseEncoders\Exceptions\InvalidInputException;
use Aoaite\BaseEncoders\Symbol;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Base28UnambiguousTest extends TestCase
{
    protected Base28UnambiguousEncoder $encoder;

    protected function setUp(): void
    {
        $this->encoder = new Base28UnambiguousEncoder(6);
    }

    public function test_encodes_known_values(): void
    {
        $this->assertSame('222222', $this->encoder->encodeInt(0));
        $this->assertSame('222223', $this->encoder->encodeInt(1));
        $this->assertSame('22222Y', $this->encoder->encodeInt(27));
        $this->assertSame('222232', $this->encoder->encodeInt(28));
        $this->assertSame('222JQW', $this->encoder->encodeInt(12345));
        $this->assertSame('YYYYYY', $this->encoder->encodeInt('481890303'));
    }

    public function test_encodes_lowercase_when_requested_and_decodes_either_case(): void
    {
        $encoder = new Base28UnambiguousEncoder(6, uppercase: false);

        $this->assertSame('222jqw', $encoder->encodeInt(12345));
        $this->assertSame('12345', $encoder->decodeInt('222jqw'));
        $this->assertSame('12345', $encoder->decodeInt('222JQW'));
    }

    public function test_decodes_known_values(): void
    {
        $this->assertSame('0', $this->encoder->decodeInt('222222'));
        $this->assertSame('12345', $this->encoder->decodeInt('222JQW'));
        $this->assertSame('481890303', $this->encoder->decodeInt('YYYYYY'));
    }

    public function test_decodes_either_case(): void
    {
        $this->assertSame('12345', $this->encoder->decodeInt('222jqw'));
        $this->assertSame('12345', $this->encoder->decodeInt('222JqW'));
    }

    #[DataProvider('cases')]
    public function test_uses_28_distinct_symbols_without_look_alikes_in_either_case(bool $uppercase): void
    {
        $encoder = new Base28UnambiguousEncoder(1, $uppercase);

        $symbols = array_map(fn (int $value): string => $encoder->encodeInt($value), range(0, 27));

        $this->assertCount(28, array_unique($symbols));
        $this->assertDoesNotMatchRegularExpression('/[01ILOBSZ]|[^A-Z0-9]/', strtoupper(implode('', $symbols)));
    }

    /**
     * @return array<string, array{bool}>
     */
    public static function cases(): array
    {
        return [
            'uppercase' => [true],
            'lowercase' => [false],
        ];
    }

    public function test_rejects_input_equal_to_capacity(): void
    {
        $this->expectException(CapacityExceededException::class);
        $this->encoder->encodeInt('481890304');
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
            'letter O' => ['22222O'],
            'lowercase o' => ['22222o'],
            'one' => ['222221'],
            'letter I' => ['22222I'],
            'letter L' => ['22222L'],
            'lowercase l' => ['22222l'],
            'letter B' => ['22222B'],
            'letter S' => ['22222S'],
            'letter Z' => ['22222Z'],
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
            $decoded = $this->encoder->decodeInt('222JQW');
        } finally {
            bcscale($previousScale);
        }

        $this->assertSame('481890304', $capacity);
        $this->assertSame('222JQW', $encoded);
        $this->assertSame('12345', $decoded);
    }

    public function test_encodes_to_symbols_in_the_requested_case_named_by_nato_spelling(): void
    {
        $encoder = new Base28UnambiguousEncoder(6, uppercase: false);

        $this->assertEquals([
            new Symbol('2', 'Two'),
            new Symbol('2', 'Two'),
            new Symbol('2', 'Two'),
            new Symbol('j', 'Juliett'),
            new Symbol('q', 'Quebec'),
            new Symbol('w', 'Whiskey'),
        ], $encoder->encodeToSymbols(12345));
    }
}
