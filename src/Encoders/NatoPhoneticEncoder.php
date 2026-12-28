<?php

namespace Aoaite\BaseEncoders\Encoders;

use Aoaite\BaseEncoders\AlphabetEncoder;
use Aoaite\BaseEncoders\Exceptions\InvalidInputException;
use Aoaite\BaseEncoders\NatoAlphabet;
use Aoaite\BaseEncoders\Symbol;

/**
 * Digits and letters (base 36) spelled out with the NATO/ICAO alphabet, e.g. "Zero Nine India X-ray".
 *
 * Decoding accepts the words in any case with any separator, common variants (Alpha, Juliet, Xray,
 * Whisky, and the radio digits Tree, Fower, Fife, Niner), single characters, or the characters alone ("09IX").
 */
class NatoPhoneticEncoder extends AlphabetEncoder
{
    private const characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    private const variants = [
        'ALPHA' => 'A', 'JULIET' => 'J', 'WHISKY' => 'W',
        'TREE' => '3', 'FOWER' => '4', 'FIFE' => '5', 'NINER' => '9',
    ];

    public function __construct(int $length, protected string $separator = ' ')
    {
        parent::__construct($length);

        if (preg_match('/\A[^0-9A-Za-z]+\z/', $separator) !== 1) {
            throw new InvalidInputException('Separator must not be empty or contain letters or digits');
        }
    }

    public function encodeInt(string|int $input): string
    {
        return implode($this->separator, array_map(fn (Symbol $symbol): string => $symbol->getName(), $this->encodeToSymbols($input)));
    }

    protected function buildAlphabet(): array
    {
        return NatoAlphabet::symbols(self::characters);
    }

    protected function tokenize(string $input): array
    {
        $input = strtoupper(trim($input));

        if (strlen($input) == $this->length && preg_match('/\A[0-9A-Z]+\z/', $input) === 1) {
            return str_split($input);
        }

        $charactersByWord = self::variants;
        foreach ($this->alphabet() as $symbol) {
            $charactersByWord[str_replace('-', '', strtoupper($symbol->getName()))] = $symbol->getCharacter();
        }

        $words = preg_split('/[^0-9A-Z]+/', str_replace('X-RAY', 'XRAY', $input), -1, PREG_SPLIT_NO_EMPTY);

        if ($words === false) {
            throw new InvalidInputException('Input cannot be split into words');
        }

        return array_map(fn (string $word): string => $charactersByWord[$word] ?? $word, $words);
    }
}
