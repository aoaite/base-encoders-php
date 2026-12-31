# Base Encoders for PHP

This library writes a whole number, such as the id of a record in your
database, as a short text of a fixed length, and reads the number back from
it:

| Encoder | 12345 becomes |
|---|---|
| Letters and digits without look-alikes | `222JQW` |
| The words used on the radio | `Zero Nine India X-ray` |
| Emoji | 😀😀😱😀📷 |

It is for numbers that people pass on to each other. A long number is easy to
misread, to mishear and to mistype: is that an `O` or a `0`, "fifteen" or
"fifty"? Each encoder here has an alphabet made for one way of passing a number
on: reading it from a screen, saying it on the phone, or putting it into a web
address. All of them are used the same way, and you can add your own in a few
lines.

**An encoded number is not a secret.** Anyone can decode it, and numbers that
follow each other give texts that follow each other (`222JQW`, `222JQX`). If
your codes should not look like a count, use
[BunnyHash](https://github.com/aoaite/bunny-hash-php), which mixes the numbers
first and uses these encoders to write them.

## Install

You need PHP 8.4 or later with the `bcmath` extension.

```bash
composer require aoaite/base-encoders-php
```

## Use

```php
use Aoaite\BaseEncoders\Encoders\Base28UnambiguousEncoder;

$encoder = new Base28UnambiguousEncoder(6); // texts of 6 characters

$encoder->encodeInt(12345);    // '222JQW'
$encoder->decodeInt('222JQW'); // '12345'
```

`decodeInt()` returns the number as a string, because a long text can hold a
number larger than PHP's integers. For the same reason, `encodeInt()` takes an
integer or a string of digits. Never give it a float: PHP itself cuts `5.5` to 5
before the encoder sees it, with no more than a deprecation notice, and you get
the text of 5.

### How many numbers fit

The length you choose decides how many numbers fit. `getCapacity()` tells you:
the numbers from 0 up to one less than the capacity can be encoded.

```php
$encoder->getCapacity(); // '481890304'
```

Choose the length before you give out the first text: a longer one later
writes the same number differently, and texts of the old length are refused.

### The encoders

All are in the namespace `Aoaite\BaseEncoders\Encoders`.

| Class | Alphabet | Numbers in 6 symbols | Good for |
|---|---|---|---|
| `Base25NoVowelsEncoder` | that of `Base28UnambiguousEncoder` without A, E and U | 244,140,625 | reading, typing and web addresses, with hardly a word by chance |
| `Base26AlphaEncoder` | `A` to `Z`, capitals only | 308,915,776 | texts of letters alone |
| `Base28UnambiguousEncoder` | digits and letters without 0, 1, B, I, L, O, S and Z | 481,890,304 | reading, typing and web addresses |
| `Base31UnambiguousEncoder` | digits and small letters without 0, 1, i, l and o | 887,503,681 | web addresses, with room for more numbers |
| `Base64UrlEncoder` | `A-Z`, `a-z`, `0-9`, `-` and `_` | 66,571,993,088 | the shortest web addresses, to be clicked or copied |
| `Base64EmojiEncoder` | 64 emoji that are hard to confuse | 68,719,476,736 | comparing two codes at a glance |
| `NatoPhoneticEncoder` | digits and letters, as the words used on the radio | 2,176,782,336 | the phone |

Some of them do more:

- **`Base28UnambiguousEncoder`** and **`Base25NoVowelsEncoder`** read capitals
  and small letters alike. They write capitals;
  `new Base28UnambiguousEncoder(6, uppercase: false)` writes small letters.
- **`Base64UrlEncoder`** never ends in `-` or `_`, because some programs leave
  a last `_` out when they turn an address into a link. So the last place has
  62 symbols rather than 64. `alphanumericEnd: false` turns that off, and
  changes the text of every number above 61.
- **`NatoPhoneticEncoder`** reads the words in any case, with any separator and
  in their common spellings ("Alpha", "Juliet", "Niner"), and the bare
  characters too (`09IX`). `separator: '-'` changes what it writes between the
  words.
- **`Base64EmojiEncoder`** ignores the invisible characters that some keyboards
  add to an emoji.

The others read only what they write: `Base26AlphaEncoder` refuses small
letters, for example.

**A text can spell a word by chance, a rude one included.** Any one word of four
letters turns up in about one of 205,000 texts of 6 symbols of
`Base28UnambiguousEncoder`, if its letters are in the alphabet; one of three
letters in about one of 5,500. `Base25NoVowelsEncoder` has no vowel but Y, so
hardly any word can be written with it. Abbreviations still can.

### One symbol at a time

`encodeToSymbols()` gives you a list instead of one text. Each symbol knows its
character and a name to say aloud, so a page can show them in boxes or spell
them out:

```php
foreach ($encoder->encodeToSymbols(12345) as $symbol) {
    echo $symbol->getCharacter(), ' ', $symbol->getName(), "\n";
}

// 2 Two
// 2 Two
// 2 Two
// J Juliett
// Q Quebec
// W Whiskey
```

`decodeSymbols()` takes such a list, or a list of plain characters, and returns
the number.

### What is refused

Both exceptions are in the namespace `Aoaite\BaseEncoders\Exceptions`.

| Exception | When |
|---|---|
| `InvalidInputException` | the number is negative, or a string that is not a whole number; the text has the wrong length or a character outside the alphabet; the encoder is made with a length below 1 |
| `CapacityExceededException` | the number is too large for the length |

A mistyped text is only noticed when it can't be a text of this encoder at all.
`222JQX` instead of `222JQW` is simply another number. There is no check digit.

A text is split into its symbols before they are counted. One of several million
characters, which a form can send, may use up PHP's memory before it is refused,
so check the length of what a form sends before you decode it.

## Write your own encoder

Extend `AlphabetEncoder` and list your symbols in order, the one for 0 first.
Each has its character and its name:

```php
use Aoaite\BaseEncoders\AlphabetEncoder;
use Aoaite\BaseEncoders\Symbol;

class CompassEncoder extends AlphabetEncoder
{
    protected function buildAlphabet(): array
    {
        return [
            new Symbol('N', 'north'),
            new Symbol('E', 'east'),
            new Symbol('S', 'south'),
            new Symbol('W', 'west'),
        ];
    }
}

$compass = new CompassEncoder(4);

$compass->encodeInt(27);     // 'NESW'
$compass->decodeInt('NESW'); // '27'
```

Every symbol needs a character of its own, and that character must be a single
Unicode code point, as texts are split at each one. **Neither is checked:** with
a character listed twice, a text can lead back to another number. Test your
alphabet once, as the tests of this package do for theirs.

If your symbols are letters and digits, `NatoAlphabet::symbols()` lists them for
you, each named by the word used on the radio:

```php
use Aoaite\BaseEncoders\AlphabetEncoder;
use Aoaite\BaseEncoders\NatoAlphabet;

class HexEncoder extends AlphabetEncoder
{
    protected function buildAlphabet(): array
    {
        return NatoAlphabet::symbols('0123456789ABCDEF');
    }
}

$hex = new HexEncoder(4);

$hex->encodeInt(48879); // 'BEEF'

// encodeToSymbols(48879) names them Bravo, Echo, Echo, Foxtrot
```

It knows the letters A to Z, as capitals or small letters, and the digits 0 to 9.
Any other character is refused with an `InvalidInputException`. The alphabet is
built when the encoder is first used, so you see that with the first number you
encode, not when you make the encoder.

To accept more than you write, such as small letters, override `tokenize()`;
`Base28UnambiguousEncoder` does it in one line.

Once texts are in use, don't add, remove or reorder symbols: every text already
given out would then mean another number.

For an encoder that doesn't work with an alphabet, extend `FixedLenghtEncoder`
instead. Its name is misspelled, and stays so in 1.x because projects use it.

## Coming from 1.0

`Base26AlphaEncoder` writes the same texts as before, and encoders you wrote
for 1.0 keep working. It now refuses what it used to misread: small letters,
texts of the wrong length, and strings that are not whole numbers. The
[changelog](CHANGELOG.md) lists every change.

## Licence

[MIT](LICENSE)
