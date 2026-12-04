@extends('layouts.app')
@section('title','Inventory')
@section('content')
<div class="row g-4 mb-4">
    <div class="col-xl-5"><div class="card shadow-sm h-100 inventory-chart-card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-3"><div><h2 class="h6 mb-1">On hand by category</h2><p class="small text-muted mb-0">Share of current inventory units</p></div><span class="badge badge-soft">Category mix</span></div>
        <canvas id="categoryPieChart" role="img" aria-label="Pie chart of on hand inventory by category"></canvas><div id="categoryLegend" class="chart-legend mt-3"></div>
    </div></div></div>
    <div class="col-xl-7"><div class="card shadow-sm h-100 inventory-chart-card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-3"><div><h2 class="h6 mb-1">Stock level comparison</h2><p class="small text-muted mb-0">Total on hand versus minimum level per category</p></div><div class="small d-flex gap-3"><span><i class="chart-key on-hand"></i>On hand</span><span><i class="chart-key reorder"></i>Minimum</span></div></div>
        <canvas id="stockBarChart" role="img" aria-label="Bar chart comparing on hand and minimum totals by category"></canvas>
    </div></div></div>
</div>

<div class="card shadow-sm" id="inventory-list">
    <div class="card-header bg-white border-0 pt-4 px-4"><div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div><h2 class="h5 mb-1">Inventory list</h2><p class="small text-muted mb-0">{{ number_format($items->total()) }} active items</p></div>
        <form method="get" action="{{ route('inventory.index') }}" class="row g-2 align-items-center inventory-filter">
            <div class="col-sm-auto"><label class="visually-hidden" for="categoryFilter">Category</label><select class="form-select" id="categoryFilter" name="category"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string)request('category')===(string)$category->id)>{{ $category->name }} ({{ $category->sku_prefix }})</option>@endforeach</select></div>
            <div class="col-sm-auto"><label class="visually-hidden" for="itemFilter">Item</label><input class="form-control" id="itemFilter" name="item" value="{{ request('item') }}" placeholder="Search item, brand, or SKU"></div>
            <div class="col-sm-auto d-flex flex-wrap gap-2">
                <button class="btn btn-success" type="submit"><x-button-icon name="search" />Search</button>
                @if(request()->filled('category') || request()->filled('item'))<a class="btn btn-light border" href="{{ route('inventory.index') }}"><x-button-icon name="close" />Clear</a>@endif
                @if(auth()->user()->hasRole('admin','inventory'))
                    <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#createItemModal"><x-button-icon name="save" />Create item</button>
                    <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#stockTransactionModal"><x-button-icon name="swap" />Stock Transaction</button>
                @endif
            </div>
        </form>
    </div></div>
    <div class="table-responsive mt-3"><table class="table table-hover inventory-table align-middle mb-0">
        <thead><tr><th>#</th><th>Category</th><th>SKU (Stock Keeping Unit)</th><th>Item</th><th>Brand</th><th>Storage Location</th><th class="text-end">On hand</th><th>UOM</th><th class="text-end">Minimum</th><th class="text-end">Cost</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>@forelse($items as $item)
            @php($critical=(float)$item->quantity <= (float)$item->reorder_level)
            <tr><td class="text-muted">{{ $items->firstItem()+$loop->index }}</td><td>{{ $item->category ?: 'Uncategorized' }}</td><td><span class="font-monospace small">{{ $item->sku }}</span></td><td><span class="fw-semibold">{{ $item->name }}</span></td><td>{{ $item->brand ?: '—' }}</td><td>{{ $item->location ?: '—' }}</td><td class="text-end fw-semibold">{{ number_format($item->quantity,2) }}</td><td>{{ $item->unit }}</td><td class="text-end">{{ number_format($item->reorder_level,2) }}</td><td class="text-end">{{ number_format($item->unit_cost,2) }}</td><td><span class="badge rounded-pill {{ $critical?'text-bg-danger':'text-bg-success' }}">{{ $critical?'Critical':'On Stock' }}</span></td><td>
                <button type="button" class="btn btn-sm btn-outline-success history-button" data-history-url="{{ route('inventory.items.history',$item->id) }}" data-bs-toggle="modal" data-bs-target="#historyModal"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3v5h5M3.05 13A9 9 0 1 0 5.7 6.7L3 8"/><path d="M12 7v5l3 2"/></svg><span>View History</span></button>
            </td></tr>
        @empty<tr><td colspan="12" class="text-center py-5"><div class="text-muted">No inventory items match your filters.</div></td></tr>@endforelse</tbody>
    </table></div>
    @if($items->hasPages())<div class="card-footer bg-white border-0 px-4 py-3">{{ $items->fragment('inventory-list')->onEachSide(1)->links() }}</div>@endif
