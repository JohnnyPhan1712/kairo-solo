Hi {!! $name !!}, here is what is new for you:

@foreach ($lines as $line)
- {!! $line !!}
@endforeach

Open your tasks: {{ url('/my-tasks') }}

You get these in one email at most every 2 hours. Turn them off in Settings → Notifications: {{ route('notifications') }}
