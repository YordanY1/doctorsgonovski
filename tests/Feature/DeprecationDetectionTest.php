<?php

namespace Tests\Feature;

use Tests\Concerns\DetectsApplicationDeprecations;
use Tests\TestCase;

/**
 * Self-test for the deprecation guard used by the page render tests, so a silently broken
 * error handler cannot turn those tests into false positives.
 */
class DeprecationDetectionTest extends TestCase
{
    use DetectsApplicationDeprecations;

    public function test_deprecations_raised_outside_vendor_are_reported(): void
    {
        $deprecations = $this->collectApplicationDeprecations(function (): void {
            trigger_error('Synthetic application deprecation', E_USER_DEPRECATED);
        });

        $this->assertCount(1, $deprecations);
        $this->assertStringContainsString('Synthetic application deprecation', $deprecations[0]);
        $this->assertStringContainsString('DeprecationDetectionTest.php', $deprecations[0]);
    }

    public function test_code_without_deprecations_reports_nothing(): void
    {
        $this->assertSame([], $this->collectApplicationDeprecations(fn (): int => 1 + 1));
    }
}
