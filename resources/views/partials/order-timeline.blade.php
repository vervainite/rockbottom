@php
    $timelineStatus = (string) $order->status;
    $timelineFlow = rb_status_flow();
    $timelineIndex = array_search($timelineStatus, $timelineFlow, true);
    $timelineNotes = [
        'Pending'    => 'Order received',
        'Processing' => 'Packing your treasures',
        'Shipped'    => 'On its way to you',
        'Delivered'  => 'Treasure delivered',
    ];
@endphp
@if ($timelineStatus === 'Cancelled')
  <div class="status-cancelled" role="status">
    <span aria-hidden="true">×</span>
    <div><strong>This order was cancelled.</strong><p>Any reserved stock has been returned to the collection. Payment was not collected.</p></div>
  </div>
@else
  <ol class="order-timeline" aria-label="Order status: {{ $timelineStatus }}">
    @foreach ($timelineFlow as $i => $step)
      @php
        $isDone = $timelineIndex !== false && $i < $timelineIndex;
        $isCurrent = $timelineIndex !== false && $i === $timelineIndex;
      @endphp
      <li class="{{ $isDone ? 'is-done' : '' }} {{ $isCurrent ? 'is-current' : '' }}">
        <span class="order-timeline__dot" aria-hidden="true">{{ $isDone ? '✓' : ($i + 1) }}</span>
        <div>
          <strong>{{ $step }}</strong>
          <small>{{ $timelineNotes[$step] }}</small>
        </div>
      </li>
    @endforeach
  </ol>
@endif
