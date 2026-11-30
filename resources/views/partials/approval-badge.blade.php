{{--
    Approval state of a content item; nothing is shown once it's approved.
    @param string|null $status   the item's approval_status
    @param \App\Models\ApprovalRequest|null $approval  latest request (for the rejection reason)
--}}
@if(!empty($status) && $status !== 'approved')
    @php [$badgeClass, $badgeLabel] = \App\Services\Approvals::badge($status); @endphp
    <span class="badge {{ $badgeClass }}"
          @if($status === 'rejected' && optional($approval ?? null)->review_comment) title="{{ $approval->review_comment }}" @endif>
        <i class="bx {{ $status === 'rejected' ? 'bx-undo' : 'bx-time-five' }} me-1"></i>{{ $badgeLabel }}
    </span>
    @if($status === 'rejected' && optional($approval ?? null)->review_comment)
        <small class="d-block text-danger mt-1"><i class="bx bx-message-detail me-1"></i>{{ \Illuminate\Support\Str::limit($approval->review_comment, 140) }}</small>
    @endif
@endif
