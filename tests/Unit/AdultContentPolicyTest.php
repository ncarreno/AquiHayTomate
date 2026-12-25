<?php

namespace Tests\Unit;

use App\Support\AdultContentPolicy;
use PHPUnit\Framework\TestCase;

class AdultContentPolicyTest extends TestCase
{
    public function test_allows_adult_consensual_text(): void
    {
        $policy = new AdultContentPolicy;

        $this->assertTrue($policy->allows('Miraros y deciros un deseo de esta noche.'));
        $this->assertNull($policy->violation('Miraros y deciros un deseo de esta noche.'));
    }

    public function test_rejects_text_involving_minors_or_missing_consent(): void
    {
        $policy = new AdultContentPolicy;

        $this->assertFalse($policy->allows('Un juego con una persona menor de edad.'));
        $this->assertFalse($policy->allows('Seguid aunque diga que no.'));
        $this->assertNotNull($policy->violation('Un juego con una persona menor de edad.'));
    }
}
