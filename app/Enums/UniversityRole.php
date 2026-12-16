<?php

namespace App\Enums;

/**
 * University-side operational roles distinct from Super Admin (`users.is_admin`).
 */
enum UniversityRole: string
{
    case UniversityManager = 'university_manager';
    case UniversityStaff = 'university_staff';

    public function label(): string
    {
        return match ($this) {
            self::UniversityManager => 'University Manager',
            self::UniversityStaff => 'University Staff',
        };
    }

    public function isManager(): bool
    {
        return $this === self::UniversityManager;
    }
}
