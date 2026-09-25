<?php

namespace Aoaite\BaseEncoders\Encoders;

use Aoaite\BaseEncoders\AlphabetEncoder;
use Aoaite\BaseEncoders\Symbol;

/**
 * Case-sensitive digits from the RFC 4648 base64url alphabet, safe unencoded in URL paths and query strings.
 *
 * By default the last character is a letter or digit, because link detection (e.g. GitHub Markdown)
 * drops a trailing "_" from pasted URLs. That position then has 62 symbols instead of 64.
 */
class Base64UrlEncoder extends AlphabetEncoder
{
    private const alphanumericBase = 62;
    private const characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';

    public function __construct(int $length, protected bool $alphanumericEnd = true)
    {
        parent::__construct($length);
    }

    protected function buildAlphabet(): array
    {
        return array_map(fn (string $character): Symbol => new Symbol($character, $character), str_split(self::characters));
    }

    protected function radixAt(int $position): int
    {
        return $this->alphanumericEnd && $position == $this->length - 1 ? self::alphanumericBase : parent::radixAt($position);
    }
}
