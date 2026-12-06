@extends('layouts.app')

@section('title', session('locale', 'id') == 'en' ? 'Shipment Tracking - CargoTrace' : 'Pelacakan Pengiriman - CargoTrace')
@section('portal_label', 'Shipment Tracking & Visibility')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <style>
        #route-map {
            height: 380px;
            width: 100%;
            z-index: 1;
        }
    </style>
@endpush

@section('content')
    @php
        $locale = session('locale', 'id');
        $statusRaw = strtoupper(str_replace(' ', '_', $shipment->status ?? 'CREATED'));
        $isDelivered = $statusRaw === 'DELIVERED';
        $isInTransit = $statusRaw === 'IN_TRANSIT';
        $badgeClass = match (true) {
            $isDelivered => 'bg-emerald-50 text-emerald-800 border-emerald-200',
            $isInTransit => 'bg-navy-50 text-navy-900 border-navy-200',
            default => 'bg-slate-100 text-slate-700 border-slate-200',
        };

        $isDelayed = (bool) ($delayInfo['is_delayed'] ?? false);
        $delayHours = (int) ($delayInfo['delay_hours'] ?? 0);
        $delaySeverity = $delayInfo['severity'] ?? 'ON_TIME';
        $delayReason = $delayInfo['reason'] ?? '-';
        $lifecycleSteps = config('cargotrace.statuses', ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED']);
        $currentStepIndex = array_search($statusRaw, $lifecycleSteps, true);
        $currentStepIndex = $currentStepIndex === false ? 0 : $currentStepIndex;
    @endphp

    <!-- Shipment Header & 5-Stage Lifecycle Stepper -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 border-l-4 border-l-navy-900 space-y-6">
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-xs font-mono font-bold uppercase tracking-wider bg-navy-900 text-white px-3 py-1 rounded-lg">
                        {{ $shipment->shipment_number }}
                    </span>
                    <span class="text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full border {{ $badgeClass }}">
                        {{ $statusRaw }}
                    </span>
                    @if($isDelayed)
                        <span class="text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full border bg-rose-50 text-rose-800 border-rose-200">
                            ⏰ DELAYED (+{{ $delayHours }}H • {{ $delaySeverity }})
                        </span>
                    @else
                        <span class="text-xs font-bold uppercase tracking-wider px-3 py-1 rounded-full border bg-emerald-50 text-emerald-800 border-emerald-200">
                            ✓ ON SCHEDULE
                        </span>
                    @endif
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-navy-900 tracking-tight">
                    {{ $shipment->originLocation->name ?? '-' }}
                    <span class="text-navy-600 mx-2">→</span>
                    {{ $shipment->destinationLocation->name ?? '-' }}
                </h1>

                <p class="text-slate-600 text-sm">
                    {{ $locale === 'en' ? 'Carrier:' : 'Armada / Carrier:' }}
                    <strong class="text-navy-900">{{ $shipment->carrier->name ?? '-' }}</strong>
                    @if(!empty($shipment->carrier->code))
                        <span class="text-xs font-mono text-slate-500">({{ $shipment->carrier->code }})</span>
                    @endif
                    <span class="mx-2 text-slate-300">|</span>
                    {{ $locale === 'en' ? 'Current Location:' : 'Lokasi Terkini:' }}
                    <strong class="text-navy-900">{{ $currentLocation ?? '-' }}</strong>
                </p>
            </div>

            <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 min-w-[260px] space-y-1.5 text-sm">
                <div class="flex justify-between gap-4">
                    <span class="text-slate-500">{{ $locale === 'en' ? 'Departure:' : 'Keberangkatan:' }}</span>
                    <span class="font-semibold text-navy-900 font-mono">{{ $shipment->expected_departure_date ?? '-' }}</span>
                </div>
                <div class="flex justify-between gap-4">
                    <span class="text-slate-500">Expected ETA:</span>
                    <span class="font-semibold text-navy-900 font-mono">{{ $shipment->expected_arrival_date ?? '-' }}</span>
                </div>
                @if($shipment->estimated_arrival_at)
                    <div class="flex justify-between gap-4">
                        <span class="text-slate-500">Revised ETA:</span>
                        <span class="font-semibold text-amber-800 font-mono">{{ $shipment->estimated_arrival_at->format('Y-m-d H:i') }}</span>
                    </div>
                @endif
                <div class="flex justify-between gap-4">
                    <span class="text-slate-500">{{ $locale === 'en' ? 'Cargo:' : 'Muatan:' }}</span>
                    <span class="font-semibold text-navy-900 text-right">{{ $shipment->cargo_type ?? '-' }}</span>
                </div>
            </div>
        </div>

        <!-- 5-Stage Lifecycle Stepper -->
        <div class="grid grid-cols-5 gap-2 pt-3 border-t border-slate-100">
            @foreach($lifecycleSteps as $idx => $step)
                @php $reached = $idx <= $currentStepIndex; @endphp
                <div class="text-center">
                    <div class="h-2 rounded-full transition {{ $reached ? 'bg-navy-900' : 'bg-slate-200' }}"></div>
                    <p class="mt-2 text-[11px] font-mono font-bold {{ $reached ? 'text-navy-900' : 'text-slate-400' }}">
                        {{ $step }}
                    </p>
                </div>
            @endforeach
        </div>
    </section>

    <!-- ETA & Delay Rule Evaluation -->
    <section class="rounded-2xl p-5 border shadow-sm {{ $isDelayed ? 'border-rose-200 bg-rose-50/70' : 'border-emerald-200 bg-emerald-50/60' }} flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
                <span>{{ $isDelayed ? '🚨' : '⏱️' }}</span>
                <h2 class="text-sm font-bold uppercase tracking-wider {{ $isDelayed ? 'text-rose-900' : 'text-emerald-900' }}">
                    {{ $locale === 'en' ? 'ETA & Delay Rule Evaluation' : 'Evaluasi Ketepatan Waktu & Aturan Delay' }}
                </h2>
                <span class="text-[11px] font-mono font-bold px-2.5 py-0.5 rounded-full {{ $isDelayed ? 'bg-rose-200 text-rose-950' : 'bg-emerald-200 text-emerald-950' }}">
                    {{ $isDelayed ? 'DELAYED (' . $delaySeverity . ' • ' . $delayHours . 'h)' : 'ON TIME' }}
                </span>
            </div>
            <p class="text-sm {{ $isDelayed ? 'text-rose-900' : 'text-emerald-900' }}">{{ $delayReason }}</p>
        </div>
        <div class="text-xs font-mono text-slate-600 bg-white border border-slate-200 px-3.5 py-2 rounded-xl shrink-0">
            Rule: 0–{{ $delayInfo['thresholds']['low_max_hours'] ?? 6 }}h LOW • &gt;{{ $delayInfo['thresholds']['low_max_hours'] ?? 6 }}–{{ $delayInfo['thresholds']['medium_max_hours'] ?? 24 }}h MEDIUM • &gt;{{ $delayInfo['thresholds']['medium_max_hours'] ?? 24 }}h HIGH
        </div>
    </section>

    <!-- Operations Workbench (Operator & Admin) -->
    @if(auth()->check() && in_array(auth()->user()->role, ['operator', 'admin'], true))
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Status Transition -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
                <h3 class="text-base font-bold text-navy-900 flex items-center gap-2">
                    <span>🔄</span>
                    <span>{{ $locale === 'en' ? 'Update Shipment Status' : 'Perbarui Status Pengiriman' }}</span>
                </h3>

                @if($isDelivered || empty($allowedNextStatuses))
                    <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 space-y-1.5">
                        <p class="text-xs font-bold uppercase text-emerald-900 flex items-center gap-1.5">
                            <span>🔒</span>
                            <span>{{ $locale === 'en' ? 'Terminal Status Locked' : 'Status Terminal Terkunci' }}</span>
                        </p>
                        <p class="text-xs text-emerald-800 leading-relaxed">
                            {{ $locale === 'en'
                                ? 'This shipment has reached DELIVERED status and cannot be reverted.'
                                : 'Pengiriman ini sudah berstatus DELIVERED (final) sehingga tidak dapat dikembalikan ke status sebelumnya.' }}
                        </p>
                    </div>
                @else
                    <form action="{{ route('operator.shipments.status', $shipment->id) }}" method="POST" class="space-y-3">
                        @csrf
                        <p class="text-xs text-slate-600">
                            Status saat ini: <strong class="font-mono text-navy-900">{{ $statusRaw }}</strong>
                        </p>
                        <select name="status" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-navy-900 focus:outline-none focus:border-navy-700">
                            @foreach($allowedNextStatuses as $nextStatus)
                                <option value="{{ $nextStatus }}">{{ $nextStatus }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="w-full bg-navy-900 hover:bg-navy-800 text-white py-2.5 rounded-xl text-sm font-semibold shadow-sm transition">
                            {{ $locale === 'en' ? 'Advance Status' : 'Simpan Transisi Status' }}
                        </button>
                    </form>
                @endif
            </div>

            <!-- Add Tracking Event -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
                <h3 class="text-base font-bold text-navy-900 flex items-center gap-2">
                    <span>➕</span>
                    <span>{{ $locale === 'en' ? 'Add Tracking Event' : 'Tambah Catatan Pergerakan (Tracking Event)' }}</span>
                </h3>
                <form action="{{ route('operator.shipments.events', $shipment->id) }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @csrf
                    <input type="text" name="title" required placeholder="{{ $locale === 'en' ? 'Event status/title (e.g. Vessel Departed)' : 'Status / judul event (mis. Vessel Departed)' }}"
                        class="rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:border-navy-700">

                    <input type="text" name="location_name" placeholder="{{ $locale === 'en' ? 'Port / Location name' : 'Nama Lokasi / Pelabuhan' }}"
                        class="rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:border-navy-700">

                    <input type="number" step="0.000001" name="latitude" placeholder="Latitude (opsional)"
                        class="rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:border-navy-700">

                    <input type="number" step="0.000001" name="longitude" placeholder="Longitude (opsional)"
                        class="rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:border-navy-700">

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Waktu Kejadian (Occurred At)</label>
                        <input type="datetime-local" name="occurred_at" class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3.5 py-2 text-sm focus:outline-none focus:border-navy-700">
                    </div>

                    <div>
                        <label class="block text-[11px] font-semibold text-slate-500 mb-1">Revisi ETA (Opsional)</label>
                        <input type="datetime-local" name="estimated_arrival_at" class="w-full rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3.5 py-2 text-sm focus:outline-none focus:border-navy-700">
                    </div>

                    <input type="text" name="description" placeholder="{{ $locale === 'en' ? 'Detailed checkpoint notes...' : 'Keterangan detail pergerakan...' }}"
                        class="md:col-span-2 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:border-navy-700">

                    <div class="md:col-span-2 flex justify-end">
                        <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition">
                            {{ $locale === 'en' ? 'Record Event' : 'Catat Pergerakan' }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Report Exception -->
            <div class="lg:col-span-3 bg-white rounded-2xl border border-amber-200 shadow-sm p-6 space-y-4">
                <h3 class="text-base font-bold text-amber-900 flex items-center gap-2">
                    <span>⚠️</span>
                    <span>{{ $locale === 'en' ? 'Report Operational Exception' : 'Catat Kendala Operasional (Exception)' }}</span>
                </h3>
                <form action="{{ route('operator.shipments.exceptions', $shipment->id) }}" method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-3">
                    @csrf
                    <select name="exception_type" required class="rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-slate-800 focus:outline-none focus:border-navy-700">
                        @foreach(config('cargotrace.exception_types', ['CUSTOMS_HOLD', 'WEATHER_DELAY', 'PORT_CONGESTION', 'DAMAGED', 'MISROUTED', 'DOCUMENTATION_ISSUE']) as $excType)
                            <option value="{{ $excType }}">{{ $excType }}</option>
                        @endforeach
                    </select>

                    <select name="severity" required class="rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-slate-800 focus:outline-none focus:border-navy-700">
                        @foreach(config('cargotrace.exception_severities', ['LOW', 'MEDIUM', 'HIGH']) as $sev)
                            <option value="{{ $sev }}" {{ $sev === 'MEDIUM' ? 'selected' : '' }}>{{ $sev }}</option>
                        @endforeach
                    </select>

                    <button type="submit" class="bg-amber-600 hover:bg-amber-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-sm transition">
                        {{ $locale === 'en' ? 'Submit Exception' : 'Simpan Kendala' }}
                    </button>

                    <input type="text" name="description" required placeholder="{{ $locale === 'en' ? 'Describe the issue and impact on shipment...' : 'Jelaskan detail kendala dan dampaknya terhadap pengiriman...' }}"
                        class="md:col-span-3 rounded-xl border border-slate-300 bg-slate-50 focus:bg-white px-3.5 py-2.5 text-sm focus:outline-none focus:border-navy-700">
                </form>
            </div>
        </section>
    @endif

    <!-- Specs & Destination Weather -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
            <h3 class="text-base font-bold text-navy-900 flex items-center gap-2">
                <span>📦</span>
                <span>{{ $locale === 'en' ? 'Shipment & Cargo Specifications' : 'Spesifikasi Pengiriman & Detail Barang' }}</span>
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                    <p class="text-[11px] uppercase font-bold text-slate-500">{{ $locale === 'en' ? 'Origin' : 'Pelabuhan Asal' }}</p>
                    <p class="text-sm font-bold text-navy-900 mt-1">{{ $shipment->originLocation->name ?? '-' }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $shipment->originLocation->city ?? '' }}{{ !empty($shipment->originLocation->country) ? ', ' . $shipment->originLocation->country : '' }}</p>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                    <p class="text-[11px] uppercase font-bold text-slate-500">{{ $locale === 'en' ? 'Destination' : 'Pelabuhan Tujuan' }}</p>
                    <p class="text-sm font-bold text-navy-900 mt-1">{{ $shipment->destinationLocation->name ?? '-' }}</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $shipment->destinationLocation->city ?? '' }}{{ !empty($shipment->destinationLocation->country) ? ', ' . $shipment->destinationLocation->country : '' }}</p>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                    <p class="text-[11px] uppercase font-bold text-slate-500">{{ $locale === 'en' ? 'Weight' : 'Berat Kargo' }}</p>
                    <p class="text-lg font-extrabold text-navy-900 mt-1">{{ number_format((float) ($shipment->weight ?? 0), 2) }} <span class="text-xs font-semibold">kg</span></p>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                    <p class="text-[11px] uppercase font-bold text-slate-500">{{ $locale === 'en' ? 'Volume' : 'Volume Kargo' }}</p>
                    <p class="text-lg font-extrabold text-navy-900 mt-1">{{ number_format((float) ($shipment->volume ?? 0), 2) }} <span class="text-xs font-semibold">m³</span></p>
                </div>
            </div>

            @if($shipment->items && $shipment->items->count() > 0)
                <div class="border-t border-slate-100 pt-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                        {{ $locale === 'en' ? 'Shipment Items Manifest' : 'Daftar Item Barang (Shipment Items)' }}
                    </h4>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-navy-50 text-navy-900 uppercase">
                                    <th class="p-3 rounded-l-lg">Item</th>
                                    <th class="p-3">SKU</th>
                                    <th class="p-3">Qty</th>
                                    <th class="p-3">Weight</th>
                                    <th class="p-3 rounded-r-lg">Notes</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($shipment->items as $item)
                                    <tr>
                                        <td class="p-3 font-semibold text-slate-900">{{ $item->item_name }}</td>
                                        <td class="p-3 font-mono text-slate-500">{{ $item->sku ?? '-' }}</td>
                                        <td class="p-3 font-semibold">{{ $item->quantity }}</td>
                                        <td class="p-3">{{ $item->weight ? number_format((float) $item->weight, 2).' kg' : '-' }}</td>
                                        <td class="p-3 text-slate-500">{{ $item->description ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>

        <!-- Weather -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
            <div>
                <h3 class="text-base font-bold text-navy-900 flex items-center gap-2">
                    <span>🌤️</span>
                    <span>{{ $locale === 'en' ? 'Destination Weather' : 'Cuaca Pelabuhan Tujuan' }}</span>
                </h3>
                <p class="text-xs text-slate-500 mt-1">
                    {{ $shipment->destinationLocation->name ?? '-' }}
                    @if(!empty($shipment->destinationLocation->latitude) && !empty($shipment->destinationLocation->longitude))
                        <span class="font-mono">({{ $shipment->destinationLocation->latitude }}, {{ $shipment->destinationLocation->longitude }})</span>
                    @endif
                </p>
            </div>

            @if(!empty($weather) && is_array($weather))
                <div class="mt-4 bg-navy-50/70 border border-navy-100 rounded-xl p-4 space-y-2">
                    <div class="flex items-baseline justify-between gap-2">
                        <span class="text-3xl font-extrabold text-navy-900">{{ $weather['temp'] ?? '-' }}</span>
                        <span class="text-xs font-bold uppercase px-2.5 py-1 rounded-full bg-navy-900 text-white">
                            {{ $weather['condition'] ?? 'Unavailable' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600">{{ $weather['description'] ?? '' }}</p>
                    @if(!empty($weather['wind_speed']))
                        <p class="text-xs text-slate-600">
                            {{ $locale === 'en' ? 'Wind Speed:' : 'Kecepatan Angin:' }}
                            <strong class="text-navy-900">{{ $weather['wind_speed'] }} km/h</strong>
                        </p>
                    @endif
                    <p class="text-[10px] text-slate-400 pt-2 border-t border-navy-100">
                        Source: {{ $weather['source'] ?? 'Weather API' }} • Informational only (not used as delay prediction proof).
                    </p>
                </div>
            @endif
        </div>
    </section>

    <!-- Map -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <h3 class="text-base font-bold text-navy-900 flex items-center gap-2">
                <span>🗺️</span>
                <span>{{ $locale === 'en' ? 'Global Maritime Route & Tracking Points Map' : 'Peta Rute & Titik Tracking Pengiriman' }}</span>
            </h3>
            <div class="flex flex-wrap items-center gap-4 text-xs font-semibold text-slate-600">
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-600 inline-block"></span> Origin</span>
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-navy-700 inline-block"></span> Tracking Point</span>
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span> Exception</span>
                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-rose-600 inline-block"></span> Destination</span>
            </div>
        </div>

        <div id="route-map" class="rounded-xl border border-slate-200 overflow-hidden"></div>
    </section>

    <!-- Timeline & Exceptions -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Timeline -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h3 class="text-base font-bold text-navy-900 mb-5 flex items-center gap-2">
                <span>🧭</span>
                <span>{{ $locale === 'en' ? 'Tracking Events Timeline' : 'Linimasa Pergerakan (Tracking Events)' }}</span>
            </h3>

            @if(isset($shipment->trackingEvents) && $shipment->trackingEvents->count() > 0)
                <div class="space-y-4 border-l-2 border-navy-200 ml-2.5 pl-5">
                    @foreach($shipment->trackingEvents as $event)
                        @php
                            $isExcEvent = (bool) ($event->is_exception ?? false) || str_starts_with(strtoupper((string) $event->status), 'EXCEPTION:');
                            $eventTime = $event->occurred_at ?? $event->created_at;
                        @endphp
                        <div class="relative rounded-xl p-4 border {{ $isExcEvent ? 'bg-amber-50/70 border-amber-200' : 'bg-slate-50/70 border-slate-200' }}">
                            <span class="w-3.5 h-3.5 {{ $isExcEvent ? 'bg-amber-600' : 'bg-navy-900' }} border-2 border-white rounded-full absolute -left-[27px] top-5 shadow-sm"></span>
                            <div class="flex flex-wrap justify-between items-start gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px] font-mono font-bold px-2 py-0.5 rounded {{ $isExcEvent ? 'bg-amber-200 text-amber-950' : 'bg-navy-100 text-navy-900' }}">
                                        {{ $isExcEvent ? 'EXCEPTION' : 'NORMAL' }}
                                    </span>
                                    <h4 class="font-bold {{ $isExcEvent ? 'text-amber-950' : 'text-navy-900' }} text-sm">{{ $event->status }}</h4>
                                </div>
                                @if(!empty($eventTime))
                                    <span class="text-xs font-mono text-slate-500">
                                        {{ is_object($eventTime) ? $eventTime->format('d M Y H:i') : $eventTime }}
                                    </span>
                                @endif
                            </div>
                            @if(!empty($event->location_description))
                                <p class="text-xs font-semibold text-navy-700 mt-1">
                                    📍 {{ $event->location_description }}
                                    @if($event->latitude !== null && $event->longitude !== null)
                                        <span class="font-mono text-slate-400">({{ $event->latitude }}, {{ $event->longitude }})</span>
                                    @endif
                                </p>
                            @endif
                            @if(!empty($event->description))
                                <p class="text-sm text-slate-600 mt-1.5">{{ $event->description }}</p>
                            @endif
                            @if(!empty($event->creator->name))
                                <p class="text-[11px] text-slate-400 mt-2">
                                    {{ $locale === 'en' ? 'Recorded by:' : 'Dicatat oleh:' }} {{ $event->creator->name }}
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-6 text-center text-sm text-slate-500">
                    {{ $locale === 'en' ? 'No tracking events recorded yet.' : 'Belum ada catatan linimasa pergerakan.' }}
                </div>
            @endif
        </div>

        <!-- Exceptions -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <h3 class="text-base font-bold text-navy-900 mb-5 flex items-center gap-2">
                <span>⚠️</span>
                <span>{{ $locale === 'en' ? 'Operational Exceptions' : 'Kendala Operasional (Exceptions)' }}</span>
            </h3>

            @if(isset($shipment->exceptions) && $shipment->exceptions->count() > 0)
                <div class="space-y-4">
                    @foreach($shipment->exceptions as $exc)
                        @php
                            $excStatus = strtoupper((string) ($exc->status ?? 'OPEN'));
                            $statusBadge = match ($excStatus) {
                                'RESOLVED' => 'bg-emerald-100 text-emerald-900',
                                'INVESTIGATING' => 'bg-navy-100 text-navy-900',
                                default => 'bg-rose-100 text-rose-900',
                            };
                        @endphp
                        <div class="bg-slate-50/80 border border-slate-200 rounded-xl p-4 space-y-2">
                            <div class="flex flex-wrap justify-between items-center gap-2">
                                <h4 class="font-bold text-navy-900 text-sm">
                                    {{ $exc->exception_type }}
                                    <span class="ml-1 text-[10px] font-mono bg-white border border-slate-200 text-slate-700 px-2 py-0.5 rounded">{{ $exc->severity }}</span>
                                </h4>
                                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ $statusBadge }}">
                                    {{ $excStatus }}
                                </span>
                            </div>
                            @if(!empty($exc->description))
                                <p class="text-sm text-slate-700">{{ $exc->description }}</p>
                            @endif
                            @if(!empty($exc->resolution_notes))
                                <p class="text-xs text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg p-2.5">
                                    <strong>Resolution:</strong> {{ $exc->resolution_notes }}
                                </p>
                            @endif
                            <div class="text-[11px] font-mono text-slate-500 flex flex-wrap gap-3">
                                <span>Detected: {{ $exc->detected_at ? $exc->detected_at->format('d M Y H:i') : ($exc->created_at?->format('d M Y H:i') ?? '-') }}</span>
                                @if($exc->resolved_at)
                                    <span>Resolved: {{ $exc->resolved_at->format('d M Y H:i') }}</span>
                                @endif
                            </div>

                            @if(auth()->check() && in_array(auth()->user()->role, ['operator', 'admin'], true) && $excStatus !== 'RESOLVED')
                                <form action="{{ route('exceptions.status', $exc->id) }}" method="POST" class="pt-2.5 border-t border-slate-200 flex flex-wrap gap-2 items-center">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                        @if($excStatus === 'OPEN')
                                            <option value="INVESTIGATING">INVESTIGATING</option>
                                        @endif
                                        <option value="RESOLVED">RESOLVED</option>
                                    </select>
                                    <input type="text" name="resolution_notes" placeholder="Catatan penanganan..." class="flex-1 min-w-[140px] rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                    <button type="submit" class="bg-navy-900 hover:bg-navy-800 text-white px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                                        Update
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-6 text-center text-sm text-emerald-800 font-medium">
                    {{ $locale === 'en' ? 'No operational exceptions reported. Shipment is running smoothly.' : 'Tidak ada kendala operasional yang dilaporkan.' }}
                </div>
            @endif
        </div>
    </section>

    @php
        $mapPoints = $shipment->trackingEvents
            ->filter(fn ($ev) => $ev->latitude !== null && $ev->longitude !== null)
            ->map(fn ($ev) => [
                'lat' => (float) $ev->latitude,
                'lng' => (float) $ev->longitude,
                'status' => (string) $ev->status,
                'location' => (string) $ev->location_description,
                'time' => ($ev->occurred_at ?? $ev->created_at)?->format('d M Y H:i') ?? '-',
                'is_exception' => (bool) $ev->is_exception,
            ])
            ->values();
    @endphp
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const originLat = {{ (float) ($shipment->originLocation->latitude ?? -6.1045) }};
        const originLng = {{ (float) ($shipment->originLocation->longitude ?? 106.8803) }};
        const destLat = {{ (float) ($shipment->destinationLocation->latitude ?? 1.29027) }};
        const destLng = {{ (float) ($shipment->destinationLocation->longitude ?? 103.851959) }};

        const originName = @json($shipment->originLocation->name ?? 'Origin Port');
        const destName = @json($shipment->destinationLocation->name ?? 'Destination Port');
        const trackingPoints = {{ \Illuminate\Support\Js::from($mapPoints) }};

        const map = L.map('route-map', {
            scrollWheelZoom: false
        }).setView([(originLat + destLat) / 2, (originLng + destLng) / 2], 4);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);

        L.circleMarker([originLat, originLng], {
            radius: 9,
            fillColor: '#059669',
            color: '#ffffff',
            weight: 2.5,
            opacity: 1,
            fillOpacity: 0.95
        }).addTo(map).bindPopup('<strong>Origin:</strong> ' + originName);

        L.circleMarker([destLat, destLng], {
            radius: 9,
            fillColor: '#e11d48',
            color: '#ffffff',
            weight: 2.5,
            opacity: 1,
            fillOpacity: 0.95
        }).addTo(map).bindPopup('<strong>Destination:</strong> ' + destName);

        const routeCoords = [[originLat, originLng]];

        trackingPoints.forEach(function (pt) {
            routeCoords.push([pt.lat, pt.lng]);
            L.circleMarker([pt.lat, pt.lng], {
                radius: 7,
                fillColor: pt.is_exception ? '#f59e0b' : '#1c3a75',
                color: '#ffffff',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.95
            }).addTo(map).bindPopup(
                '<strong>' + pt.status + '</strong><br>' +
                'Lokasi: ' + pt.location + '<br>' +
                'Waktu: ' + pt.time
            );
        });

        routeCoords.push([destLat, destLng]);

        const routeLine = L.polyline(routeCoords, {
            color: '#0b1d42',
            weight: 3.5,
            dashArray: '8, 8'
        }).addTo(map);

        map.fitBounds(routeLine.getBounds(), { padding: [50, 50] });
    });
</script>
@endpush
