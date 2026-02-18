<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Models\User;

class ReportController extends Controller
{
    public function courses()
    {
        $courses = Course::withCount('students')
            ->get()
            ->map(function ($course) {
                return [
                    'course_id' => $course->id,
                    'course_name' => $course->name,
                    'total_students' => $course->students_count
                ];
            });

        return response()->json([
            'message' => 'Course statistics',
            'data' => $courses
        ]);
    }

    public function assignments()
    {
        $assignments = Assignment::withCount([
            'submissions',
            'submissions as graded_count' => function ($query) {
                $query->whereNotNull('score');
            },
            'submissions as ungraded_count' => function ($query) {
                $query->whereNull('score');
            }
        ])->get()->map(function ($assignment) {
            return [
                'assignment_id' => $assignment->id,
                'title' => $assignment->title,
                'total_submissions' => $assignment->submissions_count,
                'graded' => $assignment->graded_count,
                'ungraded' => $assignment->ungraded_count
            ];
        });

        return response()->json([
            'message' => 'Assignment statistics',
            'data' => $assignments
        ]);
    }

    public function student($id)
    {
        $student = User::where('role', 'student')->findOrFail($id);

        $submissions = Submission::where('student_id', $student->id);

        $totalAssignments = $submissions->count();
        $gradedCount = $submissions->whereNotNull('score')->count();
        $averageScore = $submissions->whereNotNull('score')->avg('score');
        $totalScore = $submissions->whereNotNull('score')->sum('score');

        return response()->json([
            'message' => 'Student statistics',
            'data' => [
                'student_id' => $student->id,
                'student_name' => $student->name,
                'total_submissions' => $totalAssignments,
                'graded_submissions' => $gradedCount,
                'average_score' => $averageScore,
                'total_score' => $totalScore
            ]
        ]);
    }
}
