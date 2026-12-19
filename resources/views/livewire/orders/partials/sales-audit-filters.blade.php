@if($datePreset === 'custom')
    <div class="sales-audit-custom-range" wire:key="custom-date-range">
        <div class="sales-audit-field"><label for="sales-audit-from">Desde</label><input id="sales-audit-from" wire:model="dateFrom" type="date" class="form-control">@error('dateFrom')<span class="sales-audit-field__error" role="alert">{{ $message }}</span>@enderror</div>
        <div class="sales-audit-field"><label for="sales-audit-to">Hasta</label><input id="sales-audit-to" wire:model="dateTo" type="date" class="form-control">@error('dateTo')<span class="sales-audit-field__error" role="alert">{{ $message }}</span>@enderror</div>
    </div>
@endif
<details class="sales-query__advanced" wire:key="audit-advanced" @if($search !== '' || $typeFilter !== '' || $statusFilter !== '' || $productId !== '' || $priceRange !== '') open @endif>
    <summary><i class="bx bx-slider-alt" aria-hidden="true"></i> Filtros avanzados <span>Pedido, canal, producto y más</span><i class="bx bx-chevron-down" aria-hidden="true"></i></summary>
    <div class="sales-audit-filter__grid">
        <div class="sales-audit-field sales-audit-field--wide">
            <label for="sales-audit-search">Buscar pedido o cliente</label>
            <div class="sales-audit-input-icon"><i class="bx bx-search" aria-hidden="true"></i><input id="sales-audit-search" wire:model="search" type="search" class="form-control" placeholder="Folio, cliente, teléfono, mesa o usuario"></div>
        </div>
        <div class="sales-audit-field">
            <label for="sales-audit-channel">Canal</label>
            <select id="sales-audit-channel" wire:model="typeFilter" class="form-select"><option value="">Todos los canales</option><option value="mesa">Mesa</option><option value="delivery">Delivery</option><option value="ventanilla">Ventanilla</option><option value="pick_up">Pick-up</option></select>
        </div>
        <div class="sales-audit-field">
            <label for="sales-audit-status">Estado</label>
            <select id="sales-audit-status" wire:model="statusFilter" class="form-select"><option value="">Todos los estados</option><option value="accounted">Ventas contabilizadas</option><option value="pagada">Pagadas</option><option value="cancelada">Canceladas</option><option value="pendiente">Pendientes</option><option value="en_preparacion">En preparación</option><option value="lista">Listas</option><option value="en_reparto">En reparto</option><option value="entregada">Entregadas</option></select>
        </div>
        <div class="sales-audit-field">
            <label for="sales-audit-product">Producto</label>
            <select id="sales-audit-product" wire:model="productId" class="form-select"><option value="">Todos los productos</option>@foreach($this->products as $product)<option value="{{ $product->product_id }}">{{ $product->product_name }}</option>@endforeach</select>
        </div>
        @if($this->canViewFinancials)
            <div class="sales-audit-field">
                <label for="sales-audit-price">Importe total</label>
                <select id="sales-audit-price" wire:model.live="priceRange" class="form-select"><option value="">Cualquier importe</option><option value="under_200">Menos de &#36;200</option><option value="200_499">&#36;200 a &#36;499.99</option><option value="500_999">&#36;500 a &#36;999.99</option><option value="1000_plus">&#36;1,000 o más</option><option value="custom">Rango personalizado</option></select>
            </div>
        @endif
        <div class="sales-audit-field">
            <label for="sales-audit-sort">Ordenar resultados</label>
            <select id="sales-audit-sort" wire:model="sortBy" class="form-select"><option value="newest">Más recientes</option><option value="oldest">Más antiguos</option>@if($this->canViewFinancials)<option value="total_desc">Mayor venta</option><option value="total_asc">Menor venta</option><option value="discount_desc">Mayor descuento</option>@endif<option value="duration_desc">Mayor tiempo de atención</option></select>
        </div>
        <div class="sales-audit-field">
            <label for="sales-audit-page-size">Filas por página</label>
            <select id="sales-audit-page-size" wire:model="perPage" class="form-select"><option value="10">10 registros</option><option value="20">20 registros</option><option value="50">50 registros</option></select>
        </div>
    </div>
    @if($this->canViewFinancials && $priceRange === 'custom')
        <div class="sales-audit-custom-range" wire:key="custom-price-range">
            <div class="sales-audit-field"><label for="sales-audit-minimum">Importe mínimo</label><input id="sales-audit-minimum" wire:model="minimumTotal" type="number" min="0" step="0.01" class="form-control" inputmode="decimal">@error('minimumTotal')<span class="sales-audit-field__error" role="alert">{{ $message }}</span>@enderror</div>
            <div class="sales-audit-field"><label for="sales-audit-maximum">Importe máximo</label><input id="sales-audit-maximum" wire:model="maximumTotal" type="number" min="0" step="0.01" class="form-control" inputmode="decimal">@error('maximumTotal')<span class="sales-audit-field__error" role="alert">{{ $message }}</span>@enderror</div>
        </div>
    @endif
</details>
@if($hasSearched)
    <div class="sales-query__audit-status"><span class="sales-audit-filter__applied"><i class="bx bx-check" aria-hidden="true"></i> Auditoría generada</span><button type="button" wire:click="clearAudit" class="btn btn-outline-secondary"><i class="bx bx-reset" aria-hidden="true"></i> Nueva consulta</button></div>
@endif
