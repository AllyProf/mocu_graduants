<?php

namespace App\Http\Controllers\Graduation;

use App\Http\Controllers\Controller;
use App\Services\GraduationData;

/**
 * Best students list page with study-level tabs.
 */
class BestStudentController extends Controller
{
    public function __invoke(GraduationData $data)
    {
        $students = $data->bestStudents();

        $preferred = [
            'PhD',
            'Masters',
            'Postgraduate Diploma',
            'Bachelor Degree',
            'Diploma',
            'Ordinary Diploma',
            'Certificate',
        ];

        $found = $students->pluck('study_level')->filter()->unique()->values();
        $levels = collect($preferred)
            ->filter(fn ($level) => $found->contains($level))
            ->values()
            ->merge($found->diff($preferred)->values())
            ->values();

        return view('SmartGradu_App.best-students', [
            'students' => $students,
            'levels' => $levels,
        ]);
    }
}
