<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class MaterialController extends Controller
{
    public function store(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'lecturer') {
            return response()->json([
                'message' => 'Only lecturer can upload material'
            ], 403);
        }

        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'title' => 'required|string|max:255',
            'file' => 'required|file|max:10240'
        ]);

        $course = Course::findOrFail($validated['course_id']);

        if ($course->lecturer_id !== $user->id) {
            return response()->json([
                'message' => 'You are not the owner of this course'
            ], 403);
        }

        $path = $request->file('file')->store('materials');

        $material = Material::create([
            'course_id' => $validated['course_id'],
            'title' => $validated['title'],
            'file_path' => $path
        ]);

        return response()->json([
            'message' => 'Material uploaded successfully',
            'data' => $material
        ], 201);
    }

    public function download($id)
    {
        $user = Auth::user();

        $material = Material::with('course')->findOrFail($id);

        if ($user->role !== 'student') {
            return response()->json([
                'message' => 'Only students can download material'
            ], 403);
        }

        $isEnrolled = $material->course
            ->students()
            ->where('user_id', $user->id)
            ->exists();

        if (!$isEnrolled) {
            return response()->json([
                'message' => 'You are not enrolled in this course'
            ], 403);
        }

        return Storage::download($material->file_path);
    }
}
