"use client";
import { ReactNode, useState } from "react";

export const Card = ({ title, children, actions }: { title?: string; children: ReactNode; actions?: ReactNode }) => (
  <section className="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
    {(title || actions) && (
      <div className="mb-3 flex items-center justify-between">
        <h2 className="text-sm font-semibold uppercase tracking-wide text-slate-600">{title}</h2>{actions}
      </div>)}
    {children}
  </section>
);
export const Btn = ({ children, ...p }: React.ButtonHTMLAttributes<HTMLButtonElement> & { children: ReactNode }) => (
  <button {...p} className={"rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 disabled:opacity-50 " + (p.className ?? "")}>{children}</button>
);
export const Input = (p: React.InputHTMLAttributes<HTMLInputElement> & { label: string }) => {
  const { label, ...rest } = p;
  const cls = rest.type === "color"
    ? "h-10 w-full cursor-pointer rounded-lg border border-slate-300 bg-white p-1"
    : "w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-900 focus:outline-none";
  return (<label className="block text-sm"><span className="mb-1 block text-slate-600">{label}</span>
    <input {...rest} className={cls} /></label>);
};
export const Select = (p: React.SelectHTMLAttributes<HTMLSelectElement> & { label: string }) => {
  const { label, children, ...rest } = p;
  return (<label className="block text-sm"><span className="mb-1 block text-slate-600">{label}</span>
    <select {...rest} className="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{children}</select></label>);
};
export const Alert = ({ kind = "error", children }: { kind?: "error" | "info" | "ok" | "warn"; children: ReactNode }) => {
  const c = { error: "bg-red-50 text-red-800 border-red-200", info: "bg-sky-50 text-sky-800 border-sky-200",
    ok: "bg-emerald-50 text-emerald-800 border-emerald-200", warn: "bg-amber-50 text-amber-900 border-amber-200" }[kind];
  return <div className={`rounded-lg border px-3 py-2 text-sm ${c}`}>{children}</div>;
};
export const Badge = ({ children, tone = "slate" }: { children: ReactNode; tone?: string }) => {
  const t: Record<string, string> = { slate: "bg-slate-100 text-slate-700", green: "bg-emerald-100 text-emerald-800",
    red: "bg-red-100 text-red-800", amber: "bg-amber-100 text-amber-900", blue: "bg-sky-100 text-sky-800" };
  return <span className={`rounded-full px-2 py-0.5 text-xs font-medium ${t[tone]}`}>{children}</span>;
};
export const KV = ({ k, v }: { k: string; v: ReactNode }) => (
  <div className="flex justify-between gap-4 border-b border-slate-100 py-1.5 text-sm"><span className="text-slate-500">{k}</span>
    <span className="break-all text-right font-medium">{v ?? "—"}</span></div>
);
export function useAction() {
  const [err, setErr] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const run = async <T,>(fn: () => Promise<T>): Promise<T | undefined> => {
    setErr(null); setBusy(true);
    try { return await fn(); } catch (e: any) { setErr(e.message ?? String(e)); } finally { setBusy(false); }
  };
  return { err, busy, run, setErr };
}
export const sigTone = (s?: string) =>
  ({ NO_SIGNATURE: "slate", INVALID: "red", VALID_UNTRUSTED: "amber", TRUSTED_VALID: "green", UNVERIFIABLE: "amber" } as any)[s ?? ""] ?? "slate";
export const sigLabel = (s?: string) =>
  ({ NO_SIGNATURE: "No digital signature", INVALID: "Signature present but INVALID", VALID_UNTRUSTED: "Cryptographically valid – certificate NOT trusted",
    TRUSTED_VALID: "Valid – chains to configured trust root", UNVERIFIABLE: "Signature could not be verified" } as any)[s ?? ""] ?? s;
