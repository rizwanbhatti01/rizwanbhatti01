"use client";
import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { createContext, ReactNode, useContext, useEffect, useState } from "react";
import { api, getToken, post, setToken } from "@/lib/api";
import { Badge } from "./ui";

type Me = { name: string; role: string; abilities: string[]; mode: { label: string } };
const Ctx = createContext<Me | null>(null);
export const useMe = () => useContext(Ctx)!;
export const can = (me: Me, a: string) => me.abilities.includes("*") || me.abilities.includes(a);

const NAV: [string, string, string][] = [
  ["/", "Dashboard", "view"], ["/generator", "Statement Generator & Preview", "view"], ["/data", "Customers & Transactions", "view"],
  ["/analyzer", "PDF Analyzer", "analyze"], ["/qa", "PDF Quality Assurance", "qa"], ["/branding", "Branding", "view"],
  ["/users", "Users", "manage_users"], ["/audit", "Audit Logs", "view_audit"], ["/settings", "System Settings", "view_settings"],
];

export default function Shell({ children }: { children: ReactNode }) {
  const [me, setMe] = useState<Me | null>(null);
  const [open, setOpen] = useState(false);
  const path = usePathname(); const router = useRouter();
  useEffect(() => {
    if (!getToken()) { router.replace("/login"); return; }
    api("/me").then(setMe).catch(() => router.replace("/login"));
  }, [router]);
  if (!me) return <div className="p-10 text-slate-500">Loading…</div>;
  const items = NAV.filter(([, , a]) => can(me, a));
  return (
    <Ctx.Provider value={me}>
      <div className="flex min-h-screen bg-slate-50 text-slate-900">
        <aside className={`${open ? "block" : "hidden"} fixed inset-y-0 z-20 w-64 bg-slate-900 p-4 text-slate-200 md:static md:block`}>
          <div className="mb-6 text-lg font-bold text-white">Bank Statement Studio</div>
          <nav className="space-y-1">
            {items.map(([href, label]) => (
              <Link key={href} href={href} onClick={() => setOpen(false)}
                className={`block rounded-lg px-3 py-2 text-sm ${path === href ? "bg-slate-700 text-white" : "hover:bg-slate-800"}`}>{label}</Link>))}
          </nav>
        </aside>
        <div className="flex-1">
          <header className="flex items-center justify-between border-b bg-white px-5 py-3">
            <button className="md:hidden" onClick={() => setOpen(!open)} aria-label="Menu">☰</button>
            <Badge tone={me.mode.label === "PRODUCTION" ? "green" : "amber"}>{me.mode.label}</Badge>
            <div className="flex items-center gap-3 text-sm">
              <span>{me.name} <Badge tone="blue">{me.role}</Badge></span>
              <button className="text-slate-500 underline" onClick={async () => { await post("/auth/logout").catch(() => {}); setToken(null); router.replace("/login"); }}>Sign out</button>
            </div>
          </header>
          <main className="mx-auto max-w-6xl space-y-5 p-5">{children}</main>
        </div>
      </div>
    </Ctx.Provider>
  );
}
