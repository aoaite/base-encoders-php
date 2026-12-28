<?php

namespace Aoaite\BaseEncoders\Encoders;

use Aoaite\BaseEncoders\AlphabetEncoder;
use Aoaite\BaseEncoders\NatoAlphabet;

/**
 * The alphabet of Base28UnambiguousEncoder without A, E and U, so that a text hardly ever spells a word by chance, a rude
 * one included. I and O are left out as look-alikes already; Y is in the alphabet.
 *
 * Encodes in uppercase unless told otherwise and decodes either case. Symbols are named by their NATO spelling.
 */
class Base25NoVowelsEncoder extends AlphabetEncoder
{
    private const characters = '23456789CDFGHJKMNPQRTVWXY';

    public function __construct(int $length, protected bool $uppercase = true)
    {
        parent::__construct($length);
    }

    protected function buildAlphabet(): array
    {
        return NatoAlphabet::symbols($this->uppercase ? self::characters : strtolower(self::characters));
    }

    protected function tokenize(string $input): array
    {
        return parent::tokenize($this->uppercase ? strtoupper($input) : strtolower($input));
    }
}
