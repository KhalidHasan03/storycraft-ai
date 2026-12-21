import { activity, artifact, characters, projects, scenes, templates } from "./fixtures";
export type ApiState<T> = { data: T; source: "mock" | "real" };
export const useMocks = process.env.NEXT_PUBLIC_API_MODE !== "real";
const baseUrl = (process.env.NEXT_PUBLIC_API_BASE_URL ?? "/api/v1").replace(/\/$/, "");
const projectId = process.env.NEXT_PUBLIC_PROJECT_ID;
const workspaceId = process.env.NEXT_PUBLIC_WORKSPACE_ID;
const briefId = process.env.NEXT_PUBLIC_BRIEF_ID;
const storyboardId = process.env.NEXT_PUBLIC_STORYBOARD_ID;
export async function apiGet<T>(path: string, fixture: T): Promise<ApiState<T>> {
  if (useMocks) return { data: fixture, source: "mock" };
  const response = await fetch(`${baseUrl}/${path.replace(/^\//, "")}`, { credentials: "include", headers: { Accept: "application/json" } });
  if (!response.ok) {
    let message = `API request failed (${response.status})`;
    try { const payload = await response.json() as { error?: { message?: string } }; message = payload.error?.message ?? message; } catch { /* Keep the status based message when the response is not JSON. */ }
    throw new Error(message);
  }
  const payload = await response.json() as { data?: T };
  if (payload.data === undefined || payload.data === null) throw new Error("The API returned an empty response. Please try again.");
  return { data: payload.data, source: "real" };
}
export const api = {
  projects: () => useMocks ? apiGet("/workspaces/current/projects", projects) : workspaceId ? apiGet(`/workspaces/${workspaceId}/projects`, projects) : Promise.reject(new Error("Set NEXT_PUBLIC_WORKSPACE_ID to load projects from the API.")),
  templates: async () => ({ data: templates, source: "mock" as const }),
  activity: async () => ({ data: activity, source: "mock" as const }),
  artifact: () => useMocks ? apiGet("/briefs/current", artifact) : briefId ? apiGet(`/briefs/${briefId}`, artifact) : Promise.reject(new Error("Set NEXT_PUBLIC_BRIEF_ID to load a brief from the API.")),
  characters: () => useMocks ? apiGet("/projects/current/characters", characters) : projectId ? apiGet(`/projects/${projectId}/characters`, characters) : Promise.reject(new Error("Set NEXT_PUBLIC_PROJECT_ID to load characters from the API.")),
  scenes: () => useMocks ? apiGet("/projects/current/storyboards/current/scenes", scenes) : storyboardId ? apiGet(`/storyboards/${storyboardId}`, scenes) : Promise.reject(new Error("Set NEXT_PUBLIC_STORYBOARD_ID to load storyboard scenes from the API.")),
};
