<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AssignmentController extends Controller
{
    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'lecturer') {
            return response()->json([
                'message' => 'Only lecturer can create assignment'
            ], 403);
        }

        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'deadline' => 'required|date'
        ]);

        $course = Course::findOrFail($validated['course_id']);

        if ($course->lecturer_id !== $user->id) {
            return response()->json([
                'message' => 'You are not the owner of this course'
            ], 403);
        }

        $assignment = Assignment::create($validated);

        return response()->json([
            'message' => 'Assignment created successfully',
            'data' => $assignment
        ], 201);
    }
}
