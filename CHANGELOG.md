# Changelog

What changes in `aoaite/base-encoders-php` from one version to the next, in the
form of [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); the versions
follow [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

To be released as 1.1.0. `Base26AlphaEncoder` writes the same texts as in 1.0.

### Added

- Six encoders: `Base25NoVowelsEncoder`, `Base28UnambiguousEncoder`,
  `Base31UnambiguousEncoder`, `Base64UrlEncoder`, `Base64EmojiEncoder` and
  `NatoPhoneticEncoder`.
- `encodeToSymbols()` and `decodeSymbols()` on every encoder: the text as a list
  of `Symbol`s, each with its character and a name to say aloud, and back.
- `AlphabetEncoder`, to write an encoder of your own by listing its symbols.
- `NatoAlphabet::symbols()`, which lists letters and digits for such an encoder,
  each named by the word used on the radio.
- A README, the MIT licence file and this changelog.

### Changed

- Requires PHP 8.4 or later. On an older PHP, Composer keeps installing 1.0.
- `getCapacity()`, `decodeInt()` and `decodeSymbols()` are described as returning
  numeric strings, for projects that are analysed with PHPStan.
- An installed package no longer contains the tests.

### Fixed

- `decodeInt()` refuses characters outside the alphabet and texts of the wrong
  length. 1.0 read `aajsed` as a wrong number and ignored what was too long.
- `encodeInt()` refuses a number equal to the capacity. 1.0 wrote a text that was
  one letter too long.
- `encodeInt()` refuses strings that are not whole numbers, such as `'26.9'`. 1.0
  dropped what came after the point.
- A length below 1 is refused when the encoder is made. No number can be written in
  it.
- A scale set with `bcscale()` elsewhere in the application no longer changes the
  results.

## [1.0.0] - 2024-11-16

The first version: `Base26AlphaEncoder`, and `FixedLenghtEncoder` to write
encoders of your own.
