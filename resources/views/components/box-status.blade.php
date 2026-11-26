@props(['device'])

@if ($device->isOnline())
    <x-chip tone="green">● Online</x-chip>
@elseif ($device->last_seen_at === null)
    <x-chip tone="gray">Never connected</x-chip>
@else
    <x-chip tone="amber">Offline - last seen {{ $device->lastSeenText() }}</x-chip>
@endif
