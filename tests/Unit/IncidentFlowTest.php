<?php

namespace Tests\Unit;

use App\Support\IncidentFlow;
use PHPUnit\Framework\TestCase;

class IncidentFlowTest extends TestCase
{
    public function test_new_can_go_to_in_progress_or_closed(): void
    {
        $this->assertSame(['in_progress', 'closed'], IncidentFlow::allowed('new', false));
    }

    public function test_in_progress_can_only_close(): void
    {
        $this->assertSame(['closed'], IncidentFlow::allowed('in_progress', false));
        $this->assertSame(['closed'], IncidentFlow::allowed('in_progress', true));
    }

    public function test_closed_is_locked_except_for_admin_reopen(): void
    {
        $this->assertSame([], IncidentFlow::allowed('closed', false));
        $this->assertSame(['in_progress'], IncidentFlow::allowed('closed', true));
    }

    public function test_can_move_rules(): void
    {
        $this->assertSame(true, IncidentFlow::canMove('new', 'in_progress', false));
        $this->assertSame(false, IncidentFlow::canMove('closed', 'in_progress', false));
        $this->assertSame(true, IncidentFlow::canMove('closed', 'in_progress', true));
        $this->assertSame(false, IncidentFlow::canMove('in_progress', 'new', true));
        $this->assertSame(false, IncidentFlow::canMove('bogus', 'closed', true));
    }
}
