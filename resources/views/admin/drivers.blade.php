<section data-admin-page="drivers" data-title="Drivers" data-description="Keep regular and substitute driver information organized." hidden>
    <div id="drivers-directory-view">
        <div class="ts-toolbar justify-content-end"><button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#driver-dialog">+ Add New Driver</button></div>
        <div class="ts-metrics">
            <x-admin.metric label="Regular Drivers" :value="$metrics['regular_drivers']" note="Registered regular drivers" tone="primary" />
            <x-admin.metric label="Substitute Drivers" :value="$metrics['substitute_drivers']" note="Registered substitute drivers" />
            <x-admin.metric label="Active Profiles" :value="$metrics['active_drivers']" note="Drivers with active accounts" />
        </div>
        <x-admin.panel title="Driver Directory">
            <p class="ts-muted">Search drivers by name, email, username, or contact number.</p>
            <div class="ts-directory-filter">
                <label class="visually-hidden" for="driver-search">Search driver name, email, or contact</label>
                <input class="form-control" id="driver-search" type="search" placeholder="Search driver name, email, or contact…">
                <div class="ts-filter-buttons" role="group" aria-label="Driver type">
                    @foreach(['All', 'Regular', 'Substitute'] as $type)
                        <button class="btn {{ $loop->first ? 'btn-soft' : 'btn-white' }}" type="button" data-driver-type="{{ $type }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $type }}</button>
                    @endforeach
                </div>
            </div>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Driver directory">
                <table class="table ts-table">
                    <caption class="visually-hidden">Driver directory</caption>
                    <thead>
                        <tr>
                            <th scope="col">Driver Name</th>
                            <th scope="col">Email Address</th>
                            <th scope="col">Contact Number</th>
                            <th scope="col">Driver Type</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($drivers as $driver)
                            @php($driverUser = $driver->user->first())
                            @php($driverEmail = $driverUser?->email ?? '—')
                            @php($driverUsername = $driverUser?->username ?? '')
                            @php($isActive = $driver->status === 'active')
                            @php($historyRows = $driver->segments->sortByDesc('starts_at')->values()->map(fn ($seg) => [
                                'tricycle' => $seg->unit?->unit_number ?? '—',
                                'start_date' => $seg->starts_at->timezone('Asia/Manila')->format('M j, Y'),
                                'return_date' => $seg->ends_at->timezone('Asia/Manila')->format('M j, Y'),
                                'daily_rate' => '₱'.number_format((float) ($seg->unit?->daily_rate ?? 0), 2),
                                'status' => ucfirst($seg->assignment?->status === 'completed' ? 'Completed' : ($seg->assignment?->status ?? 'Scheduled')),
                            ]))
                            <tr data-driver-row data-type="{{ ucfirst($driver->driver_type) }}" data-search="{{ $driver->name }} {{ $driverEmail }} {{ $driverUsername }} {{ $driver->contact }}">
                                <th scope="row">{{ $driver->name }}</th>
                                <td>{{ $driverEmail }}</td>
                                <td>{{ $driver->contact ?: '—' }}</td>
                                <td>{{ ucfirst($driver->driver_type) }}</td>
                                <td><span class="ts-status {{ $isActive ? 'ts-status-active' : 'ts-status-warning' }}">{{ ucfirst($driver->status) }}</span></td>
                                <td>
                                    <div class="ts-driver-actions">
                                        <button class="btn btn-soft btn-sm"
                                            data-view-driver="true"
                                            data-profile="{{ $driver->name }}"
                                            data-contact="{{ $driver->contact ?: 'Not provided' }}"
                                            data-type="{{ ucfirst($driver->driver_type) }}"
                                            data-status="{{ ucfirst($driver->status) }}"
                                            data-username="{{ $driverUsername ?: '—' }}"
                                            data-email="{{ $driverEmail }}"
                                            data-assignments="{{ json_encode($historyRows, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_HEX_TAG) }}"
                                            type="button">View</button>
                                        <button class="btn btn-white btn-sm"
                                            data-edit-driver="true"
                                            data-update-url="{{ route('admin.drivers.update', $driver) }}"
                                            data-version="{{ hash('sha256', serialize($driver->only(['name', 'contact', 'driver_type']))) }}"
                                            data-profile="{{ $driver->name }}"
                                            data-contact="{{ $driver->contact }}"
                                            data-type="{{ ucfirst($driver->driver_type) }}"
                                            data-username="{{ $driverUsername }}"
                                            data-email="{{ $driverUser?->email ?? '' }}"
                                            type="button" data-bs-toggle="modal" data-bs-target="#edit-driver-dialog">Edit</button>
                                        <form method="post" action="{{ route('admin.drivers.toggle-status', $driver) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn {{ $isActive ? 'btn-outline-danger' : 'btn-outline-success' }} btn-sm" type="submit">{{ $isActive ? 'Deactivate' : 'Activate' }}</button>
                                        </form>
                                        <form method="post" action="{{ route('admin.drivers.archive', $driver) }}" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button class="btn btn-outline-danger btn-sm" type="submit">Archive</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="ts-empty" id="driver-empty">No drivers match these filters.</p>
        </x-admin.panel>
        <x-admin.panel title="Archived Drivers">
            <p class="ts-muted">Drivers archived from the active directory. Restore a driver to make their profile active in the directory again.</p>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Archived drivers">
                <table class="table ts-table">
                    <caption class="visually-hidden">Archived drivers</caption>
                    <thead>
                        <tr>
                            <th scope="col">Driver Name</th>
                            <th scope="col">Email Address</th>
                            <th scope="col">Contact Number</th>
                            <th scope="col">Driver Type</th>
                            <th scope="col">Archived Date</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($archivedDrivers as $archived)
                            @php($archivedUser = $archived->user->first())
                            <tr>
                                <th scope="row">{{ $archived->name }}</th>
                                <td>{{ $archivedUser?->email ?? '—' }}</td>
                                <td>{{ $archived->contact ?: '—' }}</td>
                                <td>{{ ucfirst($archived->driver_type) }}</td>
                                <td>{{ $archived->archived_at?->timezone('Asia/Manila')->format('M j, Y') ?? '—' }}</td>
                                <td>
                                    <form method="post" action="{{ route('admin.drivers.restore', $archived) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button class="btn btn-soft btn-sm" type="submit">Restore</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center ts-muted">No archived drivers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin.panel>
        <p class="ts-muted">Archived driver records are kept to preserve past assignments and payments.</p>
        <div class="ts-note"><h3>Helpful tip</h3><p>Choose a driver to view the profile and assignment history.</p></div>
    </div>

    <div id="driver-profile-view" hidden>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h2 class="h4 mb-1">Driver Profile</h2>
                <p class="ts-muted mb-0">Driver information and assignment history.</p>
            </div>
            <button id="driver-profile-back" class="btn btn-soft" type="button">Back to Drivers</button>
        </div>
        <x-admin.panel title="Personal Information">
            <div class="ts-form-grid">
                <div><div class="fw-semibold mb-1">Driver Name</div><div id="driver-view-name" class="ts-muted"></div></div>
                <div><div class="fw-semibold mb-1">Contact Number</div><div id="driver-view-contact" class="ts-muted"></div></div>
                <div><div class="fw-semibold mb-1">Driver Type</div><div id="driver-view-type" class="ts-muted"></div></div>
                <div><div class="fw-semibold mb-1">Account Status</div><div id="driver-view-status" class="ts-muted"></div></div>
                <div><div class="fw-semibold mb-1">Username</div><div id="driver-view-username" class="ts-muted"></div></div>
                <div><div class="fw-semibold mb-1">Email</div><div id="driver-view-email" class="ts-muted"></div></div>
            </div>
        </x-admin.panel>
        <x-admin.panel title="Assignment History">
            <div class="table-responsive" tabindex="0" role="region" aria-label="Driver assignment history">
                <table class="table ts-table">
                    <caption class="visually-hidden">Driver assignment history</caption>
                    <thead>
                        <tr>
                            <th scope="col">Tricycle</th>
                            <th scope="col">Start Date</th>
                            <th scope="col">Return Date</th>
                            <th scope="col">Daily Rate</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody id="driver-view-assignments">
                        <tr><td colspan="5" class="text-center ts-muted">No assignment history found.</td></tr>
                    </tbody>
                </table>
            </div>
        </x-admin.panel>
    </div>
</section>
