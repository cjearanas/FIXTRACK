<?php

namespace App\Models;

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
