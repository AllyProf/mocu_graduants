<?php

namespace App\Http\Controllers\Graduation;

use App\Http\Controllers\Controller;
use App\Services\GraduationData;

/**
 * Best students list page (filters: level, programme, year of study).
 */
class BestStudentController extends Controller
{
    public function __invoke(GraduationData $data)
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
}
