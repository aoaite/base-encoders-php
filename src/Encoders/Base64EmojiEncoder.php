<?php

namespace Aoaite\BaseEncoders\Encoders;

use Aoaite\BaseEncoders\AlphabetEncoder;
use Aoaite\BaseEncoders\Symbol;

/**
 * Emoji that are recognizable across languages and hard to confuse with each other, named in plain words.
 *
 * Left out: look-alikes (one face per emotion), flags, people and gestures, religious, political
 * and national symbols, and anything commonly used as an insult or stereotype. Every symbol is a
 * single code point that renders as emoji without a variation selector (Unicode 10.0 or older).
 * Decoding ignores variation selectors, which some keyboards and platforms add when copying.
 */
class Base64EmojiEncoder extends AlphabetEncoder
{
    private const names = [
        '😀' => 'happy', '😢' => 'sad', '😡' => 'angry', '😱' => 'scared',
        '😴' => 'sleeping', '😎' => 'cool', '😍' => 'in love', '🤔' => 'thinking',
        '🐱' => 'cat', '🦁' => 'lion', '🐻' => 'bear', '🐼' => 'panda', '🐨' => 'koala', '🦊' => 'fox',
        '🐰' => 'rabbit', '🐌' => 'snail', '🦒' => 'giraffe', '🦓' => 'zebra', '🐘' => 'elephant', '🐢' => 'turtle',
        '🐙' => 'octopus', '🦀' => 'crab', '🐝' => 'bee', '🦋' => 'butterfly', '🐧' => 'penguin', '🐳' => 'whale',
        '🍎' => 'apple', '🍊' => 'orange', '🍋' => 'lemon', '🍇' => 'grapes', '🍓' => 'strawberry',
        '🍍' => 'pineapple', '🥕' => 'carrot', '🌽' => 'corn', '🍟' => 'fries', '🍕' => 'pizza',
        '🍔' => 'burger', '🍩' => 'donut', '🎂' => 'cake', '🍦' => 'ice cream',
        '⭐' => 'star', '🔥' => 'fire', '💧' => 'drop', '⛄' => 'snowman',
        '☔' => 'umbrella', '🌵' => 'cactus', '🌳' => 'tree', '🌷' => 'tulip',
        '🤖' => 'robot', '🚗' => 'car', '🚲' => 'bicycle', '🚀' => 'rocket', '🚁' => 'helicopter', '⛵' => 'sailboat',
        '🚂' => 'train', '⚽' => 'ball', '🎸' => 'guitar', '📷' => 'camera', '🎁' => 'gift', '🔑' => 'key',
        '⏰' => 'alarm clock', '💡' => 'light bulb', '🏠' => 'house', '📚' => 'books',
    ];

    protected function buildAlphabet(): array
    {
        return array_map(fn (string $emoji, string $name): Symbol => new Symbol($emoji, $name), array_keys(self::names), self::names);
    }

    protected function tokenize(string $input): array
    {
        return parent::tokenize(str_replace(["\u{FE0E}", "\u{FE0F}"], '', $input));
    }
}
