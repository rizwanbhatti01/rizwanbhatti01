export const API = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api";
const KEY = "bss_token";

export const getToken = () => (typeof window === "undefined" ? null : sessionStorage.getItem(KEY));
export const setToken = (t: string | null) =>
  t ? sessionStorage.setItem(KEY, t) : sessionStorage.removeItem(KEY);

export class ApiError extends Error {
  constructor(public status: number, message: string, public body?: unknown) { super(message); }
}

async function raw(path: string, init: RequestInit = {}): Promise<Response> {
  const headers = new Headers(init.headers);
  headers.set("Accept", "application/json");
  const t = getToken();
  if (t) headers.set("Authorization", `Bearer ${t}`);
  if (init.body && !(init.body instanceof FormData)) headers.set("Content-Type", "application/json");
  const res = await fetch(API + path, { ...init, headers });
  if (res.status === 401 && typeof window !== "undefined" && !path.startsWith("/auth/login")) {
    setToken(null); window.location.href = "/login";
  }
  if (!res.ok) {
    let body: any = null; try { body = await res.json(); } catch {}
    const msg = body?.message ?? (body?.errors ? Object.values(body.errors).flat().join(" ") : res.statusText);
    throw new ApiError(res.status, msg, body);
  }
  return res;
}

export async function api<T = any>(path: string, init: RequestInit = {}): Promise<T> {
  const r = await raw(path, init);
  return r.status === 204 ? (undefined as T) : r.json();
}
export const post = <T = any>(p: string, body?: unknown) =>
  api<T>(p, { method: "POST", body: body instanceof FormData ? body : JSON.stringify(body ?? {}) });
export const put = <T = any>(p: string, body: unknown) => api<T>(p, { method: "PUT", body: JSON.stringify(body) });
export const del = (p: string) => api(p, { method: "DELETE" });

/** Fetch an authenticated binary (PDF/PNG) and return an object URL. */
export async function blobUrl(path: string, init: RequestInit = {}): Promise<string> {
  const r = await raw(path, { ...init, headers: { Accept: "application/pdf" } });
  return URL.createObjectURL(await r.blob());
}
export async function download(path: string, filename: string) {
  const url = await blobUrl(path);
  const a = document.createElement("a"); a.href = url; a.download = filename; a.click();
  setTimeout(() => URL.revokeObjectURL(url), 5000);
}
