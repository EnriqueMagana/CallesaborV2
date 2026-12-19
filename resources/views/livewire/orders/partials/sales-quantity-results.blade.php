<div wire:loading wire:target="generateReport,toggleProduct,reportRegisterId,reportMode" class="sales-quantity__loading" role="status"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> Consultando productos…</div>

@if($quantityFilters === [])
    <section class="app-card sales-quantity__welcome" aria-labelledby="quantity-welcome-title">
        <span class="sales-quantity__welcome-icon" aria-hidden="true"><i class="bx bx-food-menu"></i></span>
        <div><span class="sales-audit-section-label">Del resumen al detalle</span><h2 id="quantity-welcome-title">Tu control de productos, en una consulta</h2><p>{{ $reportMode === 'register' ? 'Selecciona una caja y su historial completo se cargará automáticamente, sin elegir una fecha.' : 'Genera las ventas de un día o selecciona una caja para cargar automáticamente todo su historial.' }}</p><p>Selecciona un producto del reporte para conocer sus cantidades por área y especificaciones.</p></div>
        <ol class="sales-quantity__steps"><li><span>1</span> Categorías</li><li><span>2</span> Productos y cantidades</li><li><span>3</span> Detalle por área</li></ol>
    </section>
@else
    @php
        $quantityReport = $this->quantityReport;
        $quantitySummary = $quantityReport['summary'];
        $quantityRegister = $this->registers->firstWhere('id', (int) $quantityFilters['register_id']);
    @endphp
    <section class="sales-quantity" aria-labelledby="quantity-report-title">
        <header class="sales-quantity__heading">
            <div><span class="sales-audit-section-label">Reporte de cantidades</span><h2 id="quantity-report-title">{{ $quantityFilters['mode'] === 'daily' ? 'Ventas del '.\Carbon\Carbon::parse($quantityFilters['date'])->format('d/m/Y') : 'Ventas del turno completo' }}</h2><p>{{ $quantityRegister ? '#'.$quantityRegister->id.' · '.$quantityRegister->name : 'Todas las cajas' }} <span aria-hidden="true">·</span> Todas las áreas</p>
                @if($quantityRegister && $quantityFilters['mode'] === 'register')<p>{{ \App\Support\BusinessTime::format($quantityRegister->opened_at) }} → {{ $quantityRegister->is_open ? 'En curso' : \App\Support\BusinessTime::format($quantityRegister->closed_at) }}</p>@endif
            </div>
            <span class="sales-quantity__tag"><i class="bx bx-check-circle" aria-hidden="true"></i> Solo ventas contabilizadas</span>
        </header>

        <div class="sales-quantity__metrics" aria-label="Resumen de productos vendidos">
            <article class="is-primary"><i class="bx bx-dish" aria-hidden="true"></i><div><span>Unidades vendidas</span><strong>{{ number_format($quantitySummary['units']) }}</strong><small>Productos individuales</small></div></article>
            <article><i class="bx bx-receipt" aria-hidden="true"></i><div><span>Pedidos con productos</span><strong>{{ number_format($quantitySummary['orders']) }}</strong><small>Cada pedido se cuenta una vez</small></div></article>
            <article><i class="bx bx-category" aria-hidden="true"></i><div><span>Productos diferentes</span><strong>{{ number_format($quantitySummary['products']) }}</strong><small>En {{ $quantitySummary['categories'] }} categorías</small></div></article>
        </div>

        @if($quantityReport['categories'] === [])
            <div class="app-card sales-quantity__empty" role="status"><i class="bx bx-search-alt" aria-hidden="true"></i><h3>No hay productos vendidos en esta consulta</h3><p>Prueba con otro día o caja. Los pedidos pendientes y las partidas canceladas quedan fuera del conteo.</p></div>
        @else
            <p class="sales-quantity__instruction"><i class="bx bx-pointer" aria-hidden="true"></i> Selecciona un producto para ver sus áreas, tiempos y especificaciones.</p>
            @foreach($quantityReport['categories'] as $category)
                <section class="app-card sales-quantity__category" wire:key="quantity-category-{{ md5($category['name']) }}" aria-label="{{ $category['name'] }}">
                    <header><div><span class="sales-quantity__category-icon" aria-hidden="true"><i class="bx bx-food-menu"></i></span><h3>{{ $category['name'] }}<small>{{ count($category['products']) }} {{ count($category['products']) === 1 ? 'producto' : 'productos' }}</small></h3></div><span class="sales-quantity__category-count"><strong>{{ number_format($category['units']) }}</strong> unidades</span></header>
                    <table class="sales-quantity__table">
                        <caption class="visually-hidden">Productos vendidos de {{ $category['name'] }}, ordenados de mayor a menor cantidad</caption>
                        <thead><tr><th scope="col">Producto</th><th scope="col" class="text-end">Cantidad</th><th scope="col" class="sales-quantity__secondary text-end">Pedidos</th><th scope="col" class="sales-quantity__secondary text-end">Tiempo hasta cobro</th></tr></thead>
                        <tbody>
                            @foreach($category['products'] as $product)
                                @php($productExpanded = $expandedProductKey === $product['key'])
                                <tr wire:key="quantity-product-{{ $product['key'] }}" class="{{ $productExpanded ? 'is-expanded' : '' }}">
                                    <th scope="row"><button type="button" class="sales-quantity__product" wire:click="toggleProduct('{{ $product['key'] }}')" aria-expanded="{{ $productExpanded ? 'true' : 'false' }}" @if($productExpanded) aria-controls="quantity-detail-{{ $product['key'] }}" @endif><span>{{ $product['name'] }}<small>{{ $productExpanded ? 'Ocultar detalle' : 'Ver áreas y especificaciones' }}</small></span><i class="bx {{ $productExpanded ? 'bx-chevron-up' : 'bx-chevron-down' }}" aria-hidden="true"></i></button></th>
                                    <td class="sales-quantity__units text-end">{{ number_format($product['units']) }}</td>
                                    <td class="sales-quantity__secondary text-end">{{ number_format($product['orders']) }}</td>
                                    <td class="sales-quantity__secondary text-end">{{ $product['average_minutes'] !== null ? number_format($product['average_minutes'], 1).' min' : 'Sin registro' }}</td>
                                </tr>
                                @if($productExpanded)
                                    <tr class="sales-quantity__detail-row" wire:key="quantity-detail-row-{{ $product['key'] }}"><td colspan="4">
                                        <section id="quantity-detail-{{ $product['key'] }}" class="sales-quantity__detail" aria-label="Detalle de {{ $product['name'] }}">
                                            <header><span class="sales-audit-section-label">Detalle del producto</span><h4>{{ $product['name'] }}</h4><p>{{ number_format($product['units']) }} unidades en {{ number_format($product['orders']) }} pedidos · Promedio hasta cobro: {{ $product['average_minutes'] !== null ? number_format($product['average_minutes'], 1).' min' : 'Sin registro' }}</p></header>
                                            <div class="sales-quantity__detail-grid">
                                                <div>
                                                    <h5><i class="bx bx-layer" aria-hidden="true"></i> Cantidades por área</h5>
                                                    <table class="sales-quantity__breakdown"><caption class="visually-hidden">Distribución por área de {{ $product['name'] }}</caption><thead><tr><th scope="col">Área</th><th scope="col">Unidades</th><th scope="col">Pedidos</th><th scope="col">Promedio</th></tr></thead><tbody>
                                                        @foreach($product['areas'] as $area)
                                                            <tr><th scope="row">{{ $area['name'] }}</th><td><strong>{{ number_format($area['units']) }}</strong></td><td>{{ number_format($area['orders']) }}</td><td>{{ $area['average_minutes'] !== null ? number_format($area['average_minutes'], 1).' min' : 'Sin registro' }}<small>{{ $area['timed_orders'] }} {{ $area['timed_orders'] === 1 ? 'medición' : 'mediciones' }}</small></td></tr>
                                                        @endforeach
                                                    </tbody></table>
                                                </div>
                                                <div>
                                                    <h5><i class="bx bx-list-check" aria-hidden="true"></i> Especificaciones vendidas</h5>
                                                    <table class="sales-quantity__breakdown sales-quantity__specifications"><caption class="visually-hidden">Especificaciones de {{ $product['name'] }}</caption><thead><tr><th scope="col">Preparación / selección</th><th scope="col">Unidades</th></tr></thead><tbody>
                                                        @foreach($this->productSpecifications as $specification)
                                                            <tr><td>@foreach($specification['labels'] as $label)<span>{{ $label }}</span>@endforeach</td><td><strong>{{ number_format($specification['units']) }}</strong></td></tr>
                                                        @endforeach
                                                    </tbody></table>
                                                </div>
                                            </div>
                                            <p class="sales-quantity__time-note">Promedio por pedido que contiene este producto: desde su creación hasta el cobro o contabilización. {{ $product['timed_orders'] }} de {{ $product['orders'] }} pedidos con tiempo válido. No mide el tiempo de cocina.</p>
                                        </section>
                                    </td></tr>
                                @endif
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endforeach
        @endif

        <details class="sales-quantity__method"><summary><i class="bx bx-info-circle" aria-hidden="true"></i> Cómo se cuentan los productos</summary><p>Se incluyen ventas pagadas y delivery manual contabilizado. Se excluyen pedidos cancelados y partidas anuladas. Las promociones se desglosan en sus productos y sus cantidades; el paquete no se suma de nuevo. Las categorías corresponden al catálogo disponible, incluidos productos retirados; si no hay categoría se muestra «Sin categoría».</p><p>Las áreas de venta se cuentan una sola vez por pedido: kiosco, mesas, delivery, pick-up, en línea o ventanilla. Un pedido con varios productos puede aparecer en el detalle de cada uno. Para ventas históricas sin fecha de cobro o contabilización se usa el día de creación. Los tiempos incompletos o negativos se excluyen del promedio.</p></details>
    </section>
@endif
