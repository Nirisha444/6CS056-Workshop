
<x-layouts.app title="Students">

    <h1>Students</h1>

    <a href="{{ route('students.create') }}" class="btn">Create Student</a>

    <div class="form-group" style="margin-top: 20px; margin-bottom: 20px;">
        <label for="student-search" style="display: block; margin-bottom: 8px;">
            Search Students
        </label>

        <input
            type="search"
            id="student-search"
            placeholder="Search by student name..."
        >
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody id="student-table-body">
            <tr>
                <td colspan="5">Loading students...</td>
            </tr>
        </tbody>
    </table>

    <div style="margin-top: 20px; display: flex; align-items: center; gap: 15px;">

        <button type="button" id="previous-page" class="btn" disabled>
            Previous
        </button>

        <span id="page-info">Page 1 of 1</span>

        <button type="button" id="next-page" class="btn" disabled>
            Next
        </button>

    </div>

    <script>
        let currentStudentPage = 1;
        let lastStudentPage = 1;
        let studentController = null;
        let studentSearchTimeout;

        const studentSearch = document.querySelector('#student-search');
        const studentTableBody = document.querySelector('#student-table-body');
        const previousButton = document.querySelector('#previous-page');
        const nextButton = document.querySelector('#next-page');
        const pageInfo = document.querySelector('#page-info');

        // Fetch students from Laravel
        async function loadStudents(page = 1) {

            if (studentController) {
                studentController.abort();
            }

            studentController = new AbortController();

            try {
                const params = new URLSearchParams({
                    search: studentSearch.value,
                    page: page
                });

                const response = await fetch(
                    `{{ route('students.data') }}?${params.toString()}`,
                    {
                        headers: {
                            'Accept': 'application/json'
                        },
                        signal: studentController.signal
                    }
                );

                if (!response.ok) {
                    throw new Error('Failed to load students.');
                }

                const data = await response.json();

                currentStudentPage = data.current_page;
                lastStudentPage = data.last_page;

                renderStudents(data.students);
                updatePagination();

            } catch (error) {

                if (error.name === 'AbortError') {
                    return;
                }

                console.error('Student loading error:', error);

                studentTableBody.innerHTML = `
                    <tr>
                        <td colspan="5">
                            Unable to load students. Please try again.
                        </td>
                    </tr>
                `;
            }
        }

        // Display students in the table
        function renderStudents(students) {

            studentTableBody.innerHTML = '';

            if (students.length === 0) {
                studentTableBody.innerHTML = `
                    <tr>
                        <td colspan="5">No students found.</td>
                    </tr>
                `;
                return;
            }

            students.forEach(student => {
                studentTableBody.appendChild(buildTableRow(student));
            });
        }

        // Build each student table row
        function buildTableRow(student) {

            const row = document.createElement('tr');

            function createCell(value) {
                const cell = document.createElement('td');
                cell.textContent = value ?? '';
                return cell;
            }

            row.appendChild(createCell(student.id));
            row.appendChild(createCell(student.name));
            row.appendChild(createCell(student.email));
            row.appendChild(createCell(student.phone));

            const actionsCell = document.createElement('td');

            const viewLink = document.createElement('a');
            viewLink.href = `/students/${student.id}`;
            viewLink.textContent = 'View';

            const editLink = document.createElement('a');
            editLink.href = `/students/${student.id}/edit`;
            editLink.textContent = 'Edit';

            const deleteForm = document.createElement('form');
            deleteForm.action = `/students/${student.id}`;
            deleteForm.method = 'POST';
            deleteForm.style.display = 'inline';
            deleteForm.style.marginLeft = '8px';

            deleteForm.onsubmit = function () {
                return confirm('Are you sure you want to delete this student?');
            };

            const csrfToken = document.querySelector(
                'meta[name="csrf-token"]'
            )?.getAttribute('content');

            const tokenInput = document.createElement('input');
            tokenInput.type = 'hidden';
            tokenInput.name = '_token';
            tokenInput.value = csrfToken || '';

            const methodInput = document.createElement('input');
            methodInput.type = 'hidden';
            methodInput.name = '_method';
            methodInput.value = 'DELETE';

            const deleteButton = document.createElement('button');
            deleteButton.type = 'submit';
            deleteButton.className = 'btn';
            deleteButton.textContent = 'Delete';

            deleteForm.appendChild(tokenInput);
            deleteForm.appendChild(methodInput);
            deleteForm.appendChild(deleteButton);

            actionsCell.appendChild(viewLink);
            actionsCell.appendChild(document.createTextNode(' '));
            actionsCell.appendChild(editLink);
            actionsCell.appendChild(deleteForm);

            row.appendChild(actionsCell);

            return row;
        }

        // Update pagination buttons
        function updatePagination() {

            pageInfo.textContent =
                `Page ${currentStudentPage} of ${lastStudentPage}`;

            previousButton.disabled = currentStudentPage <= 1;
            nextButton.disabled = currentStudentPage >= lastStudentPage;
        }

        // Previous page
        previousButton.addEventListener('click', function () {
            if (currentStudentPage > 1) {
                loadStudents(currentStudentPage - 1);
            }
        });

        // Next page
        nextButton.addEventListener('click', function () {
            if (currentStudentPage < lastStudentPage) {
                loadStudents(currentStudentPage + 1);
            }
        });

        // Debounced student search
        studentSearch.addEventListener('input', function () {

            clearTimeout(studentSearchTimeout);

            studentSearchTimeout = setTimeout(() => {
                loadStudents(1);
            }, 300);

        });

        // Load students when page opens
        document.addEventListener('DOMContentLoaded', function () {
            loadStudents();
        });

    </script>

</x-layouts.app>
