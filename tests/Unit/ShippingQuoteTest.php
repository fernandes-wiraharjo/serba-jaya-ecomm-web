<?php

namespace Tests\Unit;

use App\Support\ShippingQuote;
use App\Support\ShippingSchedule;
use PHPUnit\Framework\TestCase;

class ShippingQuoteTest extends TestCase
{
    public function test_the_same_pin_has_zero_straight_line_distance(): void
    {
        $quote = new ShippingQuote(new ShippingSchedule);

        $this->assertSame(0.0, $quote->kilometers(-0.02633, 109.3425, -0.02633, 109.3425));
    }

    public function test_one_degree_of_longitude_at_the_equator_is_about_111_kilometers(): void
    {
        $quote = new ShippingQuote(new ShippingSchedule);
        $kilometers = $quote->kilometers(0.0, 109.0, 0.0, 110.0);

        $this->assertEqualsWithDelta(111.19, $kilometers, 0.05);
    }
}
