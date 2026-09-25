<?php

namespace Tests\Unit;

use Aoaite\BaseEncoders\Encoder;
use Aoaite\BaseEncoders\Encoders\Base64EmojiEncoder;
use Aoaite\BaseEncoders\Exceptions\CapacityExceededException;
use Aoaite\BaseEncoders\Exceptions\InvalidInputException;
use Aoaite\BaseEncoders\Symbol;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Base64EmojiTest extends TestCase
{
    protected Encoder $encoder;

    protected function setUp(): void
    {
        $this->encoder = new Base64EmojiEncoder(5);
    }

    public function test_encodes_known_values(): void
    {
        $this->assertSame('😀😀😀😀😀', $this->encoder->encodeInt(0));
        $this->assertSame('😀😀😀😀😢', $this->encoder->encodeInt(1));
        $this->assertSame('😀😀😀😀📚', $this->encoder->encodeInt(63));
        $this->assertSame('😀😀😀😢😀', $this->encoder->encodeInt(64));
        $this->assertSame('😀😀😱😀📷', $this->encoder->encodeInt(12345));
        $this->assertSame('⭐⛄☔⚽⏰', $this->encoder->encodeInt(682544636));
        $this->assertSame('📚📚📚📚📚', $this->encoder->encodeInt('1073741823'));
    }

    public function test_decodes_known_values(): void
    {
        $this->assertSame('0', $this->encoder->decodeInt('😀😀😀😀😀'));
        $this->assertSame('12345', $this->encoder->decodeInt('😀😀😱😀📷'));
        $this->assertSame('682544636', $this->encoder->decodeInt('⭐⛄☔⚽⏰'));
        $this->assertSame('1073741823', $this->encoder->decodeInt('📚📚📚📚📚'));
    }

    public function test_ignores_variation_selectors(): void
    {
        $this->assertSame('682544636', $this->encoder->decodeInt("⭐\u{FE0F}⛄\u{FE0F}☔\u{FE0F}⚽\u{FE0F}⏰\u{FE0F}"));
        $this->assertSame('43', $this->encoder->decodeInt("😀😀😀😀⛄\u{FE0E}"));
    }

    public function test_uses_64_distinct_single_code_point_emoji(): void
    {
        $encoder = new Base64EmojiEncoder(1);

        $symbols = array_map(fn (int $value): string => $encoder->encodeInt($value), range(0, 63));

        $this->assertCount(64, array_unique($symbols));
        foreach ($symbols as $symbol) {
            $this->assertMatchesRegularExpression('/\A\p{Emoji_Presentation}\z/u', $symbol);
        }
    }

    public function test_rejects_input_equal_to_capacity(): void
    {
        $this->expectException(CapacityExceededException::class);
        $this->encoder->encodeInt('1073741824');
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
            'emoji outside the alphabet' => ['😀😀😀😀🐶'],
            'letters' => ['AAAAA'],
            'skin tone modifier' => ["😀😀😀😀😀\u{1F3FD}"],
            'invalid UTF-8' => ["😀😀😀😀\xF0\x9F\x98"],
            'too short' => ['😀😀😀😀'],
            'too long' => ['😀😀😀😀😀😀'],
        ];
    }

    public function test_ignores_global_bcmath_scale(): void
    {
        $previousScale = bcscale(4);

        try {
            $capacity = $this->encoder->getCapacity();
            $encoded = $this->encoder->encodeInt(12345);
            $decoded = $this->encoder->decodeInt('😀😀😱😀📷');
        } finally {
            bcscale($previousScale);
        }

        $this->assertSame('1073741824', $capacity);
        $this->assertSame('😀😀😱😀📷', $encoded);
        $this->assertSame('12345', $decoded);
    }

    public function test_encodes_to_symbols_named_in_plain_words(): void
    {
        $this->assertEquals([
            new Symbol('😀', 'happy'),
            new Symbol('😀', 'happy'),
            new Symbol('😱', 'scared'),
            new Symbol('😀', 'happy'),
            new Symbol('📷', 'camera'),
        ], $this->encoder->encodeToSymbols(12345));
    }

    public function test_gives_every_symbol_a_distinct_name(): void
    {
        $encoder = new Base64EmojiEncoder(1);

        $names = array_map(fn (int $value): string => $encoder->encodeToSymbols($value)[0]->getName(), range(0, 63));

        $this->assertCount(64, array_unique($names));
    }
}
