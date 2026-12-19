"use client";
import { useRouter } from "next/navigation";
import { useState } from "react";
import { post, setToken } from "@/lib/api";
import { Alert, Btn, Input, useAction } from "@/components/ui";

export default function Login() {
  const [email, setEmail] = useState(""); const [password, setPassword] = useState("");
  const { err, busy, run } = useAction(); const router = useRouter();
  return (
    <div className="flex min-h-screen items-center justify-center bg-slate-100 p-4">
      <form className="w-full max-w-sm space-y-4 rounded-xl bg-white p-6 shadow"
        onSubmit={async (e) => { e.preventDefault(); const r = await run(() => post("/auth/login", { email, password })); if (r) { setToken(r.token); router.replace("/"); } }}>
        <h1 className="text-xl font-bold">Bank Statement Studio</h1>
        <p className="text-sm text-slate-500">Sign in with your assigned account.</p>
        {err && <Alert>{err}</Alert>}
        <Input label="Email" type="email" value={email} onChange={(e) => setEmail(e.target.value)} required autoComplete="username" />
        <Input label="Password" type="password" value={password} onChange={(e) => setPassword(e.target.value)} required autoComplete="current-password" />
        <Btn disabled={busy} className="w-full">{busy ? "Signing in…" : "Sign in"}</Btn>
      </form>
    </div>
  );
}
