"use client";
import { useEffect, useState } from "react";
import { api } from "@/lib/api";
import { Badge, Card } from "@/components/ui";

export default function Dashboard() {
  const [d, setD] = useState<any>(null);
  useEffect(() => { api("/dashboard").then(setD); }, []);
  if (!d) return <p>Loading…</p>;
  const c = d.counts;
  const stats: [string, number][] = [["Statements generated", c.statements_generated], ["PDF analyses", c.pdf_analyses],
    ["QA reports", c.qa_reports], ["Checks passed", c.validations_passed], ["Checks failed", c.validations_failed]];
  return (<>
    <h1 className="text-2xl font-bold">Dashboard</h1>
    {d.mode.label !== "PRODUCTION" && (
      <div className="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
        Mode: <b>{d.mode.label}</b>. Official issuance is disabled; documents are built from test fixtures.
        {d.mode.missing_authorizations?.length > 0 && <> Missing authorizations: {d.mode.missing_authorizations.join(", ")}.</>}
      </div>)}
    <div className="grid grid-cols-2 gap-4 md:grid-cols-5">
      {stats.map(([k, v]) => (<Card key={k}><div className="text-3xl font-bold">{v}</div><div className="text-xs text-slate-500">{k}</div></Card>))}
    </div>
    <div className="grid gap-4 md:grid-cols-3">
      <Card title="Recent activity"><ul className="space-y-1 text-sm">{d.recent_activity.map((a: any) => (
        <li key={a.id} className="flex justify-between"><span>{a.action}</span><span className="text-slate-400">{new Date(a.created_at).toLocaleTimeString()}</span></li>))}</ul></Card>
      <Card title="Recent statements"><ul className="space-y-1 text-sm">{d.recent_statements.map((s: any) => (
        <li key={s.id}>{s.reference} {s.is_demo && <Badge tone="amber">fixture</Badge>}</li>))}</ul></Card>
      <Card title="Recent PDF analyses"><ul className="space-y-1 text-sm">{d.recent_analyses.map((s: any) => (
        <li key={s.id}>{s.filename} <Badge>{s.signature_status}</Badge></li>))}</ul></Card>
    </div>
  </>);
}
