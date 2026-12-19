"use client";
import { useEffect, useRef, useState } from "react";
import { api, blobUrl, post, put } from "@/lib/api";
import { Alert, Btn, Card, Input, Select, useAction } from "@/components/ui";
import { can, useMe } from "@/components/Shell";

export default function Branding() {
  const me = useMe(); const editable = can(me, "edit_branding");
  const [b, setB] = useState<any>(null); const [pdf, setPdf] = useState<string | null>(null);
  const { err, busy, run } = useAction(); const [saved, setSaved] = useState(false);
  const timer = useRef<any>(null);
  useEffect(() => { api("/branding").then(setB); }, []);
  // Debounced live preview with the UNSAVED form values (fixture sample data).
  useEffect(() => {
    if (!b || !editable) return;
    clearTimeout(timer.current);
    timer.current = setTimeout(async () => {
      const { id, logo_path, created_at, updated_at, ...body } = b;
      try { setPdf(await blobUrl("/branding/preview", { method: "POST", body: JSON.stringify(body) })); } catch {}
    }, 700);
    return () => clearTimeout(timer.current);
  }, [b, editable]);
  if (!b) return <p>Loading…</p>;
  const s = (k: string) => (e: any) => setB({ ...b, [k]: e.target.value });
  const lay = (k: string, v: any) => setB({ ...b, layout: { ...(b.layout ?? {}), [k]: v } });
  return (<>
    <h1 className="text-2xl font-bold">Branding Settings</h1>
    <Alert kind="warn">Use only branding your organization is authorized to use. Do not copy another institution&apos;s logo, identity, disclaimer, identifiers or certificates.</Alert>
    {err && <Alert>{err}</Alert>}{saved && <Alert kind="ok">Saved.</Alert>}
    <div className="grid gap-4 md:grid-cols-2">
      <Card title="Settings"><fieldset disabled={!editable} className="space-y-3">
        <Input label="Bank name" value={b.bank_name} onChange={s("bank_name")} />
        <div className="grid grid-cols-3 gap-2">
          <Input label="Primary" type="color" value={b.primary_color} onChange={s("primary_color")} />
          <Input label="Secondary" type="color" value={b.secondary_color} onChange={s("secondary_color")} />
          <Input label="Background" type="color" value={b.background_color} onChange={s("background_color")} /></div>
        <Input label="Address" value={b.address ?? ""} onChange={s("address")} /><Input label="Website" value={b.website ?? ""} onChange={s("website")} />
        <Input label="Support email" value={b.support_email ?? ""} onChange={s("support_email")} /><Input label="Support phone" value={b.support_phone ?? ""} onChange={s("support_phone")} />
        <Input label="Footer text" value={b.footer_text ?? ""} onChange={s("footer_text")} />
        <label className="block text-sm"><span className="mb-1 block text-slate-600">Approved disclaimer</span>
          <textarea className="w-full rounded-lg border border-slate-300 p-2 text-sm" rows={3} value={b.disclaimer ?? ""} onChange={s("disclaimer")} /></label>
        <div className="grid grid-cols-2 gap-2">
          <Select label="Logo position" value={b.layout?.logo_position ?? "left"} onChange={(e) => lay("logo_position", e.target.value)}><option>left</option><option>right</option></Select>
          <label className="flex items-end gap-2 pb-2 text-sm"><input type="checkbox" checked={b.layout?.show_logo ?? true} onChange={(e) => lay("show_logo", e.target.checked)} /> Show logo</label></div>
        <label className="flex gap-2 text-sm"><input type="checkbox" checked={!!b.authorized_branding} onChange={(e) => setB({ ...b, authorized_branding: e.target.checked })} />
          I confirm this branding is authorized for use by my organization</label>
        <label className="block text-sm"><span className="mb-1 block text-slate-600">Logo (PNG/JPG, max 1 MB)</span>
          <input type="file" accept="image/png,image/jpeg" onChange={(e) => run(async () => { const fd = new FormData(); fd.append("logo", e.target.files![0]); setB(await post("/branding/logo", fd)); })} /></label>
        <Btn disabled={busy} onClick={() => run(async () => { const { id, logo_path, created_at, updated_at, ...body } = b; setB(await put("/branding", body)); setSaved(true); setTimeout(() => setSaved(false), 2500); })}>Save</Btn>
      </fieldset></Card>
      <Card title="Live preview">{pdf ? <iframe src={pdf} className="h-[80vh] w-full rounded border" title="Branding preview" /> : <p className="text-sm text-slate-500">Preview appears as you edit.</p>}</Card>
    </div></>);
}
