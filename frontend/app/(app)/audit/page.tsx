"use client";
import { useEffect, useState } from "react";
import { api } from "@/lib/api";
import { Card } from "@/components/ui";

export default function Audit() {
  const [rows, setRows] = useState<any[]>([]); useEffect(() => { api("/audit").then(setRows); }, []);
  return (<><h1 className="text-2xl font-bold">Audit Logs</h1>
    <Card><div className="overflow-x-auto"><table className="w-full text-left text-xs"><thead><tr className="border-b text-slate-500"><th className="p-1">#</th><th>Time</th><th>User</th><th>Action</th><th>Entity</th><th>IP</th><th>Hash</th></tr></thead>
      <tbody>{rows.map((r) => (<tr key={r.id} className="border-b"><td className="p-1">{r.id}</td><td>{new Date(r.created_at).toLocaleString()}</td><td>{r.user_id ?? "—"}</td><td>{r.action}</td><td>{r.entity} {r.entity_id}</td><td>{r.ip}</td><td className="font-mono">{r.hash.slice(0, 10)}…</td></tr>))}</tbody></table></div></Card></>);
}
