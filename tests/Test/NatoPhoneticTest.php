<?php

namespace Tests\Unit;

use Aoaite\BaseEncoders\Encoders\NatoPhoneticEncoder;
use Aoaite\BaseEncoders\Exceptions\CapacityExceededException;
use Aoaite\BaseEncoders\Exceptions\InvalidInputException;
use Aoaite\BaseEncoders\Symbol;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NatoPhoneticTest extends TestCase
{
    protected NatoPhoneticEncoder $encoder;

    protected function setUp(): void
    {
        $this->encoder = new NatoPhoneticEncoder(4);
    }

    public function test_encodes_known_values_as_spelled_words(): void
    {
        $this->assertSame('Zero Zero Zero Zero', $this->encoder->encodeInt(0));
        $this->assertSame('Zero Nine India X-ray', $this->encoder->encodeInt(12345));
        $this->assertSame('Juliett Alfa Zero Zero', $this->encoder->encodeInt(899424));
        $this->assertSame('Zulu Zulu Zulu Zulu', $this->encoder->encodeInt(1679615));
    }

    public function test_uses_36_distinct_characters_and_words(): void
    {
        $encoder = new NatoPhoneticEncoder(1);

        $symbols = array_map(fn (int $value): Symbol => $encoder->encodeToSymbols($value)[0], range(0, 35));

        $this->assertCount(36, array_unique(array_map(fn (Symbol $symbol): string => $symbol->getCharacter(), $symbols)));
        $this->assertCount(36, array_unique(array_map(fn (Symbol $symbol): string => $symbol->getName(), $symbols)));
    }

    public function test_joins_words_with_a_custom_separator(): void
    {
        $encoder = new NatoPhoneticEncoder(4, separator: '-');

        $this->assertSame('Zero-Nine-India-X-ray', $encoder->encodeInt(12345));
    }

    public function test_encodes_to_symbols_pairing_each_character_with_its_word(): void
    {
        $symbols = $this->encoder->encodeToSymbols(12345);

        $this->assertEquals([
            new Symbol('0', 'Zero'),
            new Symbol('9', 'Nine'),
            new Symbol('I', 'India'),
            new Symbol('X', 'X-ray'),
        ], $symbols);
        $this->assertSame('09IX', implode('', $symbols));
    }

    #[DataProvider('spellings')]
    public function test_decodes_spellings(string $spelling, string $expected): void
    {
        $this->assertSame($expected, $this->encoder->decodeInt($spelling));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function spellings(): array
    {
        return [
            'as encoded' => ['Zero Nine India X-ray', '12345'],
            'lowercase' => ['zero nine india x-ray', '12345'],
            'dash separator' => ['Zero-Nine-India-X-ray', '12345'],
            'mixed separators and padding' => [' ZERO, nine / India.Xray ', '12345'],
            'radio pronunciations' => ['Zero Niner India Xray', '12345'],
            'more radio pronunciations and Whisky' => ['Whisky Tree Fower Fife', '1497029'],
            'common spellings' => ['Juliet Alpha Zero Zero', '899424'],
            'single characters' => ['J A 0 0', '899424'],
            'characters only' => ['ja00', '899424'],
            'characters only, padded' => [' ja00 ', '899424'],
        ];
    }

    #[DataProvider('invalidSpellings')]
    public function test_decoder_rejects_invalid_input(string $input): void
    {
        $this->expectException(InvalidInputException::class);
        $this->encoder->decodeInt($input);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidSpellings(): array
    {
        return [
            'unknown word' => ['Zero Nine India Yellow'],
            'too few words' => ['Zero Nine India'],
            'too many words' => ['Zero Nine India X-ray Alfa'],
            'too many characters' => ['09IXA'],
            'invalid character' => ['09I!'],
        ];
    }

    #[DataProvider('undecodableSeparators')]
    public function test_rejects_separators_that_would_make_the_words_undecodable(string $separator): void
    {
        $this->expectException(InvalidInputException::class);
        new NatoPhoneticEncoder(4, separator: $separator);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function undecodableSeparators(): array
    {
        return [
            'empty' => [''],
            'letters' => ['and'],
            'digit' => ['0'],
        ];
    }

    public function test_rejects_input_equal_to_capacity(): void
    {
        $this->expectException(CapacityExceededException::class);
        $this->encoder->encodeInt(1679616);
    }
}
