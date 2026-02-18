<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Discussion;
use App\Models\Reply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DiscussionController extends Controller
{
    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'course_id' => 'required|exists:courses,id',
            'content' => 'required|string'
        ]);

        $course = Course::findOrFail($validated['course_id']);

        $isLecturer = $course->lecturer_id === $user->id;

        $isStudentEnrolled = $course->students()
            ->where('user_id', $user->id)
            ->exists();

        if (!$isLecturer && !$isStudentEnrolled) {
            return response()->json([
                'message' => 'You are not allowed to create discussion in this course'
            ], 403);
        }

        $discussion = Discussion::create([
            'course_id' => $validated['course_id'],
            'user_id' => $user->id,
            'content' => $validated['content']
        ]);

        return response()->json([
            'message' => 'Discussion created successfully',
            'data' => $discussion
        ], 201);
    }


    public function reply(Request $request, $id)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'content' => 'required|string'
        ]);

        $discussion = Discussion::with('course')->findOrFail($id);

        $course = $discussion->course;

        $isLecturer = $course->lecturer_id === $user->id;

        $isStudentEnrolled = $course->students()
            ->where('user_id', $user->id)
            ->exists();

        if (!$isLecturer && !$isStudentEnrolled) {
            return response()->json([
                'message' => 'You are not allowed to reply in this discussion'
            ], 403);
        }

        $reply = Reply::create([
            'discussion_id' => $discussion->id,
            'user_id' => $user->id,
            'content' => $validated['content']
        ]);

        return response()->json([
            'message' => 'Reply created successfully',
            'data' => $reply
        ], 201);
    }
}
