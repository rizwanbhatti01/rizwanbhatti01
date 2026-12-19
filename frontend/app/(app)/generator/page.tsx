"use client";
import { useEffect, useState } from "react";
import { api, blobUrl, download, post } from "@/lib/api";
import { Alert, Badge, Btn, Card, Input, Select, useAction } from "@/components/ui";
import { can, useMe } from "@/components/Shell";

export default function Generator() {
  const me = useMe();
  const [accounts, setAccounts] = useState<any[]>([]);
  const [statements, setStatements] = useState<any[]>([]);
  const [f, setF] = useState({ account_id: "", period_start: "2026-03-01", period_end: "2026-03-31", issue_date: new Date().toISOString().slice(0, 10) });
  const [pdf, setPdf] = useState<string | null>(null);
  const [msg, setMsg] = useState<string | null>(null);
  const { err, busy, run } = useAction();
  const load = () => api("/statements").then(setStatements);
  useEffect(() => {
    api("/customers").then((cs) => setAccounts(cs.flatMap((c: any) => c.accounts.map((a: any) => ({ ...a, customer: c.full_name })))));
    load();
  }, []);
  const preview = (id: number) => run(async () => setPdf(await blobUrl(`/statements/${id}/file?inline=1`)));
  return (<>
    <h1 className="text-2xl font-bold">Statement Generator</h1>
    <Card title="Generate statement">
      {err && <Alert>{err}</Alert>}{msg && <Alert kind="ok">{msg}</Alert>}
      <div className="mt-3 grid gap-3 md:grid-cols-4">
        <Select label="Account" value={f.account_id} onChange={(e) => setF({ ...f, account_id: e.target.value })}>
          <option value="">Select…</option>{accounts.map((a) => <option key={a.id} value={a.id}>{a.customer} – {a.account_number}</option>)}</Select>
        <Input label="Period start" type="date" value={f.period_start} onChange={(e) => setF({ ...f, period_start: e.target.value })} />
        <Input label="Period end" type="date" value={f.period_end} onChange={(e) => setF({ ...f, period_end: e.target.value })} />
        <Input label="Issue date" type="date" value={f.issue_date} onChange={(e) => setF({ ...f, issue_date: e.target.value })} />
      </div>
      <p className="my-2 text-xs text-slate-500">Statements are blocked when the customer has no address on record. Fixture data is never marked as bank-verified.</p>
      <Btn disabled={busy || !f.account_id || !can(me, "generate")} onClick={() => run(async () => {
        setMsg(null);
        const s = await post("/statements", f); setMsg(`Generated ${s.reference}`); await load(); await preview(s.id); })}>Generate</Btn>
    </Card>
    <div className="grid gap-4 md:grid-cols-3">
      <Card title="Issued statements"><ul className="divide-y divide-slate-100 text-sm">{statements.map((s) => (
        <li key={s.id} className="space-y-1 py-2 first:pt-0">
          <div className="flex flex-wrap items-center gap-1.5">
            <span className="font-mono text-xs font-medium break-all">{s.reference}</span>
            {s.is_demo && <Badge tone="amber">fixture</Badge>}
            {s.signed && <Badge tone="blue">test-signed</Badge>}
            {s.status === "revoked" && <Badge tone="red">revoked</Badge>}
          </div>
          <div className="flex flex-wrap gap-3 text-xs">
            <button className="underline" onClick={() => preview(s.id)}>Preview</button>
            {can(me, "download") && <button className="underline" onClick={() => download(`/statements/${s.id}/file`, s.reference + ".pdf")}>Download</button>}
            {can(me, "revoke") && s.status !== "revoked" && <button className="text-red-600 underline" onClick={() => { const reason = window.prompt("Reason for revoking (min 5 chars)"); if (reason) run(async () => { await post(`/statements/${s.id}/revoke`, { reason }); load(); }); }}>Revoke</button>}
            {can(me, "sign_test") && <button className="underline" title="Isolated test only – self-signed" onClick={() => run(async () => { await post(`/statements/${s.id}/sign-test`); load(); })}>Test-sign</button>}
          </div>
        </li>))}</ul></Card>
      <div className="md:col-span-2"><Card title="PDF preview">{pdf ? <iframe src={pdf} className="h-[75vh] w-full rounded border" title="PDF preview" /> : <p className="text-sm text-slate-500">Generate or select a statement to preview.</p>}</Card></div>
    </div>
  </>);
}
