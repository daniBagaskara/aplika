<?php

namespace App\Services;

use App\Models\AcademicClass;
use App\Models\AcademicTerm;
use App\Models\Attendance;
use App\Models\ReportCard;
use App\Models\ReportTemplate;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentGrade;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ReportCardService
{
    public function computeFinalNumeric(
        ?float $assignment,
        ?float $midterm,
        ?float $final,
        ReportTemplate $template
    ): ?float {
        $weights = [
            [$assignment, (int) $template->weight_assignment],
            [$midterm, (int) $template->weight_midterm],
            [$final, (int) $template->weight_final],
        ];

        $totalWeight = 0;
        $weightedSum = 0.0;

        foreach ($weights as [$val, $w]) {
            if ($val !== null && $w > 0) {
                $weightedSum += $val * $w;
                $totalWeight += $w;
            }
        }

        if ($totalWeight === 0) {
            return null;
        }

        return round($weightedSum / $totalWeight, 2);
    }

    public function generateDraftsForClass(
        School $school,
        AcademicTerm $term,
        AcademicClass $class,
        ReportTemplate $template
    ): int {
        $students = Student::query()
            ->where('class_id', $class->id)
            ->where('status', 'active')
            ->get();

        $createdOrUpdated = 0;

        DB::transaction(function () use ($school, $term, $class, $template, $students, &$createdOrUpdated): void {
            $averages = [];

            foreach ($students as $student) {
                $avg = StudentGrade::query()
                    ->where('academic_term_id', $term->id)
                    ->where('student_id', $student->id)
                    ->whereNotNull('final_numeric')
                    ->avg('final_numeric');

                $avgRounded = $avg !== null ? round((float) $avg, 2) : null;
                $averages[$student->id] = $avgRounded;

                $attQuery = Attendance::query()
                    ->where('target_type', Attendance::TARGET_STUDENT)
                    ->where('student_id', $student->id);

                if ($term->start_date && $term->end_date) {
                    $attQuery->whereBetween('attendance_date', [
                        $term->start_date->toDateString(),
                        $term->end_date->toDateString(),
                    ]);
                }

                $attRows = $attQuery->get();
                $attendanceSnapshot = [
                    'sick' => $attRows->where('status', Attendance::STATUS_SICK)->count(),
                    'permission' => $attRows->where('status', Attendance::STATUS_PERMISSION)->count(),
                    'absent' => $attRows->where('status', Attendance::STATUS_ABSENT)->count(),
                ];

                $card = ReportCard::query()->firstOrNew([
                    'school_id' => $school->id,
                    'academic_term_id' => $term->id,
                    'student_id' => $student->id,
                ]);

                $card->class_id = $class->id;
                $card->report_template_id = $template->id;
                $card->attendance_snapshot_json = $attendanceSnapshot;
                $card->average_score = $avgRounded;
                if (! $card->exists) {
                    $card->status = ReportCard::STATUS_DRAFT;
                }
                $card->save();
                $createdOrUpdated++;
            }

            // Compute class ranking (descending average_score)
            $ranked = collect($averages)
                ->filter(fn ($v) => $v !== null)
                ->sortDesc();

            $rank = 1;
            foreach ($ranked as $studentId => $score) {
                ReportCard::query()
                    ->where('academic_term_id', $term->id)
                    ->where('student_id', $studentId)
                    ->update(['class_rank' => $rank]);
                $rank++;
            }
        });

        return $createdOrUpdated;
    }

    public function downloadPdf(ReportCard $reportCard): Response
    {
        $reportCard->loadMissing([
            'school',
            'academicTerm',
            'academicClass.homeroomTeacher',
            'student',
            'template',
        ]);

        $school = $reportCard->school;
        $template = $reportCard->template;

        $grades = StudentGrade::query()
            ->withoutSchoolScope()
            ->with('subject')
            ->where('school_id', $school->id)
            ->where('academic_term_id', $reportCard->academic_term_id)
            ->where('student_id', $reportCard->student_id)
            ->get()
            ->sortBy(fn ($g) => sprintf('%05d-%s', $g->subject?->sort_order ?? 999, $g->subject?->name ?? ''));

        $paper = strtoupper((string) ($template->paper_size ?: 'A4'));
        $dompdfPaper = $paper === 'F4' ? [0, 0, 609.45, 935.43] : 'A4';

        $securityService = app(DocumentSecurityService::class);
        $docNumber = 'RPT-'.$reportCard->id.'-'.$reportCard->academic_term_id;
        $shortSchool = mb_strtoupper(mb_substr($school->name, 0, 18));
        $wmLabel = $reportCard->isPublished() ? "{$shortSchool} • RAPOR RESMI" : "{$shortSchool} • DRAFT";

        $pdf = Pdf::loadView('school.reports.pdf', [
            'school' => $school,
            'reportCard' => $reportCard,
            'template' => $template,
            'student' => $reportCard->student,
            'academicClass' => $reportCard->academicClass,
            'term' => $reportCard->academicTerm,
            'grades' => $grades,
            'logoDataUri' => $school->logoBase64DataUri(),
            'secondaryLogoDataUri' => $school->secondaryLogoBase64DataUri(),
            'studentPhotoDataUri' => $reportCard->student?->photoBase64DataUri(),
            'signatureDataUri' => $school->signatureBase64DataUri(),
            'stampDataUri' => $school->stampBase64DataUri(),
            'security' => $securityService->pdfSecurityMeta(
                DocumentSecurityService::TYPE_REPORT_CARD,
                $reportCard->id,
                $docNumber,
                $wmLabel,
                $reportCard->isPublished() ? '#0D9488' : '#D97706'
            ),
        ])->setPaper($dompdfPaper, 'portrait');

        $filename = 'raport-'.str($reportCard->student->nis)->slug().'-'.str($reportCard->academicTerm->label)->slug().'.pdf';

        return $pdf->stream($filename);
    }
}
