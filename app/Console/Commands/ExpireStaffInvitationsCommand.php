<?php

namespace App\Console\Commands;

use App\Services\Staff\StaffInvitationService;
use Illuminate\Console\Command;

class ExpireStaffInvitationsCommand extends Command
{
    protected $signature = 'hotel:expire-staff-invitations';

    protected $description = 'Mark overdue staff activation invitations as expired';

    public function handle(StaffInvitationService $invitations): int
    {
        $count = $invitations->expireOverdue();
        $this->info("Marked {$count} invitation(s) as expired.");

        return self::SUCCESS;
    }
}
