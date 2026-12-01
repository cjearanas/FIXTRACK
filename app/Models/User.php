<?php

namespace App\Models;

use App\Support\Campus;
use App\Support\Fx;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'active'   => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'Administrator';
    }

    /**
     * Which office an administrator belongs to: 'ICTC' (technology concerns) or 'GSO' (everything else).
     * null = an older admin account without an office, which still sees every concern.
     */
    public function adminOffice(): ?string
    {
        return $this->isAdmin() && in_array($this->department, Fx::DEPARTMENTS_STAFF, true) ? $this->department : null;
    }

    /** Does this administrator handle this concern type? (ICTC: Device / Network, GSO: all the others) */
    public function adminHandles(string $concernType): bool
    {
        $office = $this->adminOffice();
        return $office === null || $office === Campus::department($concernType);
    }

    /** Only the ICTC admin manages the User and Maintenance Staff accounts */
    /** Everyone can change their own profile picture */
    public function canChangeOwnPicture(): bool
    {
        return true;
    }

    /** Users (not staff or admins) choose their own role: Student, Faculty or Staff */
    public function canChooseRole(): bool
    {
        return in_array($this->role, Fx::ROLES_USER, true);
    }

    public function roleLabel(): string
    {
        return Fx::ROLE_LABELS[$this->role] ?? (string)$this->role;
    }

    public function canManageAccounts(): bool
    {
        return $this->isAdmin() && $this->adminOffice() !== 'GSO';
    }

    public function isStaff(): bool
    {
        return in_array($this->role, Fx::ROLES_STAFF, true);
    }

    /** "Last, First M." */
    public function fullName(): string
    {
        $mi = (string)$this->mi;
        return $this->last_name . ', ' . $this->first_name . ($mi !== '' ? ' ' . $mi . '.' : '');
    }

    /** Full name without a trailing dot, used inside sentences */
    public function personName(): string
    {
        return rtrim($this->fullName(), '.');
    }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr((string)$this->first_name, 0, 1) . mb_substr((string)$this->last_name, 0, 1));
    }

    /** Label for the ID number: User ID, Staff ID or Admin ID */
    public function idLabel(): string
    {
        if ($this->isAdmin()) {
            return 'Admin ID';
        }
        return $this->isStaff() ? 'Staff ID' : 'User ID';
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar ? asset('uploads/' . rawurlencode($this->avatar)) : null;
    }
}