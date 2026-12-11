@foreach (['success', 'error', 'info'] as $type)
    @if (session($type))
        <div class="rb-alert rb-alert--{{ $type }}" role="{{ $type === 'error' ? 'alert' : 'status' }}">
            <span>{{ session($type) }}</span>
            <button type="button" class="rb-alert__close" aria-label="Dismiss message" data-dismiss-alert>&times;</button>
        </div>
    @endif
@endforeach
