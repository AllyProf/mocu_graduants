<?php

namespace App\Http\Controllers\Graduation;

use App\Http\Controllers\Controller;
use App\Services\GraduationData;

/**
 * Best students:
 * - index: full list (unchanged)
 * - overall: overall winners as cards
 * - kizumbi: Kizumbi programme-best list
 */
class BestStudentController extends Controller
{
    public function index(GraduationData $data)
    {
        $students = $data->bestStudents();

        return view('SmartGradu_App.best-students', [
            'students' => $students,
            'programmes' => $data->programmes(),
            'programmesByLevel' => $data->programmesByLevel(),
            'studyLevels' => $data->studyLevels(),
            'yearsOfStudy' => $data->yearsOfStudy(),
        ]);
    }

    public function overall(GraduationData $data)
    {
        $levelRank = [
            'PhD' => 0,
            'Masters' => 1,
            'Postgraduate Diploma' => 2,
            'Bachelor Degree' => 3,
            'Diploma' => 4,
            'Certificate' => 5,
        ];

        $students = $data->bestStudents()
            ->filter(fn ($row) => ($row->best_award ?? '') === 'overall')
            ->sort(function ($a, $b) use ($levelRank) {
                $aRank = $levelRank[$a->study_level ?? ''] ?? 99;
                $bRank = $levelRank[$b->study_level ?? ''] ?? 99;
                if ($aRank !== $bRank) {
                    return $aRank <=> $bRank;
                }

                return ((float) ($b->gpa ?? 0)) <=> ((float) ($a->gpa ?? 0));
            })
            ->values();

        return view('SmartGradu_App.best-students-overall', [
            'students' => $students,
        ]);
    }

    public function kizumbi(GraduationData $data)
    {
        $students = $data->bestStudents()
            ->reject(fn ($row) => ($row->best_award ?? '') === 'overall')
            ->values();

        return view('SmartGradu_App.best-students-kizumbi', [
            'students' => $students,
        ]);
    }
}
