<?php

namespace AlwaysOpen\ReportEngine\Tests\Unit;

use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\DateTime;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\Decimal;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\Dollar;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\Integer;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\NullableDecimal;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\NullableInteger;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\Number;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\Percentage;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\Text;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\Url;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\YesNo;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\YesNoShort;
use AlwaysOpen\ReportEngine\Tests\TestCase;
use Locale;
use PHPUnit\Framework\Attributes\DataProvider;

class DataTypeTest extends TestCase
{
    public function testDateTime(): void
    {
        $type = new DateTime();

        $this->assertMatchesRegularExpression('/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $type->format(now()));

        $type = new DateTime('Y/m/d');
        $this->assertMatchesRegularExpression('/\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $type->format(now()));
    }

    public function testDecimal(): void
    {
        $type = new Decimal();
        $this->assertEquals(9.99, $type->format('9.991'));
        $this->assertEquals(1.23, $type->format('1.234'));
        $this->assertEquals(1.23, $type->format(1.2345));
        $this->assertEquals(1.20, $type->format('1.20'));
        $type = new Decimal(5);
        $this->assertEquals(1.23456, $type->format('1.23456'));
    }

    /**
     * @dataProvider dollarValues
     */
    #[DataProvider('dollarValues')]
    public function testDollar(string|float $value, string $formatted): void
    {
        $locale = Locale::getDefault();
        Locale::setDefault('en_US');

        try {
            $this->assertSame($formatted, (new Dollar())->format($value));
        } finally {
            Locale::setDefault($locale);
        }
    }

    public static function dollarValues(): array
    {
        return [
            'positive' => ['127.7', "$\u{00A0}127.70"],
            'float amount' => [123.456, "$\u{00A0}123.46"],
            'negative' => ['-127.7', "-$\u{00A0}127.70"],
            'zero' => ['0', "$\u{00A0}0.00"],
            'large' => ['1234567.891', "$\u{00A0}1234567.89"],
            'large amount with cents' => ['123456789012345.67', "$\u{00A0}123456789012345.67"],
            'positive half cent' => ['1.235', "$\u{00A0}1.23"],
            'negative half cent' => ['-1.235', "-$\u{00A0}1.23"],
            'above half cent' => ['1.236', "$\u{00A0}1.24"],
        ];
    }

    public function testInteger(): void
    {
        $type = new Integer();
        $this->assertEquals(9, $type->format('9.99'));
        $this->assertEquals(1, $type->format('1.23'));
        $this->assertEquals(1234567, $type->format('1234567.7'));
        $this->assertEquals(0, $type->format(null));
    }

    public function testNullableInteger(): void
    {
        $type = new NullableInteger(null);
        $this->assertEquals(9, $type->format('9.99'));
        $this->assertEquals(1, $type->format('1.23'));
        $this->assertEquals(1234567, $type->format('1234567.7'));
        $this->assertEquals('--', $type->format(null));
        $type = new NullableInteger('N/A');
        $this->assertEquals('--', $type->format('N/A'));
    }

    public function testNullableDecimal(): void
    {
        $type = new NullableDecimal(null);
        $this->assertEquals(9.99, $type->format('9.99'));
        $this->assertEquals(1.23, $type->format('1.23'));
        $this->assertEquals(1234567.70, $type->format('1234567.7'));
        $this->assertEquals('--', $type->format(null));
        $type = new NullableInteger('N/A');
        $this->assertEquals('--', $type->format('N/A'));
    }

    public function testNumber(): void
    {
        $type = new Number();
        $this->assertEquals('9.99', $type->format(9.99));
        $this->assertEquals('12345', $type->format('12345'));

        $type->enableSeparator();
        $this->assertEquals('12,345', $type->format('12345'));
        $type->setSeparator('*');
        $this->assertEquals('12*345', $type->format('12345'));
        $this->assertEquals('12*346', $type->format('12345.99'));
        $type->setSeparator('.');
        $this->assertEquals('12.346', $type->format('12345.99'));
    }

    public function testPercentage(): void
    {
        $type = new Percentage();
        $this->assertEquals('9.9%', $type->format('9.913'));
        $this->assertEquals('100.0%', $type->format('100.03'));
        $this->assertEquals('-10.0%', $type->format('-10'));
    }

    public function testText(): void
    {
        $type = new Text();
        $this->assertEquals('9.913', $type->format(9.913));
        $this->assertEquals('', $type->format(''));
        $this->assertEquals('', $type->format(null));
    }

    public function testUrl(): void
    {
        $type = new Url();
        $this->assertEquals(env('APP_URL', 'http://localhost') . '/google.com', $type->format('google.com'));
        $this->assertEquals('http://google.com', $type->format('http://google.com'));
    }

    public function testYesNo(): void
    {
        $type = new YesNo();
        $this->assertEquals('Yes', $type->format(1));
        $this->assertEquals('Yes', $type->format(true));
        $this->assertEquals('Yes', $type->format(['found']));
        $this->assertEquals('No', $type->format([]));
        $this->assertEquals('No', $type->format(false));
        $this->assertEquals('No', $type->format(0));
    }

    public function testYesNoShort(): void
    {
        $type = new YesNoShort();
        $this->assertEquals('Y', $type->format(1));
        $this->assertEquals('Y', $type->format(true));
        $this->assertEquals('Y', $type->format(['found']));
        $this->assertEquals('N', $type->format([]));
        $this->assertEquals('N', $type->format(false));
        $this->assertEquals('N', $type->format(0));
    }

    public function testCustomClosure(): void
    {
        $type = new Text();
        $closure = function ($value) {
            return strtoupper($value);
        };
        $type->setFormatFunction($closure);

        $this->assertEquals('HELLO', $type->format('HeLlO'));

        $closure = function ($value) {
            return trim(strtolower($value));
        };
        $type->setFormatFunction($closure);

        $this->assertEquals('testing', $type->format('   testINg  '));
    }
}
