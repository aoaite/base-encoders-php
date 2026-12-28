<?php

namespace Tests\Unit;

use Aoaite\BaseEncoders\AlphabetEncoder;
use Aoaite\BaseEncoders\Exceptions\CapacityExceededException;
use Aoaite\BaseEncoders\Exceptions\InvalidInputException;
use Aoaite\BaseEncoders\Symbol;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An encoder that lists its symbols and nothing else, as the README shows it.
 */
class AlphabetEncoderTest extends TestCase
{
    public function test_encodes_and_decodes_with_the_listed_symbols(): void
    {
        $encoder = $this->compassEncoder(4);

        $this->assertSame(4, $encoder->getBase());
        $this->assertSame('256', $encoder->getCapacity());
        $this->assertSame('NESW', $encoder->encodeInt(27));
        $this->assertSame('27', $encoder->decodeInt('NESW'));
    }

    public function test_every_number_leads_back(): void
    {
        $encoder = $this->compassEncoder(3);

        for ($number = 0; $number < 64; $number++) {
            $this->assertSame((string) $number, $encoder->decodeInt($encoder->encodeInt($number)));
            $this->assertSame((string) $number, $encoder->decodeSymbols($encoder->encodeToSymbols($number)));
        }
    }

    public function test_names_the_symbols_as_listed(): void
    {
        $this->assertEquals([new Symbol('E', 'east'), new Symbol('W', 'west')], $this->compassEncoder(2)->encodeToSymbols(7));
    }

    public function test_rejects_input_equal_to_capacity(): void
    {
        $this->expectException(CapacityExceededException::class);
        $this->compassEncoder(2)->encodeInt(16);
    }

    #[DataProvider('invalidIntegers')]
    public function test_rejects_strings_that_are_not_whole_numbers(string $input): void
    {
        $this->expectException(InvalidInputException::class);
        $this->expectExceptionMessage('Input is not an integer');
        $this->compassEncoder(2)->encodeInt($input);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidIntegers(): array
    {
        return [
            'empty' => [''],
            'fractional' => ['5.5'],
            'exponent' => ['1e1'],
            'plus sign' => ['+5'],
            'leading space' => [' 5'],
            'trailing newline' => ["5\n"],
            'text' => ['north'],
        ];
    }

    #[DataProvider('invalidEncodings')]
    public function test_names_what_is_wrong_with_a_text(string $input, string $message): void
    {
        $this->expectException(InvalidInputException::class);
        $this->expectExceptionMessage($message);
        $this->compassEncoder(2)->decodeInt($input);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidEncodings(): array
    {
        return [
            'outside the alphabet' => ['NX', 'Input contains invalid characters'],
            'too short' => ['N', 'Input has wrong length'],
            'too long' => ['NES', 'Input has wrong length'],
            'invalid UTF-8' => ["N\xff", 'Input is not valid UTF-8'],
        ];
    }

    private function compassEncoder(int $length): AlphabetEncoder
    {
        return new class($length) extends AlphabetEncoder
        {
            protected function buildAlphabet(): array
            {
                return [
                    new Symbol('N', 'north'),
                    new Symbol('E', 'east'),
                    new Symbol('S', 'south'),
                    new Symbol('W', 'west'),
                ];
            }
        };
    }
}
