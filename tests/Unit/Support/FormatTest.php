<?php

namespace Tests\Unit\Support;

use App\Support\Format;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class FormatTest extends TestCase
{
    public function test_rupiah_uses_dot_thousands_without_space(): void
    {
        $this->assertSame('Rp10.000', Format::rupiah(10000));
        $this->assertSame('Rp0', Format::rupiah(0));
        $this->assertSame('Rp1.250.000', Format::rupiah(1250000));
        $this->assertSame('-Rp5.000', Format::rupiah(-5000));
    }

    public function test_datetime_is_shown_in_jakarta_time(): void
    {
        $utc = Carbon::parse('2027-01-10 07:00:00', 'UTC');

        $this->assertSame('10 Jan 2027 14:00 WIB', Format::datetime($utc));
        $this->assertSame('10 Jan 2027', Format::date($utc));
        $this->assertSame('-', Format::datetime(null));
    }

    public function test_short_amounts_for_cards(): void
    {
        $this->assertSame('Rp85rb', Format::rupiahShort(85000));
        $this->assertSame('Rp1,2jt', Format::rupiahShort(1250000));
        $this->assertSame('Rp500', Format::rupiahShort(500));
    }
}
