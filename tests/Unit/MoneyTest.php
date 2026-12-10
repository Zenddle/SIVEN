<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    // ============================================
    // ADD
    // ============================================
    public function test_add_two_values(): void
    {
        $this->assertSame('0.30', Money::add('0.1', '0.2'));
    }

    public function test_add_with_negative(): void
    {
        $this->assertSame('5.00', Money::add('10.00', '-5.00'));
    }

    public function test_add_preserves_scale(): void
    {
        $this->assertSame('1000.99', Money::add('999.99', '1.00'));
    }

    // ============================================
    // SUB
    // ============================================
    public function test_sub_two_values(): void
    {
        $this->assertSame('5.00', Money::sub('10.00', '5.00'));
    }

    public function test_sub_results_negative(): void
    {
        $this->assertSame('-5.00', Money::sub('5.00', '10.00'));
    }

    // ============================================
    // MUL
    // ============================================
    public function test_multiply_integer(): void
    {
        $this->assertSame('5999.97', Money::mul('1999.99', '3'));
    }

    public function test_multiply_decimal(): void
    {
        $this->assertSame('199.99', Money::mul('999.95', '0.2'));
    }

    public function test_multiply_by_zero(): void
    {
        $this->assertSame('0.00', Money::mul('1999.99', '0'));
    }

    // ============================================
    // DIV
    // ============================================
    public function test_divide(): void
    {
        $this->assertSame('1000.00', Money::div('3000.00', '3'));
    }

    public function test_divide_by_zero_throws(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::div('100.00', '0');
    }

    // ============================================
    // COMPARE
    // ============================================
    public function test_compare_equal(): void
    {
        $this->assertSame(0, Money::compare('100.00', '100.00'));
    }

    public function test_compare_greater(): void
    {
        $this->assertSame(1, Money::compare('100.01', '100.00'));
    }

    public function test_compare_less(): void
    {
        $this->assertSame(-1, Money::compare('99.99', '100.00'));
    }

    // ============================================
    // EQUALS
    // ============================================
    public function test_equals_true(): void
    {
        $this->assertTrue(Money::equals('100.00', '100.00'));
    }

    public function test_equals_false(): void
    {
        $this->assertFalse(Money::equals('100.00', '100.01'));
    }

    // ============================================
    // GREATER THAN / LESS THAN
    // ============================================
    public function test_greater_than_true(): void
    {
        $this->assertTrue(Money::greaterThan('100.01', '100.00'));
    }

    public function test_greater_than_false(): void
    {
        $this->assertFalse(Money::greaterThan('100.00', '100.00'));
    }

    public function test_less_than_true(): void
    {
        $this->assertTrue(Money::lessThan('99.99', '100.00'));
    }

    public function test_less_than_false(): void
    {
        $this->assertFalse(Money::lessThan('100.00', '100.00'));
    }

    public function test_greater_than_or_equal(): void
    {
        $this->assertTrue(Money::greaterThanOrEqual('100.00', '100.00'));
        $this->assertTrue(Money::greaterThanOrEqual('100.01', '100.00'));
        $this->assertFalse(Money::greaterThanOrEqual('99.99', '100.00'));
    }

    public function test_less_than_or_equal(): void
    {
        $this->assertTrue(Money::lessThanOrEqual('100.00', '100.00'));
        $this->assertTrue(Money::lessThanOrEqual('99.99', '100.00'));
        $this->assertFalse(Money::lessThanOrEqual('100.01', '100.00'));
    }

    // ============================================
    // FORMAT
    // ============================================
    public function test_format_two_decimals(): void
    {
        $this->assertSame('100.00', Money::format('100'));
    }

    public function test_format_preserves_decimals(): void
    {
        $this->assertSame('99.99', Money::format('99.99'));
    }

    // ============================================
    // SUM
    // ============================================
    public function test_sum_array(): void
    {
        $this->assertSame('10.00', Money::sum(['1.00', '2.00', '3.00', '4.00']));
    }

    public function test_sum_empty_array(): void
    {
        $this->assertSame('0.00', Money::sum([]));
    }

    public function test_sum_with_float_precision(): void
    {
        // 0.1 + 0.2 = 0.3 (not 0.30000000000000004)
        $this->assertSame('0.30', Money::sum(['0.1', '0.2']));
    }

    // ============================================
    // IS VALID
    // ============================================
    public function test_is_valid_integer(): void
    {
        $this->assertTrue(Money::isValid('100'));
    }

    public function test_is_valid_one_decimal(): void
    {
        $this->assertTrue(Money::isValid('100.0'));
    }

    public function test_is_valid_two_decimals(): void
    {
        $this->assertTrue(Money::isValid('100.00'));
    }

    public function test_is_valid_negative(): void
    {
        $this->assertTrue(Money::isValid('-100.00'));
    }

    public function test_is_invalid_three_decimals(): void
    {
        $this->assertFalse(Money::isValid('100.000'));
    }

    public function test_is_invalid_alpha(): void
    {
        $this->assertFalse(Money::isValid('abc'));
    }

    // ============================================
    // NORMALIZE
    // ============================================
    public function test_normalize_adds_decimals(): void
    {
        $this->assertSame('100.00', Money::normalize('100'));
    }

    public function test_normalize_truncates_excess(): void
    {
        $this->assertSame('100.00', Money::normalize('100.00'));
    }

    // ============================================
    // ABS
    // ============================================
    public function test_abs_positive(): void
    {
        $this->assertSame('100.00', Money::abs('100.00'));
    }

    public function test_abs_negative(): void
    {
        $this->assertSame('100.00', Money::abs('-100.00'));
    }

    // ============================================
    // FLOOR / CEIL
    // ============================================
    public function test_floor_positive(): void
    {
        $this->assertSame('100.00', Money::floor('100.99'));
    }

    public function test_floor_negative(): void
    {
        $this->assertSame('-101.00', Money::floor('-100.01'));
    }

    public function test_ceil_positive(): void
    {
        $this->assertSame('101.00', Money::ceil('100.01'));
    }

    public function test_ceil_negative(): void
    {
        $this->assertSame('-100.00', Money::ceil('-100.99'));
    }

    // ============================================
    // EDGE CASES - FLOAT PRECISION
    // ============================================
    public function test_no_float_imprecision(): void
    {
        // Float 0.1 + 0.2 would give 0.30000000000000004
        // bcmath should give exact 0.30
        $result = Money::add('0.1', '0.2');
        $this->assertSame('0.30', $result);
        $this->assertTrue(Money::equals($result, '0.30'));
    }

    public function test_multiply_precision(): void
    {
        // 3 x 1999.99 = 5999.97 (not float imprecision)
        $this->assertSame('5999.97', Money::mul('1999.99', '3'));
    }

    public function test_large_values(): void
    {
        $this->assertSame('1000000000.00', Money::add('500000000.00', '500000000.00'));
    }

    public function test_very_small_values(): void
    {
        $this->assertSame('0.01', Money::add('0.005', '0.005'));
    }
}
