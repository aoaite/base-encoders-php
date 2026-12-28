<?php

namespace Aoaite\BaseEncoders;

use Aoaite\BaseEncoders\Exceptions\InvalidInputException;
use LogicException;

abstract class FixedLenghtEncoder implements Encoder
{
    public function __construct(protected int $length)
    {
        if ($length < 1) {
            throw new InvalidInputException('Length must be at least 1');
        }
    }

    public function getLength(): int
    {
        return $this->length;
    }

    /**
     * @return numeric-string
     */
    public abstract function getCapacity(): string;

    /**
     * Encodes into one symbol per position, e.g. to render each symbol separately or spell it out by name.
     *
     * Encoders without named symbols split the encoded string by code point and name each symbol by itself.
     *
     * @return list<Symbol>
     */
    public function encodeToSymbols(string|int $input): array
    {
        $characters = preg_split('//u', $this->encodeInt($input), -1, PREG_SPLIT_NO_EMPTY);

        if ($characters === false) {
            throw new LogicException('The encoder wrote text that is not valid UTF-8');
        }

        return array_map(fn (string $character): Symbol => new Symbol($character, $character), $characters);
    }

    /**
     * @param list<Symbol|string> $symbols
     * @return numeric-string
     */
    public function decodeSymbols(array $symbols): string
    {
        return $this->decodeInt(implode('', $symbols));
    }
}
