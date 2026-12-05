<?php

namespace App\Http\Controllers\Graduation;

use App\Http\Controllers\Controller;
use App\Services\GraduationData;

/**
 * Best Students pages for the 12th Graduation (2026) prize lists.
 *
 * Data: storage/app/graduation/best-students.json
 * Award types (`best_award`):
 * - overall   → Vice Chancellor overall prizes (Moshi)
 * - kizumbi   → KICoB campus prizes
 * - programme → Faculty / Dean / Director programme & year bests
 *
 * Routes:
 * - index    — full searchable list
 * - overall  — overall winners as cards
 * - kizumbi  — KICoB-only list
 */
class BestStudentController extends Controller
{
    /**
     * Full best-students list with filters (level, programme, year, award).
     */
    public function index(GraduationData $data)
    {
        return view('SmartGradu_App.best-students', [
            'students' => $data->bestStudents(),
            'programmes' => $data->programmes(),
            'programmesByLevel' => $data->programmesByLevel(),
            'studyLevels' => $data->studyLevels(),
            'yearsOfStudy' => $data->yearsOfStudy(),
        ]);
    }

    /**
     * Overall (Vice Chancellor) prize winners as highlight cards.
     */
    public function overall(GraduationData $data)
    {
        return view('SmartGradu_App.best-students-overall', [
            'students' => $data->overallBestStudents(),
        ]);
    }

    /**
     * KICoB (Kizumbi Institute) prize winners only.
     */
    public function kizumbi(GraduationData $data)
    {
        return view('SmartGradu_App.best-students-kizumbi', [
            'students' => $data->kizumbiBestStudents(),
        ]);
    }
}
