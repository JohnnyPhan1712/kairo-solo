{{ $invitation->inviter->name }} invited you to join "{{ $invitation->project->name }}" on Kairo as {{ $invitation->role === 'editor' ? 'an Editor' : 'a Viewer' }}.

Join the project:
{{ route('invitations.show', $invitation->token) }}

The link works once and expires on {{ $invitation->expires_at->format('M j, Y') }}. You can create an account when you open it.
