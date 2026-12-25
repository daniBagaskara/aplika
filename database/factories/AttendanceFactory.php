<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'attendance_date' => now()->toDateString(),
            'target_type' => Attendance::TARGET_STUDENT,
            'student_id' => Student::factory(),
            'teacher_id' => null,
            'class_id' => null,
            'status' => Attendance::STATUS_PRESENT,
            'notes' => null,
            'recorded_by' => null,
        ];
    }
}
