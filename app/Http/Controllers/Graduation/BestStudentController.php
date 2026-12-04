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
        $students = $data->bestStudents()
            ->filter(fn ($row) => ($row->best_award ?? '') === 'overall')
            ->values()
            ->take(8);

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
