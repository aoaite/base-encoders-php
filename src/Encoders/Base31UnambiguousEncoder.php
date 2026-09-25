<?php

namespace Aoaite\BaseEncoders\Encoders;

use Aoaite\BaseEncoders\AlphabetEncoder;
use Aoaite\BaseEncoders\NatoAlphabet;

/**
 * Lowercase letters and digits without look-alikes: 0/o and 1/l/i are left out. Symbols are named by their NATO spelling.
 */
class Base31UnambiguousEncoder extends AlphabetEncoder
{
    protected function buildAlphabet(): array
    {
        return NatoAlphabet::symbols('23456789abcdefghjkmnpqrstuvwxyz');
    }
}
