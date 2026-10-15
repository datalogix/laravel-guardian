<?php

namespace Datalogix\Guardian\Tests\Unit\Enums;

use Datalogix\Guardian\Enums\Framework;
use Datalogix\Guardian\Framework\Livewire\Layout;
use PHPUnit\Framework\TestCase;

class SimpleEnumsTest extends TestCase
{
    public function test_framework_cases(): void
    {
        $this->assertSame(Framework::Inertia, Framework::from('inertia'));
        $this->assertSame(Framework::Livewire, Framework::from('livewire'));
        $this->assertNull(Framework::tryFrom('unknown'));
    }

    public function test_layout_cases_point_to_package_views(): void
    {
        $this->assertSame('guardian::layouts.simple', Layout::Simple->value);
        $this->assertSame('guardian::layouts.split', Layout::Split->value);
    }
}
