"use client";
import { useEffect, useState } from "react";
import { api, post, put } from "@/lib/api";
import { Alert, Badge, Btn, Card, Input, Select, useAction } from "@/components/ui";

const ROLES = ["super_admin", "administrator", "developer", "auditor", "read_only"];
export default function Users() {
  const [users, setUsers] = useState<any[]>([]); const [f, setF] = useState({ name: "", email: "", password: "", role: "read_only" });
  const { err, run } = useAction(); const load = () => api("/users").then(setUsers); useEffect(() => { load(); }, []);
  return (<>
    <h1 className="text-2xl font-bold">User Management</h1>{err && <Alert>{err}</Alert>}
    <Card title="Users"><table className="w-full text-sm"><tbody>{users.map((u) => (<tr key={u.id} className="border-b"><td className="py-1.5">{u.name}</td><td>{u.email}</td>
      <td><select value={u.role} className="rounded border px-1" onChange={(e) => run(async () => { await put(`/users/${u.id}`, { role: e.target.value }); load(); })}>{ROLES.map((r) => <option key={r}>{r}</option>)}</select></td>
      <td>{u.active ? <Badge tone="green">active</Badge> : <Badge tone="red">disabled</Badge>}</td>
      <td><button className="underline" onClick={() => run(async () => { await put(`/users/${u.id}`, { active: !u.active }); load(); })}>{u.active ? "disable" : "enable"}</button></td></tr>))}</tbody></table></Card>
    <Card title="Add user"><div className="grid gap-3 md:grid-cols-5">
      <Input label="Name" value={f.name} onChange={(e) => setF({ ...f, name: e.target.value })} /><Input label="Email" type="email" value={f.email} onChange={(e) => setF({ ...f, email: e.target.value })} />
      <Input label="Password (min 12)" type="password" value={f.password} onChange={(e) => setF({ ...f, password: e.target.value })} />
      <Select label="Role" value={f.role} onChange={(e) => setF({ ...f, role: e.target.value })}>{ROLES.map((r) => <option key={r}>{r}</option>)}</Select>
      <div className="flex items-end"><Btn onClick={() => run(async () => { await post("/users", f); setF({ name: "", email: "", password: "", role: "read_only" }); load(); })}>Create</Btn></div></div></Card></>);
}
