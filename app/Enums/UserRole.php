<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case SchoolAdmin = 'school_admin';
    case Treasurer = 'treasurer';
    case Teacher = 'teacher';
    case Principal = 'principal';
    case Student = 'student';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::SchoolAdmin => 'Admin Sekolah / TU',
            self::Treasurer => 'Bendahara',
            self::Teacher => 'Guru',
            self::Principal => 'Kepala Sekolah',
            self::Student => 'Siswa',
        };
    }

    /**
     * @return array<int, self>
     */
    public static function schoolRoles(): array
    {
        return [
            self::SchoolAdmin,
            self::Treasurer,
            self::Principal,
            self::Teacher,
        ];
    }

    /**
     * @return array<int, self>
     */
    public static function staffRoles(): array
    {
        return self::schoolRoles();
    }

    /**
     * @return array<int, string>
     */
    public static function schoolRoleValues(): array
    {
        return array_map(fn (self $role) => $role->value, self::schoolRoles());
    }

    /**
     * @return array<int, string>
     */
    public static function staffRoleValues(): array
    {
        return array_map(fn (self $role) => $role->value, self::staffRoles());
    }
}
