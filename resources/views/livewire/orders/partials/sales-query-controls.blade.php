<form wire:submit="generateReport" class="app-card sales-audit-filter sales-query" data-report-mode="{{ $reportMode }}" aria-labelledby="sales-query-title">
    <div class="sales-audit-filter__heading">
        <div><span class="sales-audit-section-label">Una consulta, todo el control</span><h2 id="sales-query-title" class="app-card-title">¿Qué deseas consultar?</h2></div>
        <span class="sales-query__scope"><i class="bx bx-layer" aria-hidden="true"></i> {{ $reportMode === 'audit' ? 'Consulta avanzada' : 'Todas las áreas' }}</span>
    </div>

    <div class="sales-query__controls">
        <div class="sales-audit-field">
            <label for="sales-query-mode">Consulta</label>
            <select id="sales-query-mode" wire:model.live="reportMode" class="form-select">
                <option value="daily">Ventas del día · Todas las cajas</option>
                <option value="register">Ventas de una caja · Historial completo</option>
                <option value="audit">Auditar ventas</option>
            </select>
        </div>

        @if($reportMode === 'audit')
            <div class="sales-audit-field">
                <label for="sales-audit-period">Periodo</label>
                <select id="sales-audit-period" wire:model.live="datePreset" class="form-select">
                    <option value="today">Hoy</option><option value="last_7_days">Últimos 7 días</option><option value="last_30_days">Últimos 30 días</option><option value="last_90_days">Últimos 90 días</option><option value="custom">Rango personalizado</option><option value="all">Todo el historial</option>
                </select>
            </div>
            <div class="sales-audit-field">
                <label for="sales-audit-register">Caja / turno</label>
                <select id="sales-audit-register" wire:model="cashRegisterId" class="form-select">
                    <option value="">Todas las cajas</option>
                    @foreach($this->registers as $register)
                        <option value="{{ $register->id }}">#{{ $register->id }} · {{ $register->name }} · {{ \App\Support\BusinessTime::format($register->opened_at, 'd/m/Y H:i') }} · {{ $register->is_open ? 'Abierta' : 'Cerrada' }}</option>
                    @endforeach
                </select>
            </div>
        @else
            @if($reportMode === 'daily')
                <div class="sales-audit-field" wire:key="quantity-date">
                    <label for="sales-query-date">Día de venta</label>
                    <input id="sales-query-date" wire:model.live="reportDate" type="date" class="form-control" required aria-describedby="sales-query-hint">
                    @error('reportDate')<span class="sales-audit-field__error" role="alert">{{ $message }}</span>@enderror
                </div>
            @endif
            <div class="sales-audit-field sales-query__register" wire:key="quantity-register">
                <label for="sales-query-register">{{ $reportMode === 'register' ? 'Caja / turno (obligatorio)' : 'O consultar una caja completa' }}</label>
                <select id="sales-query-register" wire:model.live="reportRegisterId" class="form-select" @required($reportMode === 'register') aria-describedby="sales-query-hint">
                    <option value="">{{ $reportMode === 'register' ? 'Selecciona una caja' : 'Seleccionar caja · Historial completo' }}</option>
                    @foreach($this->registers as $register)
                        <option value="{{ $register->id }}">#{{ $register->id }} · {{ $register->name }} · {{ \App\Support\BusinessTime::format($register->opened_at, 'd/m/Y H:i') }} · {{ $register->is_open ? 'Abierta' : 'Cerrada' }}</option>
                    @endforeach
                </select>
                @error('reportRegisterId')<span class="sales-audit-field__error" role="alert">{{ $message }}</span>@enderror
            </div>
        @endif

        <button type="submit" class="btn btn-primary sales-query__generate" wire:loading.attr="disabled" wire:target="generateReport,reportMode,reportDate,reportRegisterId">
            <span wire:loading.remove wire:target="generateReport,reportRegisterId"><i class="bx bx-bar-chart-alt-2" aria-hidden="true"></i> {{ $reportMode === 'audit' ? 'Generar auditoría' : ($quantityFilters !== [] ? 'Actualizar reporte' : 'Generar reporte') }}</span>
            <span wire:loading wire:target="generateReport,reportRegisterId"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Consultando…</span>
        </button>
    </div>

    @if($reportMode !== 'audit')
        <p id="sales-query-hint" class="sales-query__hint"><i class="bx bx-info-circle" aria-hidden="true"></i> {{ $reportMode === 'register' ? 'Al seleccionar una caja se carga automáticamente su historial completo, aunque abarque varios días. Sin filtro de fecha.' : 'Elige la fecha para consultar el día completo de todas las cajas. Si seleccionas una caja, verás todo su historial sin filtrar por día.' }} Solo cantidades de productos.</p>
    @else
        @include('livewire.orders.partials.sales-audit-filters')
    @endif

    @if($errors->any())
        <div class="sales-audit-errors" role="alert"><i class="bx bx-error-circle" aria-hidden="true"></i><div><strong>Revisa la consulta</strong><span>{{ $errors->first() }}</span></div></div>
    @endif
</form>
