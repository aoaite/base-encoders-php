<?php

namespace Tests\Unit;

use Aoaite\BaseEncoders\AlphabetEncoder;
use Aoaite\BaseEncoders\Exceptions\InvalidInputException;
use Aoaite\BaseEncoders\NatoAlphabet;
use Aoaite\BaseEncoders\Symbol;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NatoAlphabetTest extends TestCase
{
    public function test_names_letters_and_digits_by_their_words(): void
    {
        $this->assertEquals([new Symbol('A', 'Alfa'), new Symbol('7', 'Seven')], NatoAlphabet::symbols('A7'));
    }

    public function test_keeps_a_small_letter_as_it_is_given(): void
    {
        $this->assertEquals([new Symbol('x', 'X-ray')], NatoAlphabet::symbols('x'));
    }

    public function test_gives_no_symbols_for_no_characters(): void
    {
        $this->assertSame([], NatoAlphabet::symbols(''));
    }

    #[DataProvider('charactersWithoutAWord')]
    public function test_refuses_a_character_it_has_no_word_for(string $characters): void
    {
        $this->expectException(InvalidInputException::class);
        $this->expectExceptionMessage('A character has no NATO word');
        NatoAlphabet::symbols($characters);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function charactersWithoutAWord(): array
    {
        return [
            'a dash' => ['-'],
            'a space' => [' '],
            'a letter with an accent' => ['Ä'],
            'among letters that have one' => ['AB-'],
        ];
    }

    /**
     * The encoder of the README.
     */
    public function test_lists_the_symbols_of_an_encoder(): void
    {
        $hex = new class(4) extends AlphabetEncoder
        {
            protected function buildAlphabet(): array
            {
                return NatoAlphabet::symbols('0123456789ABCDEF');
            }
        };

        $this->assertSame('BEEF', $hex->encodeInt(48879));
        $this->assertSame('48879', $hex->decodeInt('BEEF'));
        $this->assertSame(
            ['Bravo', 'Echo', 'Echo', 'Foxtrot'],
            array_map(fn (Symbol $symbol): string => $symbol->getName(), $hex->encodeToSymbols(48879)),
        );
    }
}
