Hi {!! $name !!}, these tasks are overdue:

@foreach ($lines as $line)
- {!! $line !!}
@endforeach

Open your tasks: {{ url('/my-tasks') }}

You get this once a week. Turn it off in Settings → Notifications: {{ route('notifications') }}
