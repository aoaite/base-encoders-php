<?php

namespace Aoaite\BaseEncoders;

abstract class FixedLenghtEncoder implements Encoder
{
    public function __construct(protected int $length) {}

    public function getLength(): int
    {
        return $this->length;
    }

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

        return array_map(fn (string $character): Symbol => new Symbol($character, $character), $characters);
    }

    /**
     * @param list<Symbol|string> $symbols
     */
    public function decodeSymbols(array $symbols): string
    {
        return $this->decodeInt(implode('', $symbols));
    }
}
