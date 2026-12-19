<div class="app-page sales-audit-page" data-sales-audit-root data-audit-state="{{ $hasSearched ? 'ready' : 'idle' }}">
    <header class="app-page-header sales-audit-hero">
        <div class="app-page-heading">
            <span class="app-page-icon sales-audit-hero__icon" aria-hidden="true"><i class="bx bx-line-chart"></i></span>
            <div>
                <div class="app-eyebrow">Control de ventas</div>
                <h1 class="app-page-title">Historial de ventas</h1>
                <p class="app-page-subtitle">Consulta cantidades por categoría y producto, revisa cada área o audita tus ventas desde un solo lugar.</p>
            </div>
        </div>
        <div class="sales-audit-hero__badge"><i class="bx bx-shield-quarter" aria-hidden="true"></i><span><strong>Consulta independiente</strong><small>No requiere turno activo</small></span></div>
    </header>

    @include('livewire.orders.partials.sales-query-controls')

    @if($reportMode !== 'audit')
        @include('livewire.orders.partials.sales-quantity-results')
    @else
    @if(!$hasSearched)
        <section class="app-card sales-audit-welcome" aria-labelledby="sales-audit-welcome-title">
            <span class="sales-audit-welcome__icon" aria-hidden="true"><i class="bx bx-search-alt"></i></span>
            <div><span class="sales-audit-section-label">Consulta bajo demanda</span><h2 id="sales-audit-welcome-title">El historial está listo para auditar</h2><p>Configura los filtros y selecciona <strong>Generar auditoría</strong>. No se muestran órdenes automáticamente para que cada revisión empiece con un alcance claro.</p></div>
            <ul aria-label="Datos disponibles"><li><i class="bx bx-check-circle" aria-hidden="true"></i> Mesa, delivery, ventanilla y pick-up</li><li><i class="bx bx-check-circle" aria-hidden="true"></i> Tiempos, importes y descuentos</li><li><i class="bx bx-check-circle" aria-hidden="true"></i> Productos y mejores clientes</li></ul>
        </section>
    @else
        <div wire:loading.flex wire:target="runAudit,clearAudit,gotoPage,nextPage,previousPage" class="sales-audit-loading" role="status"><span class="spinner-border" aria-hidden="true"></span><span>Actualizando auditoría…</span></div>
        <section class="sales-audit-kpis" aria-label="Indicadores de la auditoría">
            <article><span class="sales-audit-kpi__icon"><i class="bx bx-receipt" aria-hidden="true"></i></span><div><small>Órdenes encontradas</small><strong>{{ number_format($this->summary['orders']) }}</strong><span>{{ number_format($this->summary['paid_orders']) }} contabilizadas</span></div></article>
            @if($this->canViewFinancials)
                <article class="is-success"><span class="sales-audit-kpi__icon"><i class="bx bx-dollar-circle" aria-hidden="true"></i></span><div><small>Ventas netas</small><strong>&#36;{{ number_format($this->summary['sales'], 2) }}</strong><span>Solo ventas contabilizadas</span></div></article>
                <article><span class="sales-audit-kpi__icon"><i class="bx bx-purchase-tag" aria-hidden="true"></i></span><div><small>Descuentos</small><strong>&#36;{{ number_format($this->summary['discounts'], 2) }}</strong><span>Promociones + descuentos</span></div></article>
                <article><span class="sales-audit-kpi__icon"><i class="bx bx-trending-up" aria-hidden="true"></i></span><div><small>Ticket promedio</small><strong>&#36;{{ number_format($this->summary['average_ticket'], 2) }}</strong><span>Por venta contabilizada</span></div></article>
            @else
                <article><span class="sales-audit-kpi__icon"><i class="bx bx-lock-alt" aria-hidden="true"></i></span><div><small>Información financiera</small><strong>Restringida</strong><span>Requiere permiso financiero</span></div></article>
            @endif
            <article class="is-warning"><span class="sales-audit-kpi__icon"><i class="bx bx-time-five" aria-hidden="true"></i></span><div><small>Tiempo promedio</small><strong>{{ $this->summary['average_minutes'] !== null ? $this->summary['average_minutes'].' min' : 'Sin dato' }}</strong><span>Creación a cierre o cobro</span></div></article>
            <article class="is-danger"><span class="sales-audit-kpi__icon"><i class="bx bx-x-circle" aria-hidden="true"></i></span><div><small>Cancelaciones</small><strong>{{ number_format($this->summary['cancelled']) }}</strong><span>Dentro del alcance</span></div></article>
        </section>

        @if($this->canViewFinancials)
            <aside class="sales-audit-cost-note" role="note"><i class="bx bx-info-circle" aria-hidden="true"></i><div><strong>Costo histórico aún no disponible</strong><span>Las partidas conservan precio y descuentos, pero no el costo unitario vigente al momento de la venta. Mostrar un costo actual alteraría la auditoría; por eso no se estima.</span></div></aside>
        @endif

        @php
            $auditChartData = [
                'canViewFinancials' => $this->canViewFinancials,
                'trend' => $this->analytics['trend'],
                'products' => $this->analytics['products'],
                'customers' => $this->analytics['customers'],
            ];
            $auditChartKey = md5(json_encode($auditChartData));
        @endphp
        <script type="application/json" data-sales-audit-data wire:key="sales-audit-data-{{ $auditChartKey }}">{!! json_encode($auditChartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
        @include('livewire.orders.partials.sales-audit-charts')
        @include('livewire.orders.partials.sales-audit-results')
    @endif
    @endif
</div>
