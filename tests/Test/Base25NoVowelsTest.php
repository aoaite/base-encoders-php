<?php

namespace Tests\Unit;

use Aoaite\BaseEncoders\Encoders\Base25NoVowelsEncoder;
use Aoaite\BaseEncoders\Exceptions\CapacityExceededException;
use Aoaite\BaseEncoders\Exceptions\InvalidInputException;
use Aoaite\BaseEncoders\Symbol;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Base25NoVowelsTest extends TestCase
{
    protected Base25NoVowelsEncoder $encoder;

    protected function setUp(): void
    {
        $this->encoder = new Base25NoVowelsEncoder(6);
    }

    public function test_encodes_known_values(): void
    {
        $this->assertSame('222222', $this->encoder->encodeInt(0));
        $this->assertSame('222223', $this->encoder->encodeInt(1));
        $this->assertSame('22222Y', $this->encoder->encodeInt(24));
        $this->assertSame('222232', $this->encoder->encodeInt(25));
        $this->assertSame('222RQT', $this->encoder->encodeInt(12345));
        $this->assertSame('YYYYYY', $this->encoder->encodeInt('244140624'));
    }

    public function test_decodes_known_values(): void
    {
        $this->assertSame('0', $this->encoder->decodeInt('222222'));
        $this->assertSame('12345', $this->encoder->decodeInt('222RQT'));
        $this->assertSame('244140624', $this->encoder->decodeInt('YYYYYY'));
    }

    public function test_decodes_either_case(): void
    {
        $this->assertSame('12345', $this->encoder->decodeInt('222rqt'));
        $this->assertSame('12345', $this->encoder->decodeInt('222RqT'));
    }

    public function test_encodes_lowercase_when_requested_and_decodes_either_case(): void
    {
        $encoder = new Base25NoVowelsEncoder(6, uppercase: false);

        $this->assertSame('222rqt', $encoder->encodeInt(12345));
        $this->assertSame('12345', $encoder->decodeInt('222rqt'));
        $this->assertSame('12345', $encoder->decodeInt('222RQT'));
    }

    #[DataProvider('cases')]
    public function test_uses_25_distinct_symbols_without_vowels_or_look_alikes(bool $uppercase): void
    {
        $encoder = new Base25NoVowelsEncoder(1, $uppercase);

        $symbols = array_map(fn (int $value): string => $encoder->encodeInt($value), range(0, 24));

        $this->assertCount(25, array_unique($symbols));
        $this->assertDoesNotMatchRegularExpression('/[AEIOU]|[01LBSZ]|[^A-Z0-9]/', strtoupper(implode('', $symbols)));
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
        $this->encoder->encodeInt('244140625');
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
            'letter A' => ['22222A'],
            'letter E' => ['22222E'],
            'letter U' => ['22222U'],
            'lowercase a' => ['22222a'],
            'zero' => ['222220'],
            'one' => ['222221'],
            'letter O' => ['22222O'],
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
            $decoded = $this->encoder->decodeInt('222RQT');
        } finally {
            bcscale($previousScale);
        }

        $this->assertSame('244140625', $capacity);
        $this->assertSame('222RQT', $encoded);
        $this->assertSame('12345', $decoded);
    }

    public function test_encodes_to_symbols_named_by_nato_spelling(): void
    {
        $this->assertEquals([
            new Symbol('2', 'Two'),
            new Symbol('2', 'Two'),
            new Symbol('2', 'Two'),
            new Symbol('R', 'Romeo'),
            new Symbol('Q', 'Quebec'),
            new Symbol('T', 'Tango'),
        ], $this->encoder->encodeToSymbols(12345));
    }
}
