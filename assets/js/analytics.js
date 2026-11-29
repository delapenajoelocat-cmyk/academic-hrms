document.addEventListener('DOMContentLoaded', () => {
  'use strict';
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
  const renderLine = (el, rows) => {
    if (!el) return;
    if (!rows.length) { el.innerHTML='<div class="analytics-empty">No hiring data yet.</div>'; return; }
    const w=640,h=240,p=34,max=Math.max(1,...rows.map(r=>Number(r.count)||0));
    const pts=rows.map((r,i)=>`${p+i*((w-2*p)/Math.max(1,rows.length-1))},${h-p-(Number(r.count)||0)*(h-2*p)/max}`).join(' ');
    const labels=rows.map((r,i)=>`<text x="${p+i*((w-2*p)/Math.max(1,rows.length-1))}" y="${h-8}" text-anchor="middle" font-size="11">${esc(r.month)}</text>`).join('');
    el.innerHTML=`<svg class="analytics-svg" viewBox="0 0 ${w} ${h}" role="img" aria-label="Hiring trend">
      <line x1="${p}" y1="${h-p}" x2="${w-p}" y2="${h-p}" stroke="currentColor" opacity=".2"/>
      <polyline points="${pts}" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
      ${rows.map((r,i)=>{const x=p+i*((w-2*p)/Math.max(1,rows.length-1)),y=h-p-(Number(r.count)||0)*(h-2*p)/max;return `<circle cx="${x}" cy="${y}" r="4" fill="currentColor"><title>${esc(r.month)}: ${Number(r.count)||0}</title></circle>`}).join('')}
      ${labels}</svg>`;
  };
  const renderBars = (el, rows) => {
    if (!el) return;
    if (!rows.length) { el.innerHTML='<div class="analytics-empty">No department data yet.</div>'; return; }
    const w=640,h=240,p=34,max=Math.max(1,...rows.map(r=>Number(r.count)||0)),bw=(w-2*p)/rows.length*.62;
    el.innerHTML=`<svg class="analytics-svg" viewBox="0 0 ${w} ${h}" role="img" aria-label="Employees by department">
      <line x1="${p}" y1="${h-p}" x2="${w-p}" y2="${h-p}" stroke="currentColor" opacity=".2"/>
      ${rows.map((r,i)=>{const val=Number(r.count)||0,x=p+i*((w-2*p)/rows.length)+(w-2*p)/rows.length*.19,y=h-p-val*(h-2*p)/max;
        return `<rect x="${x}" y="${y}" width="${bw}" height="${h-p-y}" rx="5" fill="currentColor"><title>${esc(r.department)}: ${val}</title></rect><text x="${x+bw/2}" y="${h-8}" text-anchor="middle" font-size="11">${esc(r.department)}</text>`}).join('')}
    </svg>`;
  };
  async function refresh() {
    const btn=document.getElementById('refreshAnalytics'); if(btn) btn.disabled=true;
    try {
      const res=await fetch('index.php?page=analytics&format=json',{credentials:'same-origin',headers:{'Accept':'application/json'}});
      if(!res.ok) throw new Error('Analytics request failed');
      const data=await res.json(); if(!data.ok) throw new Error('Analytics unavailable');
      Object.entries(data.kpis||{}).forEach(([k,v])=>{const e=document.querySelector(`[data-kpi="${k}"]`);if(e)e.textContent=Number(v).toLocaleString()});
      renderLine(document.getElementById('hiringChart'),data.hiring_trend||[]);
      renderBars(document.getElementById('departmentChart'),data.departments||[]);
      const updated=document.getElementById('analyticsUpdated'); if(updated) updated.textContent=`Updated ${new Date(data.generated_at).toLocaleString()}`;
    } catch(e) {
      const updated=document.getElementById('analyticsUpdated'); if(updated) updated.textContent='Analytics could not be refreshed. Please try again.';
    } finally { if(btn) btn.disabled=false; }
  }
  document.getElementById('refreshAnalytics')?.addEventListener('click',refresh);
  if (document.getElementById('refreshAnalytics')) { refresh(); setInterval(refresh, 60000); }
});
