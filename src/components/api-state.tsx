"use client";
import { useEffect, useState } from "react";
import { AlertCircle, LoaderCircle, PackageOpen } from "lucide-react";
import type { ApiState } from "@/lib/api";

export function useApi<T>(request: () => Promise<ApiState<T>>) {
  const [state, setState] = useState<{ loading: boolean; data?: T; error?: string }>({ loading: true });
  const [attempt, setAttempt] = useState(0);
  useEffect(() => {
    let active = true;
    setState(current => ({ ...current, loading: true, error: undefined }));
    request().then(({ data }) => { if (active) setState({ loading: false, data }); })
      .catch((error: unknown) => { if (active) setState({ loading: false, error: error instanceof TypeError ? "We couldn’t reach the API. Check your connection or API URL and try again." : error instanceof Error ? error.message : "Something went wrong. Please try again." }); });
    return () => { active = false; };
  }, [request, attempt]);
  return { ...state, retry: () => setAttempt(value => value + 1) };
}

export function ApiStatus({ loading, error, empty, retry }: { loading?: boolean; error?: string; empty?: boolean; retry?: () => void }) {
  if (!loading && !error && !empty) return null;
  return <div className="api-state" role={error ? "alert" : "status"}>
    {loading ? <><LoaderCircle size={16} className="api-spinner"/><span>Loading your creative workspace…</span></> : error ? <><AlertCircle size={16}/><span>{error}</span>{retry && <button onClick={retry}>Try again</button>}</> : <><PackageOpen size={17}/><span>Nothing here yet. Create something to get started.</span></>}
  </div>;
}