</div>

@if(auth()->user()->hasRole('admin','inventory'))
<div class="modal fade" id="createItemModal" tabindex="-1" aria-labelledby="createItemTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
    <div class="modal-header"><div><h2 class="modal-title fs-5" id="createItemTitle">Create item</h2><p class="small text-muted mb-0">Add a new item to the inventory catalogue.</p></div><button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <form method="post" action="{{ route('inventory.items.store') }}">@csrf<input type="hidden" name="form_type" value="create_item"><div class="modal-body"><div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="category_id">Category</label><select class="form-select" id="category_id" name="category_id" required><option value="">Select category</option>@foreach($categories as $category)<option value="{{ $category->id }}" data-next-sku="{{ $category->next_sku }}" @selected(old('category_id')==$category->id)>{{ $category->name }} ({{ $category->sku_prefix }})</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label" for="sku">SKU (Stock Keeping Unit)</label><input class="form-control bg-light" id="sku" name="sku" value="" placeholder="Select a category first" readonly><div class="form-text">Automatically generated from the category.</div></div>
        <div class="col-md-6"><label class="form-label" for="name">Item name</label><input class="form-control" id="name" name="name" value="{{ old('name') }}" required></div>
        <div class="col-md-6"><label class="form-label" for="brand">Brand</label><input class="form-control" id="brand" name="brand" value="{{ old('brand') }}" required></div>
        <div class="col-md-4"><label class="form-label" for="unit">Unit</label><input class="form-control" id="unit" name="unit" value="{{ old('unit') }}" placeholder="pcs, box…" required></div>
        <div class="col-md-4"><label class="form-label" for="unit_cost">Unit cost</label><input class="form-control" type="number" step=".01" min="0" id="unit_cost" name="unit_cost" value="{{ old('unit_cost') }}" required></div>
        <div class="col-md-4"><label class="form-label" for="reorder_level">Minimum</label><input class="form-control" type="number" step=".01" min="0" id="reorder_level" name="reorder_level" value="{{ old('reorder_level') }}" required></div>
        <div class="col-12"><label class="form-label" for="location">Storage Location</label><input class="form-control" id="location" name="location" value="{{ old('location') }}"></div>
    </div></div><div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal"><x-button-icon name="close" />Cancel</button><button class="btn btn-success"><x-button-icon name="plus" />Create item</button></div></form>
</div></div></div>

