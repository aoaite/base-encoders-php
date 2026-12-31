<?php

namespace Aoaite\BaseEncoders;

use Aoaite\BaseEncoders\Exceptions\InvalidInputException;

/**
 * Names letters and digits by their NATO/ICAO spelling.
 */
class NatoAlphabet
{
    private const words = [
        '0' => 'Zero', '1' => 'One', '2' => 'Two', '3' => 'Three', '4' => 'Four',
        '5' => 'Five', '6' => 'Six', '7' => 'Seven', '8' => 'Eight', '9' => 'Nine',
        'A' => 'Alfa', 'B' => 'Bravo', 'C' => 'Charlie', 'D' => 'Delta', 'E' => 'Echo',
        'F' => 'Foxtrot', 'G' => 'Golf', 'H' => 'Hotel', 'I' => 'India', 'J' => 'Juliett',
        'K' => 'Kilo', 'L' => 'Lima', 'M' => 'Mike', 'N' => 'November', 'O' => 'Oscar',
        'P' => 'Papa', 'Q' => 'Quebec', 'R' => 'Romeo', 'S' => 'Sierra', 'T' => 'Tango',
        'U' => 'Uniform', 'V' => 'Victor', 'W' => 'Whiskey', 'X' => 'X-ray', 'Y' => 'Yankee',
        'Z' => 'Zulu',
    ];

    /**
     * One symbol for each character, named by its word. A letter keeps the case it is given in.
     *
     * @return list<Symbol>
     *
     * @throws InvalidInputException when a character is neither a letter from A to Z nor a digit
     */
    public static function symbols(string $characters): array
    {
        $symbols = [];
        foreach (str_split($characters) as $character) {
            $word = self::words[strtoupper($character)] ?? null;

            if ($word === null) {
                throw new InvalidInputException('A character has no NATO word');
            }

            $symbols[] = new Symbol($character, $word);
        }

        return $symbols;
    }
}
