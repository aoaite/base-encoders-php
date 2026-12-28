<?php

namespace Aoaite\BaseEncoders;

use Aoaite\BaseEncoders\Exceptions\CapacityExceededException;
use Aoaite\BaseEncoders\Exceptions\InvalidInputException;

/**
 * Positional encoder over a list of symbols: the digit at each position picks a symbol from the alphabet.
 */
abstract class AlphabetEncoder extends FixedLenghtEncoder
{
    /** @var list<Symbol>|null */
    private ?array $alphabet = null;

    /** @var array<string, int>|null */
    private ?array $digitsByCharacter = null;

    /**
     * @return list<Symbol>
     */
    abstract protected function buildAlphabet(): array;

    public function encodeInt(string|int $input): string
    {
        return implode('', $this->encodeToSymbols($input));
    }

    public function encodeToSymbols(string|int $input): array
    {
        $alphabet = $this->alphabet();

        return array_map(fn (int $digit): Symbol => $alphabet[$digit], $this->toDigits($input));
    }

    public function decodeInt(string $input): string
    {
        $characters = $this->tokenize($input);

        if (count($characters) != $this->length) {
            throw new InvalidInputException('Input has wrong length');
        }

        $digits = [];
        foreach ($characters as $character) {
            $digit = $this->digitsByCharacter()[$character] ?? null;

            if ($digit === null) {
                throw new InvalidInputException('Input contains invalid characters');
            }

            $digits[] = $digit;
        }

        return $this->fromDigits($digits);
    }

    public function getBase(): int
    {
        return count($this->alphabet());
    }

    public function getCapacity(): string
    {
        $capacity = '1';
        for ($position = 0; $position < $this->length; $position++) {
            $capacity = bcmul($capacity, (string) $this->radixAt($position), 0);
        }
        return $capacity;
    }

    /**
     * Splits the input into the characters of the alphabet. Override to normalize input before decoding.
     *
     * @return list<string>
     */
    protected function tokenize(string $input): array
    {
        $characters = preg_split('//u', $input, -1, PREG_SPLIT_NO_EMPTY);

        if ($characters === false) {
            throw new InvalidInputException('Input is not valid UTF-8');
        }

        return $characters;
    }

    /**
     * The number of symbols allowed at a position. Override to restrict a position to the start of the alphabet.
     */
    protected function radixAt(int $position): int
    {
        return $this->getBase();
    }

    /**
     * @return list<Symbol>
     */
    protected function alphabet(): array
    {
        return $this->alphabet ??= $this->buildAlphabet();
    }

    /**
     * @return list<int>
     */
    private function toDigits(string|int $input): array
    {
        $input = (string) $input;

        if (!self::isInteger($input)) {
            throw new InvalidInputException('Input is not an integer');
        }

        if (bccomp($input, '0') == -1) {
            throw new InvalidInputException('Input is negative');
        }

        if (bccomp($input, $this->getCapacity()) >= 0) {
            throw new CapacityExceededException('Input is too big');
        }

        $digits = [];
        for ($position = $this->length - 1; $position >= 0; $position--) {
            $radix = (string) $this->radixAt($position);
            $digits[] = intval(bcmod($input, $radix, 0));
            $input = bcdiv($input, $radix, 0);
        }

        return array_reverse($digits);
    }

    /**
     * @param list<int> $digits
     * @return numeric-string
     */
    private function fromDigits(array $digits): string
    {
        $result = '0';
        foreach ($digits as $position => $digit) {
            $radix = $this->radixAt($position);

            if ($digit >= $radix) {
                throw new InvalidInputException('Input contains a character that is not allowed at this position');
            }

            $result = bcadd(bcmul($result, (string) $radix, 0), (string) $digit, 0);
        }
        return $result;
    }

    /**
     * @phpstan-assert-if-true numeric-string $value
     */
    private static function isInteger(string $value): bool
    {
        return preg_match('/\A-?\d+\z/', $value) === 1;
    }

    /**
     * @return array<string, int>
     */
    private function digitsByCharacter(): array
    {
        return $this->digitsByCharacter ??= array_flip(array_map(fn (Symbol $symbol): string => $symbol->getCharacter(), $this->alphabet()));
    }
}
