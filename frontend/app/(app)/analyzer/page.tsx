"use client";
import { useEffect, useState } from "react";
import { api, download, post } from "@/lib/api";
import { Alert, Badge, Btn, Card, KV, sigLabel, sigTone, useAction } from "@/components/ui";

export function AnalysisView({ r }: { r: any }) {
  const s = r.signatures;
  return (<div className="space-y-4">
    <Alert kind="warn">{r.disclaimer}</Alert>
    <div className="grid gap-4 md:grid-cols-2">
      <Card title="Document">
        <KV k="File" v={r.filename} /><KV k="Size" v={`${r.size_bytes} bytes`} /><KV k="PDF version" v={r.pdf_version} /><KV k="Pages" v={r.page_count} />
        <KV k="Page size" v={r.pages?.[0] && `${r.pages[0].width_mm}×${r.pages[0].height_mm} mm (${r.pages[0].orientation})`} />
        {Object.entries(r.metadata ?? {}).map(([k, v]) => <KV key={k} k={k} v={v as string} />)}
        <KV k="XMP metadata" v={r.xmp?.present ? "present" : "absent"} />
        <div className="mt-2 text-sm"><span className="text-slate-500">SHA-256</span>
          <div className="mt-1 flex items-center gap-2"><code className="break-all rounded bg-slate-100 p-1 text-xs">{r.sha256}</code>
            <button className="text-xs underline" onClick={() => navigator.clipboard.writeText(r.sha256)}>copy</button></div></div>
      </Card>
      <Card title="Structure">
        <KV k="Encrypted" v={String(r.encryption?.encrypted)} /><KV k="JavaScript" v={String(r.javascript_present)} />
        <KV k="Annotations" v={r.annotations?.length} /><KV k="Form fields" v={r.form_fields?.length} />
        <KV k="Embedded files" v={r.embedded_files?.length} /><KV k="Hyperlinks" v={r.hyperlinks?.length} /><KV k="%%EOF markers" v={r.incremental_updates} />
        {r.encryption?.permissions && <KV k="Permissions" v={Object.entries(r.encryption.permissions).map(([k, v]) => `${k}:${v ? "yes" : "no"}`).join(" ")} />}
      </Card>
    </div>
    <Card title="Fonts"><table className="w-full text-sm"><tbody>{r.fonts?.map((f: any, i: number) => (<tr key={i} className="border-b">
      <td className="py-1">{f.name}</td><td>{f.type}</td><td>{f.embedded ? <Badge tone="green">embedded{f.subset ? " (subset)" : ""}</Badge> : <Badge tone="amber">not embedded</Badge>}</td></tr>))}</tbody></table></Card>
    <Card title="Images">{r.images?.length ? <ul className="text-sm">{r.images.map((i: any) => <li key={i.xref}>p{i.page}: {i.format} {i.width}×{i.height}</li>)}</ul> : <p className="text-sm text-slate-500">No embedded images.</p>}</Card>
    <Card title="Digital signatures">
      <Badge tone={sigTone(s.overall_status)}>{sigLabel(s.overall_status)}</Badge>
      <p className="mt-2 text-sm text-slate-600">{s.summary}</p>
      {s.signatures?.map((g: any, i: number) => (<div key={i} className="mt-3 rounded border p-3">
        <KV k="Field" v={g.field} /><KV k="ByteRange" v={g.byte_range?.join(", ")} /><KV k="Status" v={g.status} />
        <KV k="Integrity" v={String(g.intact)} /><KV k="Trusted" v={String(g.trusted)} /><KV k="Signing time" v={g.signing_time} />
        <KV k="Subject" v={g.signer_cert?.subject} /><KV k="Issuer" v={g.signer_cert?.issuer} />
        <KV k="Valid" v={g.signer_cert && `${g.signer_cert.not_before} → ${g.signer_cert.not_after}`} />
        <KV k="Self-signed" v={String(g.signer_cert?.self_signed)} /><KV k="Timestamp token" v={String(g.timestamp_token)} /><KV k="Revocation" v={g.revocation} /></div>))}
    </Card>
    <Card title="Findings"><ul className="list-disc pl-5 text-sm">{r.findings?.map((f: any, i: number) => <li key={i}><b>{f.severity}</b>: {f.message}</li>)}</ul></Card>
  </div>);
}

export default function Analyzer() {
  const [file, setFile] = useState<File | null>(null);
  const [res, setRes] = useState<any>(null); const [hist, setHist] = useState<any[]>([]);
  const { err, busy, run } = useAction();
  const load = () => api("/analyses").then(setHist);
  useEffect(() => { load(); }, []);
  return (<>
    <h1 className="text-2xl font-bold">PDF Technical Analyzer</h1>
    <Card>{err && <Alert>{err}</Alert>}
      <div className="flex flex-wrap items-center gap-3"><input type="file" accept="application/pdf" onChange={(e) => setFile(e.target.files?.[0] ?? null)} />
        <Btn disabled={!file || busy} onClick={() => run(async () => { const fd = new FormData(); fd.append("file", file!); const r = await post("/analyses", fd); setRes(r.result); setHist([r, ...hist]); })}>{busy ? "Analyzing…" : "Analyze"}</Btn></div></Card>
    {res && <AnalysisView r={res} />}
    <Card title="History"><ul className="space-y-1 text-sm">{hist.map((h) => (<li key={h.id} className="flex justify-between gap-3">
      <button className="underline" onClick={async () => setRes((await api(`/analyses/${h.id}`)).result)}>{h.filename}</button><Badge tone={sigTone(h.signature_status)}>{h.signature_status}</Badge>
      <button className="text-xs underline" onClick={() => download(`/analyses/${h.id}/report`, `analysis-${h.id}.json`)}>report</button></li>))}</ul></Card>
  </>);
}