<div class="modal fade" id="stockTransactionModal" tabindex="-1" aria-labelledby="stockTransactionTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
    <div class="modal-header"><div><h2 class="modal-title fs-5" id="stockTransactionTitle">Stock Transaction</h2><p class="small text-muted mb-0">Record inventory received, issued, returned, or adjusted.</p></div><button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <form method="post" action="{{ route('inventory.stock') }}">@csrf<input type="hidden" name="form_type" value="stock_transaction"><div class="modal-body"><div class="row g-3">
        <div class="col-md-7"><label class="form-label" for="item_id">Item</label><select class="form-select" id="item_id" name="item_id" required><option value="">Select item</option>@foreach($stockItems as $stockItem)<option value="{{ $stockItem->id }}" @selected(old('item_id')==$stockItem->id)>{{ $stockItem->sku }} — {{ $stockItem->name }}</option>@endforeach</select></div><div class="col-md-5"><label class="form-label" for="transaction_type">Transaction type</label><select class="form-select" id="transaction_type" name="transaction_type" required>@foreach(['receive','issue','return','adjust_in','adjust_out'] as $type)<option value="{{ $type }}" @selected(old('transaction_type')===$type)>{{ str($type)->replace('_',' ')->title() }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label" for="quantity">Quantity</label><input class="form-control" type="number" step=".01" min=".01" id="quantity" name="quantity" value="{{ old('quantity') }}" required></div><div class="col-md-6"><label class="form-label" for="transaction_unit_cost">Unit cost</label><input class="form-control" type="number" step=".01" min="0" id="transaction_unit_cost" name="unit_cost" value="{{ old('unit_cost') }}"></div>
        <div class="col-12"><label class="form-label" for="remarks">Remarks</label><textarea class="form-control" id="remarks" name="remarks" rows="3">{{ old('remarks') }}</textarea></div>
    </div></div><div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal"><x-button-icon name="close" />Cancel</button><button class="btn btn-success"><x-button-icon name="save" />Save transaction</button></div></form>
</div></div></div>
@endif

<div class="modal fade" id="historyModal" tabindex="-1" aria-labelledby="historyTitle" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><div><h2 class="modal-title fs-5" id="historyTitle">Stock history</h2><p class="small text-muted mb-0" id="historySubtitle">Loading item details…</p></div><button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body p-0"><div id="historyLoading" class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm me-2" role="status"></div>Loading history…</div><div id="historyError" class="alert alert-danger m-3 d-none">Unable to load stock history. Please try again.</div><div id="historyTableWrap" class="table-responsive d-none"><table data-table-tools class="table align-middle mb-0"><thead><tr><th>Date</th><th>Reference #</th><th>Type</th><th class="text-end">Quantity</th><th class="text-end">Unit cost</th><th>Performed by</th><th>Remarks</th></tr></thead><tbody id="historyRows"></tbody></table></div></div>
    <div class="modal-footer"><small class="text-muted me-auto">Stock transactions</small><button class="btn btn-light border" data-bs-dismiss="modal"><x-button-icon name="close" />Close</button></div>
</div></div></div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const summary = @json($categorySummary);
    const colors = ['#16a34a','#0d9488','#2563eb','#7c3aed','#ea580c','#ca8a04','#db2777','#64748b'];
    const escapeHtml = value => { const div=document.createElement('div'); div.textContent=value??''; return div.innerHTML; };
    const setupCanvas = (canvas, height=245) => { const ratio=window.devicePixelRatio||1, width=canvas.parentElement.clientWidth; canvas.width=width*ratio; canvas.height=height*ratio; canvas.style.width=width+'px'; canvas.style.height=height+'px'; const ctx=canvas.getContext('2d'); ctx.scale(ratio,ratio); return {ctx,width,height}; };
    const drawCharts = () => {
        const pie=setupCanvas(document.getElementById('categoryPieChart')), values=summary.map(row=>Number(row.on_hand)), total=values.reduce((a,b)=>a+b,0); let angle=-Math.PI/2; const radius=Math.min(pie.width,pie.height)*.37,cx=pie.width/2,cy=pie.height/2;
        pie.ctx.clearRect(0,0,pie.width,pie.height); if(total>0)summary.forEach((row,index)=>{const slice=values[index]/total*Math.PI*2;pie.ctx.beginPath();pie.ctx.moveTo(cx,cy);pie.ctx.arc(cx,cy,radius,angle,angle+slice);pie.ctx.closePath();pie.ctx.fillStyle=colors[index%colors.length];pie.ctx.fill();angle+=slice;});else{pie.ctx.beginPath();pie.ctx.arc(cx,cy,radius,0,Math.PI*2);pie.ctx.fillStyle='#e5e7eb';pie.ctx.fill();}
        pie.ctx.beginPath();pie.ctx.arc(cx,cy,radius*.57,0,Math.PI*2);pie.ctx.fillStyle='#fff';pie.ctx.fill();pie.ctx.fillStyle='#14532d';pie.ctx.textAlign='center';pie.ctx.font='700 22px system-ui';pie.ctx.fillText(total.toLocaleString(undefined,{maximumFractionDigits:2}),cx,cy);pie.ctx.fillStyle='#6b7280';pie.ctx.font='12px system-ui';pie.ctx.fillText('TOTAL ON HAND',cx,cy+20);
        document.getElementById('categoryLegend').innerHTML=summary.map((row,index)=>`<span><i style="background:${colors[index%colors.length]}"></i>${escapeHtml(row.category)} <b>${Number(row.on_hand).toLocaleString()}</b></span>`).join('')||'<span class="text-muted">No category data</span>';
        const bar=setupCanvas(document.getElementById('stockBarChart')), pad={left:48,right:15,top:12,bottom:55}, chartW=bar.width-pad.left-pad.right, chartH=bar.height-pad.top-pad.bottom, max=Math.max(1,...summary.flatMap(row=>[Number(row.on_hand),Number(row.reorder)])); bar.ctx.clearRect(0,0,bar.width,bar.height);bar.ctx.strokeStyle='#e5e7eb';bar.ctx.fillStyle='#6b7280';bar.ctx.font='11px system-ui';bar.ctx.textAlign='right';
        for(let i=0;i<=4;i++){const y=pad.top+chartH-chartH*i/4;bar.ctx.beginPath();bar.ctx.moveTo(pad.left,y);bar.ctx.lineTo(bar.width-pad.right,y);bar.ctx.stroke();bar.ctx.fillText(Math.round(max*i/4).toLocaleString(),pad.left-7,y+4);}const groupW=summary.length?chartW/summary.length:chartW,bw=Math.min(22,groupW*.28);
        summary.forEach((row,index)=>{const x=pad.left+index*groupW+groupW/2;[[Number(row.on_hand),'#16a34a',-bw-2],[Number(row.reorder),'#f59e0b',2]].forEach(([value,color,offset])=>{const h=value/max*chartH;bar.ctx.fillStyle=color;bar.ctx.fillRect(x+offset,pad.top+chartH-h,bw,h);});bar.ctx.save();bar.ctx.translate(x,pad.top+chartH+12);bar.ctx.rotate(-.35);bar.ctx.textAlign='right';bar.ctx.fillStyle='#4b5563';bar.ctx.fillText(String(row.category).slice(0,18),0,0);bar.ctx.restore();});
    };
    drawCharts(); let resizeTimer; window.addEventListener('resize',()=>{clearTimeout(resizeTimer);resizeTimer=setTimeout(drawCharts,150);});
    const categorySelect=document.getElementById('category_id'), skuInput=document.getElementById('sku');
    const updateSkuPreview=()=>{if(categorySelect&&skuInput)skuInput.value=categorySelect.selectedOptions[0]?.dataset.nextSku||'';};
    categorySelect?.addEventListener('change',updateSkuPreview);updateSkuPreview();
    document.querySelectorAll('.history-button').forEach(button=>button.addEventListener('click',async()=>{const loading=document.getElementById('historyLoading'),error=document.getElementById('historyError'),wrap=document.getElementById('historyTableWrap'),rows=document.getElementById('historyRows');loading.classList.remove('d-none');error.classList.add('d-none');wrap.classList.add('d-none');rows.innerHTML='';document.getElementById('historySubtitle').textContent='Loading item details…';try{const response=await fetch(button.dataset.historyUrl,{headers:{Accept:'application/json'}});if(!response.ok)throw new Error();const data=await response.json();document.getElementById('historySubtitle').textContent=`${data.item.sku} — ${data.item.name}`;rows.innerHTML=data.transactions.length?data.transactions.map(tx=>`<tr><td>${new Date(tx.created_at).toLocaleString()}</td><td class="font-monospace small">${escapeHtml(tx.reference_no)}</td><td><span class="badge text-bg-light border">${escapeHtml(tx.transaction_type.replaceAll('_',' '))}</span></td><td class="text-end fw-semibold">${Number(tx.quantity).toFixed(2)} ${escapeHtml(data.item.unit)}</td><td class="text-end">${Number(tx.unit_cost).toFixed(2)}</td><td>${escapeHtml(tx.performed_by||'—')}</td><td>${escapeHtml(tx.remarks||'—')}</td></tr>`).join(''):'<tr><td colspan="7" class="text-center text-muted py-5">No stock transactions recorded for this item.</td></tr>';wrap.classList.remove('d-none');}catch(e){error.classList.remove('d-none');}finally{loading.classList.add('d-none');}}));
    @if($errors->any() && old('form_type'))
    const failedModal=document.getElementById(@json(old('form_type')==='stock_transaction'?'stockTransactionModal':'createItemModal'));if(failedModal)bootstrap.Modal.getOrCreateInstance(failedModal).show();
    @endif
});
</script>
@endsection
