<?php

namespace Tests\Unit;

use Aoaite\BaseEncoders\Encoder;
use Aoaite\BaseEncoders\Encoders\Base64UrlEncoder;
use Aoaite\BaseEncoders\Exceptions\CapacityExceededException;
use Aoaite\BaseEncoders\Exceptions\InvalidInputException;
use Aoaite\BaseEncoders\Symbol;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Base64UrlTest extends TestCase
{
    protected Encoder $encoder;

    protected function setUp(): void
    {
        $this->encoder = new Base64UrlEncoder(6);
    }

    public function test_encodes_known_values(): void
    {
        $this->assertSame('AAAAAA', $this->encoder->encodeInt(0));
        $this->assertSame('AAAAAB', $this->encoder->encodeInt(1));
        $this->assertSame('AAAAA9', $this->encoder->encodeInt(61));
        $this->assertSame('AAAABA', $this->encoder->encodeInt(62));
        $this->assertSame('AAAA-A', $this->encoder->encodeInt(3844));
        $this->assertSame('AAAA_A', $this->encoder->encodeInt(3906));
        $this->assertSame('AAADHH', $this->encoder->encodeInt(12345));
        $this->assertSame('_____9', $this->encoder->encodeInt('66571993087'));
    }

    public function test_decodes_known_values(): void
    {
        $this->assertSame('0', $this->encoder->decodeInt('AAAAAA'));
        $this->assertSame('3906', $this->encoder->decodeInt('AAAA_A'));
        $this->assertSame('12345', $this->encoder->decodeInt('AAADHH'));
        $this->assertSame('66571993087', $this->encoder->decodeInt('_____9'));
    }

    public function test_treats_case_as_significant(): void
    {
        $this->assertSame('1', $this->encoder->decodeInt('AAAAAB'));
        $this->assertSame('27', $this->encoder->decodeInt('AAAAAb'));
    }

    public function test_ends_with_one_of_62_letters_and_digits(): void
    {
        $encoder = new Base64UrlEncoder(1);

        $symbols = implode('', array_map(fn (int $value): string => $encoder->encodeInt($value), range(0, 61)));

        $this->assertCount(62, array_unique(str_split($symbols)));
        $this->assertMatchesRegularExpression('/\A[A-Za-z0-9]+\z/', $symbols);
    }

    public function test_allows_dash_and_underscore_at_the_end_when_disabled(): void
    {
        $encoder = new Base64UrlEncoder(6, alphanumericEnd: false);

        $this->assertSame('68719476736', $encoder->getCapacity());
        $this->assertSame('AAAAA-', $encoder->encodeInt(62));
        $this->assertSame('AAAAA_', $encoder->encodeInt(63));
        $this->assertSame('AAADA5', $encoder->encodeInt(12345));
        $this->assertSame('68719476735', $encoder->decodeInt('______'));
    }

    public function test_uses_64_distinct_symbols_that_are_never_percent_encoded(): void
    {
        $encoder = new Base64UrlEncoder(1, alphanumericEnd: false);

        $symbols = implode('', array_map(fn (int $value): string => $encoder->encodeInt($value), range(0, 63)));

        $this->assertCount(64, array_unique(str_split($symbols)));
        $this->assertSame($symbols, rawurlencode($symbols));
        $this->assertSame($symbols, urlencode($symbols));
    }

    public function test_rejects_input_equal_to_capacity(): void
    {
        $this->expectException(CapacityExceededException::class);
        $this->encoder->encodeInt('66571993088');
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
            'dash at the end' => ['AAAAA-'],
            'underscore at the end' => ['AAAAA_'],
            'standard base64 plus' => ['AAAAA+'],
            'standard base64 slash' => ['AAAAA/'],
            'padding' => ['AAAAA='],
            'dot' => ['AAAA.A'],
            'percent-encoded' => ['A%2DAA'],
            'multibyte symbol of matching byte length' => ['AAAAÄ'],
            'too short' => ['AAAAA'],
            'too long' => ['AAAAAAA'],
        ];
    }

    public function test_ignores_global_bcmath_scale(): void
    {
        $previousScale = bcscale(4);

        try {
            $capacity = $this->encoder->getCapacity();
            $encoded = $this->encoder->encodeInt(12345);
            $decoded = $this->encoder->decodeInt('AAADHH');
        } finally {
            bcscale($previousScale);
        }

        $this->assertSame('66571993088', $capacity);
        $this->assertSame('AAADHH', $encoded);
        $this->assertSame('12345', $decoded);
    }

    public function test_encodes_to_symbols_named_by_their_character(): void
    {
        $this->assertEquals([
            new Symbol('A', 'A'),
            new Symbol('A', 'A'),
            new Symbol('A', 'A'),
            new Symbol('A', 'A'),
            new Symbol('_', '_'),
            new Symbol('A', 'A'),
        ], $this->encoder->encodeToSymbols(3906));
    }
}
