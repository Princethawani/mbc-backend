@extends('layouts.app')

@section('title', env('APP_NAME').": Programs")

@section('vendor-css')
    <link rel="stylesheet" href="{{ asset('') }}cms/vendor/libs/sweetalert2/sweetalert2.css" />
@endsection

@section('page-css')
    <link rel="stylesheet" href="{{asset('')}}cms/vendor/css/pages/card-analytics.css" />
@endsection

@section('content')
    <div class="card shadow-lg border-0 rounded-lg">
        <h5 class="card-header bg-dark text-white text-center"> <i class="bx bx-comment"></i> Programs with Most Comments</h5>
        <div class="card-body p-4">
            <!-- Search Bar -->
            <div class="mb-3 position-relative">
                <i class="fas fa-search position-absolute text-muted" style="top: 50%; left: 15px; transform: translateY(-50%);"></i>
                <input type="text" id="searchInput" class="form-control pl-4" placeholder="Search by program title..." style="padding-left: 35px;">
            </div>

            <!-- Export Button -->
{{--            <div class="mb-3">--}}
{{--                <a href="{{ route('export.programs') }}" class="btn btn-success">Export to Excel</a>--}}
{{--            </div>--}}

            <!-- Table for displaying programs with most comments -->
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="thead-dark">
                    <tr>
                        <th>Program ID</th>
                        <th>Channel</th>
                        <th>Number of Comments</th>
{{--                        <th>Actions</th>--}}
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($programsWithMostComments as $program)
                        <tr>
                            <td>{{ $program->programId }}</td>
                            <td>{{ $program->channel }}</td>
                            <td>{{ $program->comment_count }}</td>
{{--                            <td>--}}
{{--                                <!-- Button to View Comments -->--}}
{{--                                <button class="btn btn-info view-comments" data-program-id="{{ $program->programId }}">View Comments</button>--}}
{{--                            </td>--}}
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Modal to show comments -->
            <div class="modal fade" id="commentsModal" tabindex="-1" aria-labelledby="commentsModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="commentsModalLabel">Program Comments</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" id="commentsList">
                            <!-- Comments will be dynamically loaded here -->
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection

@section('vendor-js')
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.6/dist/umd/popper.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.min.js"></script>

    <script>
        // Search functionality for filtering table rows
        document.getElementById("searchInput").addEventListener("keyup", function(){
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('table tbody tr');

            rows.forEach(row => {
                const channel = row.cells[1].textContent.toLowerCase();
                row.style.display = channel.includes(filter) ? 'table-row' : 'none';
            });
        });

        // Handle the "View Comments" button click event
        document.querySelectorAll('.view-comments').forEach(button => {
            button.addEventListener('click', function() {
                const programId = this.getAttribute('data-program-id');

                // Fetch comments via AJAX
                fetch(`/programs/comments/${programId}`)
                    .then(response => response.json())
                    .then(data => {
                        // Display comments in modal
                        const commentsList = document.getElementById('commentsList');
                        commentsList.innerHTML = '';  // Clear existing comments

                        data.forEach(comment => {
                            const commentElement = document.createElement('div');
                            commentElement.innerHTML = `
                                <p><strong>${comment.user_name}</strong> commented on <em>${comment.created_at}</em>:</p>
                                <p>${comment.content}</p>
                                <hr>
                            `;
                            commentsList.appendChild(commentElement);
                        });

                        // Show modal
                        const modal = new bootstrap.Modal(document.getElementById('commentsModal'));
                        modal.show();
                    });
            });
        });
    </script>
@endsection
