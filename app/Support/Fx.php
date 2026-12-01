<?php

namespace App\Support;

use DateTimeInterface;

/** Constants and small helpers shared across FixTrack. */
class Fx
{
    public const STATUSES = [
        'Under Review' => ['badge' => 'secondary', 'tab' => 'review',   'icon' => 'bi-bell'],
        'In Progress'  => ['badge' => 'warning',   'tab' => 'progress', 'icon' => 'bi-arrow-repeat'],
        'Resolved'     => ['badge' => 'success',   'tab' => 'resolved', 'icon' => 'bi-check-circle'],
    ];

    /** A user who is school staff is stored as 'Campus Staff' (shown as "Staff") so it is never mixed up with Maintenance Staff */
    public const ROLES_USER  = ['Student', 'Faculty', 'Campus Staff'];
    public const ROLE_LABELS = ['Campus Staff' => 'Staff'];
    /** Accounts must use a school email address */
    public const EMAIL_DOMAIN = '@pcu.edu.ph';

    public static function isSchoolEmail(string $email): bool
    {
        return (bool)filter_var($email, FILTER_VALIDATE_EMAIL) && str_ends_with(mb_strtolower($email), self::EMAIL_DOMAIN);
    }

    public const ROLES_STAFF = ['Staff'];

    public const DEPARTMENTS = [
        'COI', 'CET', 'CBAA', 'CSW', 'CCJ', 'CAS', 'CNHS', 'CHTM', 'College of Law', 'Graduate Studies',
        'ICTC', 'GSO', 'NSTP', 'Clinic', 'Treasury', 'Auditing', 'Registrar',
        'SHS', 'JHS', 'Elementary', 'Kiddie College',
    ];

    /** Departments a maintenance staff account can belong to */
    public const DEPARTMENTS_STAFF = ['ICTC', 'GSO'];

    /** Most unresolved jobs a maintenance staff member can hold at the same time */
    public const MAX_ACTIVE_JOBS = 2;

    /** Biggest photo / video in MB (set UPLOAD_MAX_MB in .env; free hosts allow less than 50) */
    public static function uploadMaxMb(): int
    {
        return max(1, (int) config('fixtrack.upload_max_mb', 50));
    }

    public static function uploadMax(): int
    {
        return self::uploadMaxMb() * 1024 * 1024;
    }

    public const AVATAR_MAX = 5 * 1024 * 1024;

    public const ALLOWED_MIME = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp',
        'video/mp4'  => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov',
    ];
    public const AVATAR_MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    public static function timeAgo(DateTimeInterface $t): string
    {
        $d = time() - $t->getTimestamp();
        if ($d < 60)     return 'Just now';
        if ($d < 3600)   return floor($d / 60) . ' min ago';
        if ($d < 86400)  return floor($d / 3600) . ' h ago';
        if ($d < 604800) return floor($d / 86400) . ' d ago';
        return $t->format('M j, Y');
    }
}