@if(session('success'))
    <div class="pa-alert pa-alert--success" role="status">
        @include('portal.auth.partials.icon', ['name' => 'check-circle'])
        <div class="pa-alert__body">{{ session('success') }}</div>
    </div>
@endif
@if(session('danger'))
    <div class="pa-alert pa-alert--danger" role="alert">
        @include('portal.auth.partials.icon', ['name' => 'alert'])
        <div class="pa-alert__body">{{ session('danger') }}</div>
    </div>
@endif
