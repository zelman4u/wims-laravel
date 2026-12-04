@extends('layouts.app')
@section('title','Inventory Reports')
@section('content')
<div class="row g-4 mb-4">
    <div class="col-xl-5"><div class="card shadow-sm h-100 inventory-chart-card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-3"><div><h2 class="h6 mb-1">Inventory movement by category</h2><p class="small text-muted mb-0">Received and issued quantities for the selected period</p></div><span class="badge badge-soft">{{ $periodLabel }}</span></div>
        <canvas id="categoryMovementChart" role="img" aria-label="Pie chart of inventory movement by category"></canvas><div id="categoryMovementLegend" class="chart-legend mt-3"></div>
    </div></div></div>
    <div class="col-xl-7"><div class="card shadow-sm h-100 inventory-chart-card"><div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-3"><div><h2 class="h6 mb-1">Received versus issued</h2><p class="small text-muted mb-0">Inventory activity over {{ strtolower($periodLabel) }} reporting dates</p></div><div class="small d-flex gap-3"><span><i class="chart-key on-hand"></i>Received</span><span><i class="chart-key reorder"></i>Issued</span></div></div>
        <canvas id="inventoryTrendChart" role="img" aria-label="Bar chart of received versus issued inventory"></canvas>
    </div></div></div>
</div>

