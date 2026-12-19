"use client";
import { useEffect, useState } from "react";
import { api } from "@/lib/api";
import { Alert, Badge, Card, KV } from "@/components/ui";

export default function Settings() {
  const [s, setS] = useState<any>(null); useEffect(() => { api("/system").then(setS); }, []);
  if (!s) return <p>Loading…</p>;
  return (<><h1 className="text-2xl font-bold">System Settings</h1>
    <Alert kind="info">Settings are environment-driven (backend <code>.env</code>). They are shown read-only here by design.</Alert>
    <Card title="Mode"><KV k="Effective mode" v={<Badge tone={s.mode.production_unlocked ? "green" : "amber"}>{s.mode.label}</Badge>} /><KV k="Requested" v={s.mode.requested_mode} />
      <KV k="Production enabled flag" v={String(s.mode.production_enabled_flag)} /><KV k="Missing authorization references" v={s.mode.missing_authorizations.join(", ") || "none"} />
      <p className="mt-2 text-xs text-slate-500">This system never grants authorization. Production unlocks only when the bank&apos;s approval references are recorded by an operator in the environment.</p></Card>
    <Card title="Services"><KV k="PDF engine" v={s.pdf_engine} /><KV k="Signing driver" v={s.signing_driver} /><KV k="Analyzer URL" v={s.analyzer_url} />
      <KV k="Oracle configured" v={String(s.oracle_configured)} /><KV k="Verification base URL" v={s.verification_base_url ?? "not configured"} />
      <KV k="Audit chain intact" v={<Badge tone={s.audit_chain_intact ? "green" : "red"}>{String(s.audit_chain_intact)}</Badge>} /></Card></>);
}
