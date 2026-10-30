Hi {!! $name !!},

@foreach ($groups as $heading => $lines)
{{ $heading }}
@foreach ($lines as $line)
- {!! $line !!}
@endforeach

@endforeach
Open your tasks: {{ url('/my-tasks') }}

You get this because due date reminders are on. Change them in Settings → Notifications: {{ route('notifications') }}
