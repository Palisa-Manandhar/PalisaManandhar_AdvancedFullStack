@extends('layouts.app')

@section('title', 'Courses')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Courses</h2>

        <a href="{{ route('courses.create') }}" class="btn btn-primary">
            Add Course
        </a>
    </div>

    <!-- Course Search Input -->
    <div class="mb-3">
        <label for="course-search" class="form-label">
            Search Courses
        </label>

        <input
            type="search"
            id="course-search"
            class="form-control"
            placeholder="Search by course name..."
        >
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-bordered align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Duration (weeks)</th>
                            <th>Fee</th>
                            <th>Difficulty</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody id="course-results">
                        @forelse ($courses as $course)
                            <tr>
                                <td>{{ $course->id }}</td>
                                <td>{{ $course->name }}</td>
                                <td>{{ $course->duration }}</td>
                                <td>{{ number_format((float) $course->fee, 2) }}</td>
                                <td>{{ $course->difficulty }}</td>
                                <td>
                                    @if ($course->is_active)
                                        <span class="badge bg-success">Active</span>
                                    @else
                                        <span class="badge bg-secondary">Inactive</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ route('courses.show', $course) }}"
                                       class="btn btn-sm btn-info">View</a>

                                    <a href="{{ route('courses.edit', $course) }}"
                                       class="btn btn-sm btn-warning">Edit</a>

                                    <form action="{{ route('courses.destroy', $course) }}"
                                          method="POST"
                                          class="d-inline"
                                          onsubmit="return confirm('Are you sure you want to delete this course?')">

                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="btn btn-sm btn-danger">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">
                                    No courses found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div id="courses-pagination">
                {{ $courses->links() }}
            </div>
        </div>
    </div>

    <!-- Course Search JavaScript -->
    <script>
        const searchInput = document.querySelector('#course-search');
        const courseResults = document.querySelector('#course-results');

        let searchController;

        async function searchCourses(search) {
            // Abort the previous request, if one exists.
            if (searchController) {
                searchController.abort();
            }

            // Create a new controller for this request.
            searchController = new AbortController();

            try {
                // Build URLSearchParams with the search term.
                const params = new URLSearchParams({
                    search: search
                });

                const response = await fetch(
                    `{{ route('courses.search') }}?${params.toString()}`,
                    {
                        signal: searchController.signal
                    }
                );

                // Check whether the response was successful.
                if (!response.ok) {
                    throw new Error('Failed to fetch courses.');
                }

                // Convert the response to JSON.
                const courses = await response.json();

                // Clear the existing table rows.
                courseResults.innerHTML = '';

                // Hide pagination because search returns all matching courses.
                document.querySelector('#courses-pagination').style.display = 'none';

                // Display a message if no courses are found.
                if (courses.length === 0) {
                    courseResults.innerHTML = `
                        <tr>
                            <td colspan="7" class="text-center text-muted">
                                No courses found.
                            </td>
                        </tr>
                    `;
                    return;
                }

                // Build a table row for each course.
                courses.forEach(course => {
                    courseResults.innerHTML += buildTableRow(course);
                });

            } catch (error) {
                if (error.name === 'AbortError') {
                    return;
                }

                console.error('Course search error:', error);
                courseResults.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center text-danger">
                            Unable to load courses. Please try again.
                        </td>
                    </tr>
                `;
            }
        }

        // Store the timeout reference.
        let searchTimeout;

        searchInput.addEventListener('input', function () {

            // Clear the previous timeout.
            clearTimeout(searchTimeout);

            // Store the current search value.
            const search = this.value;

            // Wait 500 milliseconds before searching.
            searchTimeout = setTimeout(function () {
                searchCourses(search);
            }, 500);

        });

        // Build an HTML table row for each course.
        function buildTableRow(course) {

            const escapeHTML = (value) => {
                return String(value ?? '').replace(/[&<>"']/g, char => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                })[char]);
            };

            const statusBadge = course.is_active
                ? '<span class="badge bg-success">Active</span>'
                : '<span class="badge bg-secondary">Inactive</span>';

            return `
                <tr>
                    <td>${escapeHTML(course.id)}</td>
                    <td>${escapeHTML(course.name)}</td>
                    <td>${escapeHTML(course.duration)}</td>
                    <td>Rs. ${Number(course.fee).toFixed(2)}</td>
                    <td>${escapeHTML(course.difficulty)}</td>
                    <td>${statusBadge}</td>
                    <td>
                        <a href="/courses/${encodeURIComponent(course.id)}"
                           class="btn btn-sm btn-info">View</a>

                        <a href="/courses/${encodeURIComponent(course.id)}/edit"
                           class="btn btn-sm btn-warning">Edit</a>

                        <form action="/courses/${encodeURIComponent(course.id)}"
                              method="POST"
                              class="d-inline"
                              onsubmit="return confirm('Are you sure you want to delete this course?')">

                            <input type="hidden"
                                   name="_token"
                                   value="{{ csrf_token() }}">

                            <input type="hidden"
                                   name="_method"
                                   value="DELETE">

                            <button type="submit" class="btn btn-sm btn-danger">
                                Delete
                            </button>
                        </form>
                    </td>
                </tr>
            `;
        }
    </script>

@endsection