<div class="card shadow-sm" id="inventory-report-list">
    <div class="card-header bg-white border-0 pt-4 px-4"><div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div><h2 class="h5 mb-1">Inventory {{ $periodLabel }} Report</h2><p class="small text-muted mb-0">{{ $reportRange }} · {{ number_format($summary['transactions']) }} transactions</p></div>
        <form method="get" action="{{ route('reports.index') }}" class="row g-2 align-items-center inventory-filter">
            <div class="col-sm-auto"><label class="visually-hidden" for="reportPeriod">Report period</label><select class="form-select" id="reportPeriod" name="period"><option value="daily" @selected($period==='daily')>Daily</option><option value="weekly" @selected($period==='weekly')>Weekly</option><option value="monthly" @selected($period==='monthly')>Monthly</option></select></div>
            <div class="col-sm-auto"><label class="visually-hidden" for="reportDate">Report date</label><input class="form-control" id="reportDate" type="{{ $period==='monthly' ? 'month' : 'date' }}" name="report_date" value="{{ $reportInput }}"></div>
            <div class="col-sm-auto d-flex flex-wrap gap-2"><button class="btn btn-success" type="submit"><x-button-icon name="search" />View report</button><a class="btn btn-outline-success" href="{{ route('reports.export',['format'=>'excel','period'=>$period,'report_date'=>$reportInput]) }}"><x-button-icon name="save" />Export Excel</a><a class="btn btn-success" href="{{ route('reports.export',['format'=>'pdf','period'=>$period,'report_date'=>$reportInput]) }}"><x-button-icon name="print" />Export PDF</a></div>
        </form>
    </div></div>
    <div class="card-body border-top py-3 px-4"><div class="row g-3 small">
        <div class="col-sm-6 col-xl-3"><div class="text-muted text-uppercase">Transactions</div><div class="fs-5 fw-semibold">{{ number_format($summary['transactions']) }}</div></div>
        <div class="col-sm-6 col-xl-3"><div class="text-muted text-uppercase">Received</div><div class="fs-5 fw-semibold text-success">{{ number_format($summary['received'],2) }}</div></div>
        <div class="col-sm-6 col-xl-3"><div class="text-muted text-uppercase">Issued</div><div class="fs-5 fw-semibold text-warning-emphasis">{{ number_format($summary['issued'],2) }}</div></div>
        <div class="col-sm-6 col-xl-3"><div class="text-muted text-uppercase">Current on hand</div><div class="fs-5 fw-semibold">{{ number_format($summary['on_hand'],2) }}</div></div>
    </div></div>
    <div class="table-responsive mt-3"><table data-table-tools class="table table-hover inventory-table align-middle mb-0">
        <thead><tr><th>Date</th><th>Reference #</th><th>SKU</th><th>Item</th><th>Category</th><th>Type</th><th class="text-end">Quantity</th><th>UOM</th><th class="text-end">Unit cost</th><th class="text-end">Total</th><th>Performed by</th><th>Remarks</th></tr></thead>
        <tbody>@forelse($transactions as $transaction)<tr>
            <td>{{ \Illuminate\Support\Carbon::parse($transaction->created_at)->format('M j, Y g:i A') }}</td><td><span class="font-monospace small">{{ $transaction->reference_no }}</span></td><td><span class="font-monospace small">{{ $transaction->sku }}</span></td><td class="fw-semibold">{{ $transaction->item_name }}</td><td>{{ $transaction->category ?: 'Uncategorized' }}</td><td><span class="badge rounded-pill {{ $transaction->is_incoming ? 'text-bg-success' : 'text-bg-warning' }}">{{ str($transaction->transaction_type)->replace('_',' ')->title() }}</span></td><td class="text-end fw-semibold">{{ number_format($transaction->quantity,2) }}</td><td>{{ $transaction->unit }}</td><td class="text-end">{{ number_format($transaction->unit_cost,2) }}</td><td class="text-end">{{ number_format($transaction->total,2) }}</td><td>{{ $transaction->performed_by ?: '—' }}</td><td>{{ $transaction->remarks ?: '—' }}</td>
        </tr>@empty<tr><td colspan="12" class="text-center py-5"><div class="text-muted">No inventory transactions recorded for this period.</div></td></tr>@endforelse</tbody>
    </table></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const movement = @json($movementSummary), trend = @json($trend), colors = ['#16a34a','#0d9488','#2563eb','#7c3aed','#ea580c','#ca8a04','#db2777','#64748b'];
    const escapeHtml = value => { const div=document.createElement('div'); div.textContent=value??''; return div.innerHTML; };
    const setupCanvas = (canvas, height=245) => { const ratio=window.devicePixelRatio||1, width=canvas.parentElement.clientWidth; canvas.width=width*ratio; canvas.height=height*ratio; canvas.style.width=width+'px'; canvas.style.height=height+'px'; const ctx=canvas.getContext('2d'); ctx.scale(ratio,ratio); return {ctx,width,height}; };
    const drawCharts = () => {
        const pie=setupCanvas(document.getElementById('categoryMovementChart')), values=movement.map(row=>Number(row.received)+Number(row.issued)), total=values.reduce((sum,value)=>sum+value,0); let angle=-Math.PI/2; const radius=Math.min(pie.width,pie.height)*.37,cx=pie.width/2,cy=pie.height/2;
        pie.ctx.clearRect(0,0,pie.width,pie.height); if(total>0)movement.forEach((row,index)=>{const slice=values[index]/total*Math.PI*2;pie.ctx.beginPath();pie.ctx.moveTo(cx,cy);pie.ctx.arc(cx,cy,radius,angle,angle+slice);pie.ctx.closePath();pie.ctx.fillStyle=colors[index%colors.length];pie.ctx.fill();angle+=slice;});else{pie.ctx.beginPath();pie.ctx.arc(cx,cy,radius,0,Math.PI*2);pie.ctx.fillStyle='#e5e7eb';pie.ctx.fill();}
        pie.ctx.beginPath();pie.ctx.arc(cx,cy,radius*.57,0,Math.PI*2);pie.ctx.fillStyle='#fff';pie.ctx.fill();pie.ctx.fillStyle='#14532d';pie.ctx.textAlign='center';pie.ctx.font='700 22px system-ui';pie.ctx.fillText(total.toLocaleString(undefined,{maximumFractionDigits:2}),cx,cy);pie.ctx.fillStyle='#6b7280';pie.ctx.font='12px system-ui';pie.ctx.fillText('TOTAL MOVEMENT',cx,cy+20);
        document.getElementById('categoryMovementLegend').innerHTML=movement.map((row,index)=>`<span><i style="background:${colors[index%colors.length]}"></i>${escapeHtml(row.category)} <b>${(Number(row.received)+Number(row.issued)).toLocaleString()}</b></span>`).join('')||'<span class="text-muted">No movement data</span>';
        const bar=setupCanvas(document.getElementById('inventoryTrendChart')), pad={left:48,right:15,top:12,bottom:55}, chartW=bar.width-pad.left-pad.right, chartH=bar.height-pad.top-pad.bottom, max=Math.max(1,...trend.flatMap(row=>[Number(row.received),Number(row.issued)])); bar.ctx.clearRect(0,0,bar.width,bar.height);bar.ctx.strokeStyle='#e5e7eb';bar.ctx.fillStyle='#6b7280';bar.ctx.font='11px system-ui';bar.ctx.textAlign='right';
        for(let i=0;i<=4;i++){const y=pad.top+chartH-chartH*i/4;bar.ctx.beginPath();bar.ctx.moveTo(pad.left,y);bar.ctx.lineTo(bar.width-pad.right,y);bar.ctx.stroke();bar.ctx.fillText(Math.round(max*i/4).toLocaleString(),pad.left-7,y+4);}const groupW=trend.length?chartW/trend.length:chartW,bw=Math.min(22,groupW*.28);
        trend.forEach((row,index)=>{const x=pad.left+index*groupW+groupW/2;[[Number(row.received),'#16a34a',-bw-2],[Number(row.issued),'#f59e0b',2]].forEach(([value,color,offset])=>{const h=value/max*chartH;bar.ctx.fillStyle=color;bar.ctx.fillRect(x+offset,pad.top+chartH-h,bw,h);});bar.ctx.save();bar.ctx.translate(x,pad.top+chartH+12);bar.ctx.rotate(-.35);bar.ctx.textAlign='right';bar.ctx.fillStyle='#4b5563';bar.ctx.fillText(row.date.slice(5),0,0);bar.ctx.restore();});
    };
    drawCharts(); let resizeTimer; window.addEventListener('resize',()=>{clearTimeout(resizeTimer);resizeTimer=setTimeout(drawCharts,150);});
    document.getElementById('reportPeriod').addEventListener('change',event=>{const input=document.getElementById('reportDate');if(event.target.value==='monthly'){input.type='month';input.value=input.value.slice(0,7);}else{input.type='date';if(input.value.length===7)input.value+= '-01';}});
});
</script>
@endsection
