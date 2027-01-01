<div class="modal-content">
    <div class="modal-header">
        <h4 class="modal-title">{{ $customDish ? e($customDish->name) . ' — Description' : 'View Description' }}</h4>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
    <div class="modal-body">
        @if($customDish && !empty($customDish->description))
            <div class="form-group">
                {!! $customDish->description !!}
            </div>
        @else
            <p class="text-muted mb-0">No description available for this dish.</p>
        @endif
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
    </div>
</div>
