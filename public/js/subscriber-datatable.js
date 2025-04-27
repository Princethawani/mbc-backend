
$(function() {
    // Initialize DataTables plugin
    var table = $('#DataTables_Table_0').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route("subscribers") }}',
            type: 'GET',
            data: function(d) {
                d.search = $('input[type="search"]').val();
                d.length = $('#DataTables_Table_0_length select').val();
            }
        },
        columns: [
            { data: 'id', name: 'id' },
            { data: 'name', name: 'name' },
            { data: 'phone', name: 'phone' },
            { data: 'city', name: 'city' },
            { data: 'country', name: 'country' },
            { data: 'subStartDate', name: 'subStartDate' },
            { data: 'subEndDate', name: 'subEndDate' },
            { data: 'subscriptionType', name: 'subscriptionType' }
        ],
        // Configure the pagination display
        language: {
            paginate: {
                previous: '<i class="ion-chevron-left"></i>',
                next: '<i class="ion-chevron-right"></i>'
            }
        },
        // Add class to the row for highlighting
        createdRow: function(row, data, dataIndex) {
            $(row).addClass('clickable-row');
        }
    });

    // Perform search on keyup
    $('input[type="search"]').on('keyup', function() {
        table.search(this.value).draw();
    });

    // Handle row click event
    $('#DataTables__Table_0 tbody').on('click', '.clickable-row', function() {
        // Redirect to subscriber details page or perform any other action
        var data = table.row(this).data();
        window.location.href = '{{ route("subscribers", ["id" => "#"]) }}' + '/' + data.id;
    });
});
