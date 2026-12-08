<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        // Admins can see all courses.
        // Regular users can see only their own courses.
        if ($request->user()->role === 'admin') {
            $courses = Course::latest()->paginate(10);
        } else {
            $courses = $request->user()->courses()->latest()->paginate(10);
        }

        return view('courses.index', compact('courses'));
    }

    public function search(Request $request)
    {
        // Get the search term from the request.
        $search = $request->input('search', '');

        // Build the course query based on the user's role.
        if ($request->user()->role === 'admin') {
            $query = Course::query();
        } else {
            $query = $request->user()->courses();
        }

        // Search for courses whose names contain the search term.
        $courses = $query
            ->where('name', 'like', '%' . $search . '%')
            ->latest()
            ->get();

        // Return matching courses as JSON.
        return response()->json($courses);
    }

    public function create()
    {
        return view('courses.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'duration' => ['required', 'integer', 'min:1', 'max:104'],
            'fee' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'difficulty' => ['required', 'in:Easy,Medium,Hard'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        // Create the course under the logged-in user.
        $request->user()->courses()->create($data);

        return redirect()->route('courses.index')
            ->with('success', 'Course created successfully.');
    }

    public function show(Course $course)
    {
        Gate::authorize('manage-course', $course);

        return view('courses.show', compact('course'));
    }

    public function edit(Course $course)
    {
        Gate::authorize('manage-course', $course);

        return view('courses.edit', compact('course'));
    }

    public function update(Request $request, Course $course)
    {
        Gate::authorize('manage-course', $course);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'duration' => ['required', 'integer', 'min:1', 'max:104'],
            'fee' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'difficulty' => ['required', 'in:Easy,Medium,Hard'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $course->update($data);

        return redirect()->route('courses.index')
            ->with('success', 'Course updated successfully.');
    }

    public function destroy(Course $course)
    {
        Gate::authorize('manage-course', $course);

        $course->delete();

        return redirect()->route('courses.index')
            ->with('success', 'Course deleted successfully.');
    }
}
