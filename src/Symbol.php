<?php

namespace Aoaite\BaseEncoders;

use Stringable;

/**
 * One position of an encoded value: the character it contributes to the encoded string and a human-readable name.
 */
class Symbol implements Stringable
{
    public function __construct(protected string $character, protected string $name) {}

    public function getCharacter(): string
    {
        return $this->character;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function __toString(): string
    {
        return $this->character;
    }
}
