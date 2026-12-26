@unless (auth()->user()->isAdmin())
  <p class="note">{{ __(match (true) {
      auth()->user()->isSupervisor() => 'ui.scope.supervisor',
      auth()->user()->manager_id !== null => 'ui.scope.technician',
      default => 'ui.scope.unassigned',
  }) }}</p>
@endunless
