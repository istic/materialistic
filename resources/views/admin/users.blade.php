<x-layouts.app title="Users">
    <table class="w-full text-sm bg-white rounded shadow">
        <thead>
            <tr class="text-left border-b">
                <th class="p-2">Name</th>
                <th class="p-2">Email</th>
                <th class="p-2">Verified</th>
                <th class="p-2">Role</th>
                <th class="p-2">Pledges</th>
                <th class="p-2">Joined</th>
                <th class="p-2">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($users as $user)
                <tr class="border-b align-top">
                    <td class="p-2">{{ $user->name }}</td>
                    <td class="p-2">{{ $user->email }}</td>
                    <td class="p-2">{{ $user->email_verified_at ? 'Yes' : 'No' }}</td>
                    <td class="p-2">
                        <span class="rounded px-2 py-0.5 {{ $user->hasRole('admin') ? 'bg-amber-200' : 'bg-gray-200' }}">{{ $user->hasRole('admin') ? 'admin' : 'user' }}</span>
                    </td>
                    <td class="p-2">{{ $user->pledges_count }}</td>
                    <td class="p-2">{{ $user->created_at?->toDateString() }}</td>
                    <td class="p-2">
                        @if ($user->hasRole('admin'))
                            @if (! $user->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.users.revoke', $user) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="underline">Revoke admin</button>
                                </form>
                            @endif
                        @else
                            <form method="POST" action="{{ route('admin.users.grant', $user) }}">
                                @csrf
                                <button class="underline">Make admin</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
    {{ $users->links() }}
</x-layouts.app>
