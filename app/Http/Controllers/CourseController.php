<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Container\Attributes\Auth;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function index()
    {
        $courses = Course::with('lecturer:id,name,email')
            ->withCount('students')
            ->get();

        return response()->json([
            'message' => 'List of courses',
            'data' => $courses
        ], 200);
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'lecturer') {
            return response()->json([
                'message' => 'Forbidden. Only lecturer can create course.'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ]);

        $course = Course::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'lecturer_id' => $user->id
        ]);

        return response()->json([
            'message' => 'Course created successfully',
            'data' => $course
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $user = Auth::user();

        $course = Course::findOrFail($id);

        if ($user->role !== 'lecturer' || $course->lecturer_id !== $user->id) {
            return response()->json([
                'message' => 'Forbidden. Only course lecturer can update.'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string'
        ]);

        $course->update($validated);

        return response()->json([
            'message' => 'Course updated successfully',
            'data' => $course
        ], 200);
    }

    public function destroy($id)
    {
        $user = Auth::user();

        $course = Course::findOrFail($id);

        if ($user->role !== 'lecturer' || $course->lecturer_id !== $user->id) {
            return response()->json([
                'message' => 'Forbidden. Only course lecturer can delete.'
            ], 403);
        }

        $course->delete();

        return response()->json([
            'message' => 'Course deleted successfully'
        ], 200);
    }

    public function enroll($id)
    {
        $user = Auth::user();

        if ($user->role !== 'student') {
            return response()->json([
                'message' => 'Only students can enroll.'
            ], 403);
        }

        $course = Course::findOrFail($id);

        if ($course->students()->where('user_id', $user->id)->exists()) {
            return response()->json([
                'message' => 'Already enrolled.'
            ], 400);
        }

        $course->students()->attach($user->id);

        return response()->json([
            'message' => 'Enrolled successfully'
        ], 200);
    }
}
