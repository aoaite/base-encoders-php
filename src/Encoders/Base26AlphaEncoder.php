<?php

namespace Aoaite\BaseEncoders\Encoders;

use Aoaite\BaseEncoders\AlphabetEncoder;
use Aoaite\BaseEncoders\NatoAlphabet;

/**
 * Uppercase letters A–Z, named by their NATO spelling.
 */
class Base26AlphaEncoder extends AlphabetEncoder
{
    protected function buildAlphabet(): array
    {
        return NatoAlphabet::symbols('ABCDEFGHIJKLMNOPQRSTUVWXYZ');
    }
}
