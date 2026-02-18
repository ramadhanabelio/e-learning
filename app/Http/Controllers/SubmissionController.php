<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Submission;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SubmissionController extends Controller
{
    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            return response()->json([
                'message' => 'Only student can submit assignment'
            ], 403);
        }

        $validated = $request->validate([
            'assignment_id' => 'required|exists:assignments,id',
            'file' => 'required|file|max:10240'
        ]);

        $assignment = Assignment::with('course')->findOrFail($validated['assignment_id']);

        $isEnrolled = $assignment->course
            ->students()
            ->where('user_id', $user->id)
            ->exists();

        if (!$isEnrolled) {
            return response()->json([
                'message' => 'You are not enrolled in this course'
            ], 403);
        }

        if (Carbon::now()->gt($assignment->deadline)) {
            return response()->json([
                'message' => 'Deadline has passed'
            ], 400);
        }

        if (Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->exists()
        ) {

            return response()->json([
                'message' => 'You have already submitted'
            ], 400);
        }

        $path = $request->file('file')->store('submissions');

        $submission = Submission::create([
            'assignment_id' => $assignment->id,
            'student_id' => $user->id,
            'file_path' => $path
        ]);

        return response()->json([
            'message' => 'Submission uploaded successfully',
            'data' => $submission
        ], 201);
    }

    public function grade(Request $request, $id)
    {
        $user = Auth::user();

        if ($user->role !== 'lecturer') {
            return response()->json([
                'message' => 'Only lecturer can grade submission'
            ], 403);
        }

        $validated = $request->validate([
            'score' => 'required|integer|min:0|max:100'
        ]);

        $submission = Submission::with('assignment.course')->findOrFail($id);

        if ($submission->assignment->course->lecturer_id !== $user->id) {
            return response()->json([
                'message' => 'You are not the owner of this course'
            ], 403);
        }

        $submission->update([
            'score' => $validated['score']
        ]);

        return response()->json([
            'message' => 'Submission graded successfully',
            'data' => $submission
        ]);
    }
}
