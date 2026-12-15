<?php

namespace App\Policies;

use App\Models\Hotel;
use App\Models\User;

class HotelSecurityPolicy
{
    public function viewDashboard(User $user, Hotel $hotel): bool
    {
        return $this->allows($user, $hotel, 'security.view');
    }

    public function viewPersonnel(User $user, Hotel $hotel): bool
    {
        return $this->allows($user, $hotel, 'security.personnel.manage');
    }

    public function managePersonnel(User $user, Hotel $hotel): bool
    {
        return $this->allows($user, $hotel, 'security.personnel.manage');
    }

    public function viewDevices(User $user, Hotel $hotel): bool
    {
        return $this->allowsAny($user, $hotel, ['security.devices.view', 'security.devices.manage']);
    }

    public function manageDevices(User $user, Hotel $hotel): bool
    {
        return $this->allows($user, $hotel, 'security.devices.manage');
    }

    public function viewShifts(User $user, Hotel $hotel): bool
    {
        return $this->allowsAny($user, $hotel, ['security.shifts.view', 'security.shifts.manage']);
    }

    public function manageShifts(User $user, Hotel $hotel): bool
    {
        return $this->allows($user, $hotel, 'security.shifts.manage');
    }

    public function recordShiftAttendance(User $user, Hotel $hotel): bool
    {
        return $this->allowsAny($user, $hotel, ['security.shifts.view', 'security.shifts.manage']);
    }

    public function viewPatrols(User $user, Hotel $hotel): bool
    {
        return $this->allowsAny($user, $hotel, ['security.patrol', 'security.patrols.manage']);
    }

    public function managePatrols(User $user, Hotel $hotel): bool
    {
        return $this->allows($user, $hotel, 'security.patrols.manage');
    }

    public function scanPatrol(User $user, Hotel $hotel): bool
    {
        return $this->allows($user, $hotel, 'security.patrol');
    }

    public function viewIncidents(User $user, Hotel $hotel): bool
    {
        return $this->allowsAny($user, $hotel, [
            'security.incidents.view',
            'security.incidents.report',
            'security.incidents.manage',
        ]);
    }

    public function reportIncident(User $user, Hotel $hotel): bool
    {
        return $this->allowsAny($user, $hotel, ['security.incidents.report', 'security.incidents.manage']);
    }

    public function manageIncidents(User $user, Hotel $hotel): bool
    {
        return $this->allows($user, $hotel, 'security.incidents.manage');
    }

    public function viewVisitors(User $user, Hotel $hotel): bool
    {
        return $this->allowsAny($user, $hotel, ['security.visitors.view', 'security.visitors.manage']);
    }

    public function manageVisitors(User $user, Hotel $hotel): bool
    {
        return $this->allows($user, $hotel, 'security.visitors.manage');
    }

    public function viewAccess(User $user, Hotel $hotel): bool
    {
        return $this->allowsAny($user, $hotel, ['security.access.view', 'security.access.manage']);
    }

    public function manageAccess(User $user, Hotel $hotel): bool
    {
        return $this->allows($user, $hotel, 'security.access.manage');
    }

    public function viewAlerts(User $user, Hotel $hotel): bool
    {
        return $this->allowsAny($user, $hotel, ['security.alerts.view', 'security.alerts.manage']);
    }

    public function manageAlerts(User $user, Hotel $hotel): bool
    {
        return $this->allows($user, $hotel, 'security.alerts.manage');
    }

    public function viewReports(User $user, Hotel $hotel): bool
    {
        return $this->allows($user, $hotel, 'security.reports.view');
    }

    public function viewLostFound(User $user, Hotel $hotel): bool
    {
        return $this->allowsAny($user, $hotel, ['security.view', 'security.lost_found.manage']);
    }

    public function manageLostFound(User $user, Hotel $hotel): bool
    {
        return $this->allows($user, $hotel, 'security.lost_found.manage');
    }

    private function allows(User $user, Hotel $hotel, string $permission): bool
    {
        return (int) $user->hotel_id === (int) $hotel->id && $user->hasPermission($permission);
    }

    /** @param  list<string>  $permissions */
    private function allowsAny(User $user, Hotel $hotel, array $permissions): bool
    {
        return (int) $user->hotel_id === (int) $hotel->id && $user->hasAnyPermission($permissions);
    }
}
