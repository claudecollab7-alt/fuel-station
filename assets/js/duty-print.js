/* Fuel Station ERP | Shared cashier duty print layouts (Summary = one short page, Details = full sheet).
 * Used by cashier-duty-history.php and the DSR duty popup. Saved closing figures only; nothing is recalculated. */
(function(){'use strict';
const escapeHtml=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fmtDate=s=>{const a=String(s||'').split('-');if(a.length!==3)return '—';const d=new Date(Date.UTC(Number(a[0]),Number(a[1])-1,Number(a[2])));return new Intl.DateTimeFormat('en-GB',{day:'numeric',month:'short',year:'numeric',timeZone:'UTC'}).format(d);};
const fmtQty=n=>n===null||n===undefined?'—':Number(n).toLocaleString('en-IN',{minimumFractionDigits:3,maximumFractionDigits:3});
const fmtMeter=n=>n===null||n===undefined?'—':Number(n).toFixed(3);
const fmtMoney=n=>n===null||n===undefined?'—':'₹ '+Number(n).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
const gunColumns=['Gun','Fuel','Opening','Closing','Testing','Sales Qty (L)','Sales Amount'];
const creditColumns=['Slip No','Credit Customer Name','Qty (L)','Rate','Amount'];
const collectionColumns=['Receipt','Customer','Mode','Details','Amount','Status','In This Duty'];
function gunReportRows(d){
 const guns=d.guns||[];
 const rows=guns.map(g=>[g.name,g.fuel,fmtMeter(g.opening),fmtMeter(g.closing),fmtQty(g.testing),fmtQty(g.sales_qty),fmtMoney(g.sales_amount)]);
 if(guns.length&&guns.every(g=>g.sales_qty!=null&&g.sales_amount!=null)&&d.fuel_sales_qty!=null&&d.fuel_sales_amount!=null){rows.push(['Total Fuel Sales','','','','',fmtQty(d.fuel_sales_qty),fmtMoney(d.fuel_sales_amount)]);}
 return rows;
}
const collectionReportRows=d=>(d.breakdown||[]).map(t=>[t.name,t.amount==null?'—':(t.effect===-1&&Number(t.amount)!==0?'− ':t.effect===1&&Number(t.amount)!==0?'+ ':'')+fmtMoney(t.effect?Math.abs(Number(t.amount)):t.amount)]);
const creditReportRows=d=>(d.credit_lines||[]).map(x=>[x.ref||'—',x.customer_name||'—',fmtQty(x.qty),fmtMoney(x.rate),fmtMoney(x.amount)]);
// Credit payments taken during the duty. "In This Duty" tells whether the saved closing counted the receipt.
const creditCollectionRows=d=>(d.credit_collection_lines||[]).map(x=>[x.receipt||'—',x.customer||'—',x.mode,x.detail||'—',fmtMoney(x.amount),x.status,x.counted===null||x.counted===undefined?'—':(x.counted?'Yes':'No')]);
function creditCollectionNote(d){
 const l=d.credit_collection_lines||[];if(!l.length)return '';
 const pend=l.filter(x=>x.status==='Pending'),late=l.filter(x=>x.status==='Cleared'&&x.counted===false),bad=l.filter(x=>x.status==='Bounced');
 const sum=a=>fmtMoney(a.reduce((t,x)=>t+Number(x.amount),0));const out=[];
 if(pend.length)out.push(pend.length+' cheque(s) Pending ('+sum(pend)+'): not counted until Cleared.');
 if(late.length)out.push(late.length+' cheque(s) Cleared after this duty closed ('+sum(late)+'): not in the saved duty figures.');
 if(bad.length)out.push(bad.length+' cheque(s) Bounced ('+sum(bad)+'): never counted.');
 return out.join(' ');
}
// Cash summary: the Cash payment row is office handovers plus cash credit collections.
function cashSummaryRows(d){
 const h=d.cash_handovers,cc=d.credit_cash;
 const rows=[['Office Cash Handovers',fmtMoney(h)]];
 if(cc!=null){rows.push(['Cash Credit Collections',fmtMoney(cc)],['Total Cash (Cash row)',fmtMoney(Math.round((Number(h||0)+Number(cc))*100)/100)]);}
 else rows.push(['Cash Credit Collections','Not saved for this older duty']);
 rows.push(['Counted Cash (handovers with denominations)',fmtMoney(d.cash_counted)],['Handover Cash Without Denominations',fmtMoney(d.cash_uncounted)]);
 return rows;
}
// Lube sales keep the payment mode chosen on each line; every mode is part of the amount to account for.
const lubeColumns=['Product','Mode','Qty','Rate','Amount'];
const lubeRows=d=>(d.lube_lines||[]).map(x=>[x.name,x.mode||'—',fmtQty(x.qty),fmtMoney(x.rate),fmtMoney(x.amount)]);
function lubeModeNote(d){
 const t={};(d.lube_lines||[]).forEach(x=>{const m=x.mode||'—';t[m]=(t[m]||0)+Number(x.amount);});
 const k=Object.keys(t);return k.length?'Lube sales by mode: '+k.map(m=>m+' '+fmtMoney(t[m])).join(', ')+'.':'';
}
function printTable(title,columns,rows,cls){return '<h2>'+escapeHtml(title)+'</h2><table'+(cls?' class="'+cls+'"':'')+'><thead><tr>'+columns.map(x=>'<th>'+escapeHtml(x)+'</th>').join('')+'</tr></thead><tbody>'+rows.map(row=>'<tr>'+row.map(x=>'<td>'+escapeHtml(x)+'</td>').join('')+'</tr>').join('')+'</tbody></table>';}
function markup(d,detailed){
 const station=String(d.company_name||d.branch_name||'Fuel Station').trim();
 const branch=String(d.branch_name||'').trim();
 const stationSub=branch&&branch!==station?'<div class="branch">'+escapeHtml(branch)+'</div>':'';
 const field=(label,val)=>'<div class="field"><span>'+escapeHtml(label)+'</span><strong>'+escapeHtml(val??'—')+'</strong></div>';
 const fields=[field('Cashier',d.cashier),field('Duty Date',fmtDate(d.date)),field('Shift',d.shift),field('Status',d.status),
   field('Started',d.started_at||'—'),field('Ended',d.ended_at||'On Duty')].join('');
 const delta=Number(d.difference),diffLabel=!d.finalized?'Difference':delta<0?'Cashier Shortage':delta>0?'Cashier Excess':'Balanced';
 const metric=(label,val,style='')=>'<div class="metric '+style+'"><span>'+escapeHtml(label)+'</span><strong>'+escapeHtml(val)+'</strong></div>';
 const totals=metric('Net Collection Due',d.finalized?fmtMoney(d.expected):'Not finalized')+
   metric('Actual Received',d.finalized?fmtMoney(d.declared):'Not finalized')+
   metric(diffLabel,d.finalized?fmtMoney(Math.abs(delta)):'Not finalized',d.finalized?(delta<0?'shortage':'excess'):'');
 const note=t=>t?'<p class="mini-note">'+escapeHtml(t)+'</p>':'';
 let extra='';
 if(!d.finalized){
   extra=(detailed?printTable('Gun Readings & Fuel Sales',gunColumns,gunReportRows(d)):'')+'<p class="notes">Final reconciliation is not available for this duty. Unverified sales and cash values are shown as —.</p>';
 }else{
   const breakdownRows=collectionReportRows(d);
   const breakdown=printTable('Net Collection Breakdown',['Particulars','Amount'],breakdownRows.length?breakdownRows:[['Breakdown unavailable','—']],'brief');
   const payments=(d.tenders||[]).map(t=>[t.name,fmtMoney(t.amount)]);
   if(payments.length)payments.push(['Total Received (saved)',fmtMoney(d.declared)]);
   const paymentTable=printTable('Payment Summary',['Payment Method','Amount'],payments.length?payments:[['Declarations unavailable','—']],'brief');
   const colNote=creditCollectionNote(d);
   if(!detailed){
     // Short one-page sheet: the money story only. Gun lines, denominations and slips are in Print Details.
     extra='<div class="financial-grid"><section>'+breakdown+'</section><section>'+paymentTable+'</section></div>'+note(colNote)+note(lubeModeNote(d))+
       (d.notes?'<p class="notes"><strong>Notes:</strong> '+escapeHtml(d.notes)+'</p>':'')+'<p class="mini-note">Saved closing figures. Print Details has gun readings, slips, collections and cash denominations.</p>';
   }else{
     const cashTable=printTable('Cash Summary',['Particulars','Amount'],cashSummaryRows(d));
     const counts=Array.isArray(d.cash_denominations)?d.cash_denominations:[];
     const denominationTable=counts.length?printTable('Cash Denominations',['Denom.','Count','Amount'],counts.map(x=>[fmtMoney(x.value),String(x.count),fmtMoney(Number(x.value)*Number(x.count))])):
       '<p class="mini-note">Cash denominations: '+(Array.isArray(d.cash_denominations)?'None recorded.':'Unavailable for this saved duty.')+'</p>';
     extra=printTable('Gun Readings & Fuel Sales',gunColumns,gunReportRows(d))+
       '<div class="financial-grid"><section>'+breakdown+'</section><section>'+paymentTable+cashTable+denominationTable+'<p class="mini-note">Cash handovers are included in actual receipts; not added again.</p></section></div>';
     if((d.credit_lines||[]).length)extra+=printTable('Credit Sales',creditColumns,creditReportRows(d));
     if((d.credit_collection_lines||[]).length)extra+=printTable('Credit Payments Received',collectionColumns,creditCollectionRows(d))+note(colNote);
     if((d.lube_lines||[]).length)extra+=printTable('Lubricant Sales',lubeColumns,lubeRows(d))+note(lubeModeNote(d));
     if(d.notes)extra+='<p class="notes"><strong>Notes:</strong> '+escapeHtml(d.notes)+'</p>';
   }
 }
 return '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>'+escapeHtml(d.cashier)+' – Duty '+(detailed?'Details':'Summary')+'</title><style>'+
 CSS+'</style></head><body><main class="sheet" id="dutyPrintSheet"><header><h1>'+escapeHtml(station)+'</h1>'+stationSub+'<div class="report-title">Cashier Duty '+(detailed?'Details':'Summary')+'</div></header><div class="meta">'+fields+'</div><div class="totals">'+totals+'</div>'+extra+'</main></body></html>';
}
function fit(w){
 const sheet=w.document.getElementById('dutyPrintSheet');if(!sheet)return;
 const oldStyle=sheet.getAttribute('style');
 sheet.style.setProperty('width','194mm');sheet.style.setProperty('padding','0');sheet.style.setProperty('max-width','none');
 const height=sheet.getBoundingClientRect().height;
 if(oldStyle===null)sheet.removeAttribute('style');else sheet.setAttribute('style',oldStyle);
 const available=278*96/25.4;
 const zoom=height>available?Math.max(.72,Math.min(1,available/height)):1;
 sheet.style.setProperty('--print-zoom',String(zoom));
}
async function show(w,d,detailed){w.document.open();w.document.write(markup(d,detailed));w.document.close();if(w.document.fonts?.ready)await w.document.fonts.ready;fit(w);w.focus();w.print();}
window.DutyPrint={markup,fit,show,escapeHtml,fmtMoney,fmtQty,fmtDate,gunColumns,creditColumns,collectionColumns,lubeColumns,gunReportRows,collectionReportRows,creditReportRows,creditCollectionRows,creditCollectionNote,cashSummaryRows,lubeRows,lubeModeNote};
const CSS=`@page{size:A4 portrait;margin:8mm}
 *{box-sizing:border-box}
 html,body{margin:0;padding:0;color:#142b37;font:9pt/1.2 Arial,sans-serif;background:#f3f5f7}
 .sheet{width:194mm;max-width:100%;margin:8mm auto;padding:0;background:white}
 header{text-align:center;padding:2mm 0 2.5mm;border-bottom:1.5pt solid #196477;margin-bottom:2.5mm}
 h1{font-size:16pt;line-height:1.15;margin:0 0 1mm;overflow-wrap:anywhere}
 .branch{font-size:10pt;color:#475761;font-weight:600;margin:0 0 1mm}
 .report-title{font-size:10pt;font-weight:700;text-transform:uppercase;letter-spacing:.3pt}
 .meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1mm 4mm;margin-bottom:2mm}
 .field{display:flex;align-items:baseline;justify-content:space-between;gap:2mm;border-bottom:0.5pt solid #d5dce0;padding:1mm 0;min-width:0}
 .field span{color:#43525a;flex:0 0 auto}.field strong{text-align:right;overflow-wrap:anywhere;min-width:0}
 .totals{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));border:0.7pt solid #a9b9bf;margin:2mm 0 3mm;break-inside:avoid}
 .metric{display:flex;flex-direction:column;gap:1mm;padding:1.8mm 2mm;border-right:.5pt solid #a9b9bf;min-width:0}
 .metric:last-child{border-right:0}.metric span{font-size:8pt;color:#42525a}.metric strong{font-size:11pt;overflow-wrap:anywhere}
 .excess strong{color:#15803d}.shortage strong{color:#b91c1c}
 h2{font-size:10pt;line-height:1.2;margin:2.5mm 0 1mm;break-after:avoid}
 table{width:100%;border-collapse:collapse;margin:0 0 1.8mm;table-layout:auto;font-size:8.25pt;line-height:1.18}
 td,th{border:.5pt solid #acb8be;padding:1.05mm 1.3mm;text-align:left;vertical-align:top;overflow-wrap:anywhere}
 thead th{background:#dceef2;font-weight:700}
 thead{display:table-header-group}tr{break-inside:avoid}
 td:last-child,th:last-child{text-align:right}
 .financial-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:2.8mm;align-items:start}
 .financial-grid section{min-width:0}.financial-grid td:last-child,.financial-grid th:last-child{white-space:nowrap}
 .mini-note{font-size:7.5pt;color:#52636b;margin:1mm 0 2mm;overflow-wrap:anywhere}
 .notes{margin:2mm 0;white-space:pre-wrap;overflow-wrap:anywhere}
 @media screen{.sheet{padding:4mm;width:202mm;box-shadow:0 1px 9px #bac5cd}}
 @media print{html,body{background:#fff;font-size:9pt}.sheet{width:194mm;max-width:none;margin:0 auto;padding:0;box-shadow:none;zoom:var(--print-zoom,1)}thead th,.metric strong{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
 .brief td:first-child{width:62%}
 .brief tr:last-child td{font-weight:700;background:#f1f6f8}
`;
})();
