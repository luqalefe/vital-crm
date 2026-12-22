@pushOnce('styles')
<style>
.imo{--l:#d1d5db;color:#1f2937;font-size:14px}.dark .imo{--l:#374151;color:#e5e7eb}
.imo-caixa{background:#fff;border:1px solid var(--l);border-radius:8px;padding:16px}.dark .imo-caixa{background:#111827}
.imo h2{font-size:16px;font-weight:600;margin-bottom:12px}.imo h3{font-weight:600;margin-bottom:8px}
.imo-grade{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(170px,1fr))}.imo-larga{grid-column:1/-1}
.imo label>span{display:block;font-size:12px;font-weight:500;margin-bottom:4px}
.imo input:not([type=checkbox]),.imo select,.imo textarea{width:100%;border:1px solid var(--l);border-radius:6px;padding:8px 10px;background:transparent;color:inherit}.dark .imo option{background:#111827}
.imo-erro{color:#dc2626;font-size:12px}.imo-linha{display:flex;gap:12px;align-items:center;flex-wrap:wrap;padding:10px 0;border-top:1px solid var(--l)}.imo-linha:first-of-type{border-top:0}
.imo-linha img{width:72px;height:54px;object-fit:cover;border-radius:6px}.imo-cresce{flex:1;min-width:180px}.imo-suave{opacity:.75}
.imo-selo{border:1px solid var(--l);border-radius:6px;padding:2px 8px;font-size:12px;font-weight:600}.imo-pilha{display:grid;gap:16px}
.imo summary{cursor:pointer;font-weight:600;padding:8px 0}.imo-topo{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.imo-topo h1{font-size:20px;font-weight:700}
.imo-fotos{display:grid;gap:8px;grid-template-columns:repeat(auto-fill,minmax(180px,1fr))}.imo-fotos img{width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:6px}
.imo form.imo-em-linha{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.imo form.imo-em-linha input:not([type=checkbox]){width:auto}.imo form.imo-em-linha input[type=number]{width:104px}
.imo-conversa{max-height:360px;overflow-y:auto;display:flex;flex-direction:column;gap:8px;margin-bottom:12px}
.imo-fala{max-width:80%;align-self:flex-start;border:1px solid var(--l);border-radius:8px;padding:8px 12px;overflow-wrap:anywhere}.imo-fala p{white-space:pre-line}.imo-fala small{opacity:.75}
.imo-nossa{align-self:flex-end;background:#dbe6f2;color:#0d2036}.imo-espera{background:#ffb347;color:#04203f;border-color:#ffb347}:has(> [data-imobiliaria]){min-width:0}.imo [hidden]{display:none}
</style>
@endPushOnce
