@extends('layouts.admin')

@section('content')
<div class="admin-head">
  <div>
    <p class="eyebrow">From the surface</p>
    <h1>THE <em>INBOX.</em></h1>
    <p>{{ $counts['new'] }} unread message{{ $counts['new'] === 1 ? '' : 's' }} · {{ $counts['all'] }} total</p>
  </div>
  <a class="btn btn-outline-plum" href="mailto:hello@rockbottom.ph">Open mail app <span aria-hidden="true">↗</span></a>
</div>

<div class="admin-toolbar">
  <nav class="admin-tabs" aria-label="Filter messages">
    <a class="{{ $filter === 'all' ? 'is-active' : '' }}" href="{{ route('admin.messages.index') }}">All <span>{{ $counts['all'] }}</span></a>
    <a class="{{ $filter === 'new' ? 'is-active' : '' }}" href="{{ route('admin.messages.index', ['status' => 'new']) }}">Unread <span>{{ $counts['new'] }}</span></a>
    <a class="{{ $filter === 'read' ? 'is-active' : '' }}" href="{{ route('admin.messages.index', ['status' => 'read']) }}">Read <span>{{ $counts['read'] }}</span></a>
  </nav>
</div>

@if ($messages->isNotEmpty())
  <div class="message-grid">
    @foreach ($messages as $message)
      <article class="message-card {{ $message->status === 'new' ? 'is-unread' : '' }}">
        <header class="message-card__head">
          <span class="avatar-mini">{{ rb_initials($message->name) }}</span>
          <div>
            <strong>{{ $message->name }}</strong>
            <a href="mailto:{{ $message->email }}">{{ $message->email }}</a>
          </div>
          <time datetime="{{ $message->created_at }}">{{ rb_date($message->created_at, 'M j, Y · g:i A') }}</time>
        </header>
        <p class="message-card__body">{!! nl2br(e($message->message)) !!}</p>
        <footer class="message-card__foot">
          <span class="status-pill status-pill--{{ $message->status === 'new' ? 'lime' : 'muted' }}">{{ $message->status === 'new' ? 'Unread' : 'Read' }}</span>
          <div class="message-card__actions">
            <a class="text-link" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: your note to RockBottom') }}">Reply ↗</a>
            <form method="post" action="{{ route('admin.messages.update') }}">
              @csrf
              <input type="hidden" name="message_id" value="{{ (int) $message->id }}">
              @if ($message->status === 'new')
                <button class="table-link" type="submit" name="action" value="read">Mark read</button>
              @else
                <button class="table-link" type="submit" name="action" value="unread">Mark unread</button>
              @endif
            </form>
            <form method="post" action="{{ route('admin.messages.update') }}">
              @csrf
              <input type="hidden" name="message_id" value="{{ (int) $message->id }}">
              <button class="table-link table-link--danger" type="submit" name="action" value="delete" data-confirm="Delete the message from {{ $message->name }}? This cannot be undone.">Delete</button>
            </form>
          </div>
        </footer>
      </article>
    @endforeach
  </div>
@else
  <section class="admin-panel">
    <div class="admin-empty">
      <p>{{ $filter === 'new' ? 'Nothing unread. The depths are quiet.' : 'No messages here yet.' }}</p>
    </div>
  </section>
@endif
@endsection
