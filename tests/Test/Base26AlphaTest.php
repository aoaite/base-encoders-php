<?php

namespace Tests\Unit;

use Aoaite\BaseEncoders\Encoders\Base26AlphaEncoder;
use Aoaite\BaseEncoders\Exceptions\CapacityExceededException;
use Aoaite\BaseEncoders\Exceptions\InvalidInputException;
use Aoaite\BaseEncoders\Symbol;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class Base26AlphaTest extends TestCase
{
    protected Base26AlphaEncoder $encoder;

    protected function setUp(): void
    {
        $this->encoder = new Base26AlphaEncoder(6);
    }

    public function test_length(): void
    {
        $this->assertEquals(strlen($this->encoder->encodeInt(0)), 6);
    }

    public function test_encoder(): void
    {
        $this->assertTrue($this->encoder->encodeInt(0) == 'AAAAAA');
        $this->assertTrue($this->encoder->encodeInt(1) == 'AAAAAB');
        $this->assertTrue($this->encoder->encodeInt(2) == 'AAAAAC');
        $this->assertTrue($this->encoder->encodeInt(3) == 'AAAAAD');
        $this->assertTrue($this->encoder->encodeInt(170459) == 'AAJSED');
        $this->assertTrue($this->encoder->encodeInt(170460) == 'AAJSEE');
    }

    public function test_uses_26_distinct_capital_letters(): void
    {
        $encoder = new Base26AlphaEncoder(1);

        $symbols = array_map(fn (int $value): string => $encoder->encodeInt($value), range(0, 25));

        $this->assertCount(26, array_unique($symbols));
        $this->assertDoesNotMatchRegularExpression('/[^A-Z]/', implode('', $symbols));
    }

    public function test_negative_input_exception(): void
    {
        $this->expectException(InvalidInputException::class);
        $this->encoder->encodeInt(-99);
    }

    public function test_big_input_exception(): void
    {
        $this->expectException(CapacityExceededException::class);
        $this->encoder->encodeInt("750913540641059743650197535239");
    }

    public function test_encodes_largest_value_as_all_z(): void
    {
        $this->assertSame('ZZZZZZ', $this->encoder->encodeInt('308915775'));
    }

    public function test_rejects_input_equal_to_capacity(): void
    {
        $this->expectException(CapacityExceededException::class);
        $this->encoder->encodeInt('308915776');
    }

    public function test_rejects_fractional_input(): void
    {
        $this->expectException(InvalidInputException::class);
        $this->encoder->encodeInt('26.9');
    }

    public function test_decodes_known_values(): void
    {
        $this->assertSame('0', $this->encoder->decodeInt('AAAAAA'));
        $this->assertSame('170459', $this->encoder->decodeInt('AAJSED'));
        $this->assertSame('308915775', $this->encoder->decodeInt('ZZZZZZ'));
    }

    #[DataProvider('invalidEncodings')]
    public function test_decoder_rejects_invalid_input(string $input): void
    {
        $this->expectException(InvalidInputException::class);
        $this->encoder->decodeInt($input);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidEncodings(): array
    {
        return [
            'lowercase' => ['aajsed'],
            'symbol after Z' => ['AAAAA['],
            'symbol before A' => ['AAAAA@'],
            'multibyte symbol of matching byte length' => ['AAAAÄ'],
            'too short' => ['AAAAA'],
            'too long' => ['AAAAAAA'],
        ];
    }

    public function test_ignores_global_bcmath_scale(): void
    {
        $previousScale = bcscale(4);

        try {
            $capacity = $this->encoder->getCapacity();
            $encoded = $this->encoder->encodeInt(170459);
            $decoded = $this->encoder->decodeInt('AAJSED');
        } finally {
            bcscale($previousScale);
        }

        $this->assertSame('308915776', $capacity);
        $this->assertSame('AAJSED', $encoded);
        $this->assertSame('170459', $decoded);
    }

    public function test_encodes_to_symbols_named_by_nato_spelling(): void
    {
        $this->assertEquals([
            new Symbol('A', 'Alfa'),
            new Symbol('A', 'Alfa'),
            new Symbol('J', 'Juliett'),
            new Symbol('S', 'Sierra'),
            new Symbol('E', 'Echo'),
            new Symbol('D', 'Delta'),
        ], $this->encoder->encodeToSymbols(170459));
    }
}
