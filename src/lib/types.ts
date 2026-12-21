export type Project = { id: string; title: string; type: string; updated: string; progress: number; color: string };
export type Template = { title: string; category: string; description: string; icon: string; color: string };
export type Activity = { title: string; detail: string; time: string; initials: string };
export type Artifact = { id: string; title: string; type: string; status: "Draft" | "Approved" | "In review"; version: string; body: string };
export type Character = { name: string; role: string; initials: string; color: string; traits: string[] };
export type Scene = { number: string; title: string; location: string; duration: string; mood: string; shots: number };
