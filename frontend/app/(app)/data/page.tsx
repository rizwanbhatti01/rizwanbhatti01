"use client";
import { useEffect, useState } from "react";
import { api, del, post, put } from "@/lib/api";
import { Alert, Btn, Card, Input, Select, useAction } from "@/components/ui";
import { can, useMe } from "@/components/Shell";

const blank = { posted_at: "", channel: "Online", type: "Debit", description: "", credit: "", debit: "" };

export default function Data() {
  const me = useMe(); const edit = can(me, "manage_demo_data");
  const [customers, setCustomers] = useState<any[]>([]);
  const [acc, setAcc] = useState<any>(null);
  const [tx, setTx] = useState<any>(null);
  const [form, setForm] = useState<any>(blank); const [editing, setEditing] = useState<number | null>(null);
  const [cust, setCust] = useState({ full_name: "", address: "" });
  const { err, run } = useAction();
  const loadC = () => api("/customers").then(setCustomers);
  const loadT = (id = acc?.id) => id && api(`/accounts/${id}/transactions`).then(setTx);
  useEffect(() => { loadC(); }, []);
  useEffect(() => { if (acc) loadT(acc.id); }, [acc]);
  const accounts = customers.flatMap((c) => c.accounts.map((a: any) => ({ ...a, customer: c })));
  return (<>
    <h1 className="text-2xl font-bold">Customers &amp; Transactions</h1>
    <Alert kind="info">All records here are <b>test fixtures</b>. Addresses entered here are never treated as bank-verified. In production mode this data is read-only from the authorized bank source.</Alert>
    {err && <Alert>{err}</Alert>}
    <div className="grid gap-4 md:grid-cols-2">
      <Card title="Customers">
        <ul className="mb-3 space-y-1 text-sm">{customers.map((c) => (<li key={c.id} className="flex justify-between"><span>{c.full_name} <span className="text-slate-400">– {c.address ? "address on file" : "NO ADDRESS"}</span></span>
          {edit && <button className="text-red-600 underline" onClick={() => run(async () => { await del(`/customers/${c.id}`); loadC(); })}>delete</button>}</li>))}</ul>
        {edit && (<div className="space-y-2"><Input label="Customer name" value={cust.full_name} onChange={(e) => setCust({ ...cust, full_name: e.target.value })} />
          <Input label="Residential address" value={cust.address} onChange={(e) => setCust({ ...cust, address: e.target.value })} />
          <Btn onClick={() => run(async () => { await post("/customers", cust); setCust({ full_name: "", address: "" }); loadC(); })}>Add fixture customer</Btn></div>)}
      </Card>
      <Card title="Transactions">
        <Select label="Account" value={acc?.id ?? ""} onChange={(e) => setAcc(accounts.find((a) => String(a.id) === e.target.value) ?? null)}>
          <option value="">Select…</option>{accounts.map((a) => <option key={a.id} value={a.id}>{a.customer.full_name} – {a.account_number} ({a.currency})</option>)}</Select>
        {acc && <p className="mt-2 text-xs text-slate-500">IBAN {acc.iban} · {acc.account_type}</p>}
      </Card>
    </div>
    {acc && tx && (<Card title={`Ledger – opening ${tx.opening_balance} · closing ${tx.closing_balance} ${acc.currency}`}>
      <div className="overflow-x-auto"><table className="w-full text-left text-xs"><thead><tr className="border-b text-slate-500">
        {["Date/time", "Channel", "Type", "Description", "Txn ID", "Credit", "Debit", "Balance", ""].map((h) => <th key={h} className="p-1.5">{h}</th>)}</tr></thead>
        <tbody>{tx.rows.map((t: any) => (<tr key={t.id} className="border-b">
          <td className="p-1.5">{String(t.posted_at).slice(0, 16)}</td><td>{t.channel}</td><td>{t.type}</td><td>{t.description}</td><td>{t.transaction_id}</td>
          <td className="text-right">{Number(t.credit) ? t.credit : ""}</td><td className="text-right">{Number(t.debit) ? t.debit : ""}</td><td className="text-right font-medium">{t.running_balance}</td>
          <td className="whitespace-nowrap p-1.5">{edit && (<><button className="underline" onClick={() => { setEditing(t.id); setForm({ ...t, posted_at: String(t.posted_at).slice(0, 16).replace(" ", "T"), credit: Number(t.credit) ? t.credit : "", debit: Number(t.debit) ? t.debit : "" }); }}>edit</button>{" "}
            <button className="text-red-600 underline" onClick={() => run(async () => { await del(`/transactions/${t.id}`); loadT(); })}>del</button></>)}</td></tr>))}</tbody></table></div>
      {edit && (<div className="mt-4 grid gap-2 md:grid-cols-4">
        <Input label="Date/time" type="datetime-local" value={form.posted_at} onChange={(e) => setForm({ ...form, posted_at: e.target.value })} />
        <Input label="Channel" value={form.channel} onChange={(e) => setForm({ ...form, channel: e.target.value })} />
        <Input label="Type" value={form.type} onChange={(e) => setForm({ ...form, type: e.target.value })} />
        <Input label="Description" value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} />
        <Input label="Credit" inputMode="decimal" value={form.credit} onChange={(e) => setForm({ ...form, credit: e.target.value })} />
        <Input label="Debit" inputMode="decimal" value={form.debit} onChange={(e) => setForm({ ...form, debit: e.target.value })} />
        <div className="flex items-end gap-2"><Btn onClick={() => run(async () => {
          const body = { ...form, credit: form.credit || null, debit: form.debit || null };
          editing ? await put(`/transactions/${editing}`, body) : await post(`/accounts/${acc.id}/transactions`, body);
          setForm(blank); setEditing(null); loadT(); })}>{editing ? "Save" : "Add"}</Btn>
          {editing && <button className="text-sm underline" onClick={() => { setEditing(null); setForm(blank); }}>cancel</button>}</div></div>)}
    </Card>)}
  </>);
}
