<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Tests\TestCase;

class IndonesianDateLocaleTest extends TestCase
{
    public function test_carbon_uses_indonesian_locale_by_default(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 11, 12, 8, 0, 0));

        try {
            $this->assertSame('id', now()->locale);
            $this->assertSame('Kamis, 12 November 2026', now()->translatedFormat('l, d F Y'));
            $this->assertSame('12 Nov 2026', now()->translatedFormat('d M Y'));
        } finally {
            Carbon::setTestNow();
        }
    }
}
