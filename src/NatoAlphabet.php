<?php

namespace Aoaite\BaseEncoders;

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
     * @return list<Symbol>
     */
    public static function symbols(string $characters): array
    {
        return array_map(fn (string $character): Symbol => new Symbol($character, self::words[strtoupper($character)]), str_split($characters));
    }
}
