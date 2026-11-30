{{--
    Confirm-then-delete for any `.js-delete` button.
    Button attributes: data-url (required), data-method (GET|DELETE, default GET), data-name (shown in the prompt).
    Expects SweetAlert2 and jQuery to be loaded.
--}}
<script>
    $(function () {
        $(document).on('click', '.js-delete', function () {
            const button = $(this);
            const name = button.data('name') || 'this item';

            Swal.fire({
                title: 'Delete ' + name + '?',
                text: 'This cannot be undone.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                confirmButtonText: 'Delete',
                reverseButtons: true,
                showLoaderOnConfirm: true,
                allowOutsideClick: () => !Swal.isLoading(),
                preConfirm: () => $.ajax({
                    url: button.data('url'),
                    type: button.data('method') || 'GET',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                }).catch(xhr => {
                    Swal.showValidationMessage((xhr.responseJSON && xhr.responseJSON.error) || 'Could not delete. Please try again.');
                })
            }).then(result => {
                if (!result.isConfirmed || !result.value) return;
                Swal.fire({
                    title: 'Deleted',
                    text: result.value.message || 'Deleted successfully.',
                    icon: 'success',
                    timer: 1200,
                    showConfirmButton: false
                }).then(() => location.reload());
            });
        });
    });
</script>
