Good morning {!! $name !!}, here is your day, {{ $date }}.

@foreach ($sections as $heading => $lines)
{{ $heading }}
@foreach ($lines as $line)
- {!! $line !!}
@endforeach

@endforeach
Open your tasks: {{ url('/my-tasks') }}

You get this once each working day. Turn it off in Settings → Notifications: {{ route('notifications') }}
