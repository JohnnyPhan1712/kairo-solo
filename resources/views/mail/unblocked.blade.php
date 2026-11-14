Hi {!! $name !!},

{!! $by !!} finished "{!! $done !!}", so "{!! $task !!}"{!! $project ? ' in '.$project : '' !!} is no longer waiting on anything. You can start it now.

Open the task: {{ $url }}

Settings → Notifications: {{ route('notifications') }}
