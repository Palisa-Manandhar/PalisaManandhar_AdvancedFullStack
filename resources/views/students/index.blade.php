@extends('layouts.app')

@section('title', 'Students')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Students</h2>

        <a href="{{ route('students.create') }}" class="btn btn-primary">
            Add Student
        </a>
    </div>

    <!-- Student Search Input -->
    <div class="mb-3">
        <label for="student-search" class="form-label">
            Search Students
        </label>

        <input
            type="search"
            id="student-search"
            class="form-control"
            placeholder="Search by student name or email..."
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
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Date of Birth</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody id="student-results">
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                Loading students...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Controls -->
            <div class="d-flex justify-content-between align-items-center mt-3">
                <button id="previous-page" class="btn btn-secondary" disabled>
                    Previous
                </button>

                <span id="page-info">Page 1 of 1</span>

                <button id="next-page" class="btn btn-secondary" disabled>
                    Next
                </button>
            </div>
        </div>
    </div>

    <!-- Student Fetch API JavaScript -->
    <script>
        const studentResults = document.querySelector('#student-results');
        const searchInput = document.querySelector('#student-search');

        const previousButton = document.querySelector('#previous-page');
        const nextButton = document.querySelector('#next-page');
        const pageInfo = document.querySelector('#page-info');

        let currentPage = 1;
        let lastPage = 1;
        let searchTimeout;
        let searchController;

        // Fetch student data from the server.
        async function loadStudents(page = 1, search = '') {

            // Abort the previous request, if one exists.
            if (searchController) {
                searchController.abort();
            }

            // Create a new controller.
            searchController = new AbortController();

            try {
                const params = new URLSearchParams({
                    page: page,
                    search: search
                });

                const response = await fetch(
                    `{{ route('students.data') }}?${params.toString()}`,
                    {
                        signal: searchController.signal
                    }
                );

                if (!response.ok) {
                    throw new Error('Failed to fetch students.');
                }

                const data = await response.json();

                currentPage = data.current_page;
                lastPage = data.last_page;

                studentResults.innerHTML = '';

                // Display a message if no students are found.
                if (data.students.length === 0) {
                    studentResults.innerHTML = `
                        <tr>
                            <td colspan="6" class="text-center text-muted">
                                No students found.
                            </td>
                        </tr>
                    `;
                } else {
                    data.students.forEach(student => {
                        studentResults.innerHTML += buildTableRow(student);
                    });
                }

                // Update pagination information.
                pageInfo.textContent = `Page ${currentPage} of ${lastPage}`;

                previousButton.disabled = currentPage <= 1;
                nextButton.disabled = currentPage >= lastPage;

            } catch (error) {

                if (error.name === 'AbortError') {
                    return;
                }

                console.error('Student loading error:', error);

                studentResults.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center text-danger">
                            Unable to load students. Please try again.
                        </td>
                    </tr>
                `;
            }
        }

        // Build an HTML table row for each student.
        function buildTableRow(student) {

            const escapeHTML = (value) => {
                return String(value ?? '').replace(/[&<>"']/g, char => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#039;'
                })[char]);
            };

            return `
                <tr>
                    <td>${escapeHTML(student.id)}</td>
                    <td>${escapeHTML(student.name)}</td>
                    <td>${escapeHTML(student.email)}</td>
                    <td>${escapeHTML(student.phone)}</td>
                    <td>${escapeHTML(student.date_of_birth)}</td>
                    <td>
                        <a href="/students/${encodeURIComponent(student.id)}"
                           class="btn btn-sm btn-info">View</a>

                        <a href="/students/${encodeURIComponent(student.id)}/edit"
                           class="btn btn-sm btn-warning">Edit</a>

                        <form action="/students/${encodeURIComponent(student.id)}"
                              method="POST"
                              class="d-inline"
                              onsubmit="return confirm('Are you sure you want to delete this student?')">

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

        // Search students with a 500ms debounce.
        searchInput.addEventListener('input', function () {

            clearTimeout(searchTimeout);

            const search = this.value;

            searchTimeout = setTimeout(function () {
                loadStudents(1, search);
            }, 500);

        });

        // Previous page button.
        previousButton.addEventListener('click', function () {
            if (currentPage > 1) {
                loadStudents(currentPage - 1, searchInput.value);
            }
        });

        // Next page button.
        nextButton.addEventListener('click', function () {
            if (currentPage < lastPage) {
                loadStudents(currentPage + 1, searchInput.value);
            }
        });

        // Load students when the page first opens.
        loadStudents();
    </script>

@endsection
