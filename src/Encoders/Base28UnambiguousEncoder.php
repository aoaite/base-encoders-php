<?php

namespace Aoaite\BaseEncoders\Encoders;

use Aoaite\BaseEncoders\AlphabetEncoder;
use Aoaite\BaseEncoders\NatoAlphabet;

/**
 * Letters and digits without look-alikes in either case: 0, O, 1, I and L are left out, and so are Z, S and B, which look
 * like the 2, 5 and 8 that are in the alphabet.
 *
 * Encodes in uppercase unless told otherwise and decodes either case. Symbols are named by their NATO spelling.
 */
class Base28UnambiguousEncoder extends AlphabetEncoder
{
    private const characters = '23456789ACDEFGHJKMNPQRTUVWXY';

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
