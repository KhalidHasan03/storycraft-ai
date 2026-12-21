import type { Activity, Artifact, Character, Project, Scene, Template } from "./types";
export const projects: Project[] = [
  { id: "p1", title: "The Last Monsoon", type: "Animated series", updated: "2 hours ago", progress: 72, color: "violet" },
  { id: "p2", title: "Chai Break Chronicles", type: "Short form · 8 episodes", updated: "Yesterday", progress: 48, color: "amber" },
  { id: "p3", title: "Little Things, Big Feelings", type: "Children’s story", updated: "Dec 18", progress: 26, color: "rose" },
];
export const templates: Template[] = [
  { title: "Story Generation", category: "Story", description: "Turn a spark of an idea into a story worth telling.", icon: "✳", color: "violet" },
  { title: "Funny & Relatable", category: "Social", description: "Everyday moments, with a little more laughter.", icon: "☻", color: "amber" },
  { title: "Educational Stories", category: "Story", description: "Make learning feel like an adventure.", icon: "◉", color: "blue" },
  { title: "Animation Scripts", category: "Script", description: "Characters, scenes, and dialogue ready to animate.", icon: "▣", color: "rose" },
  { title: "YouTube Shorts", category: "Script", description: "A punchy, platform-ready 45-second script.", icon: "▷", color: "red" },
  { title: "Long-form Video", category: "Script", description: "Build a clear narrative for your next big video.", icon: "▤", color: "green" },
  { title: "Character Creation", category: "Character", description: "Create memorable characters with a point of view.", icon: "♙", color: "pink" },
  { title: "Storyboard Generation", category: "Storyboard", description: "See your scenes before they come to life.", icon: "▧", color: "blue" },
  { title: "AI Image Prompts", category: "Prompts", description: "Consistent, detailed prompts for every image.", icon: "◌", color: "violet" },
  { title: "AI Video Prompts", category: "Prompts", description: "Bring motion and direction to your prompt pack.", icon: "◫", color: "green" },
  { title: "Social Media Content", category: "Social", description: "A week of thoughtful content, all in one place.", icon: "⌘", color: "amber" },
];
export const activity: Activity[] = [
  { title: "Story draft updated", detail: "The Last Monsoon · Scene 4", time: "12 min ago", initials: "LM" },
  { title: "New character created", detail: "Chai Break Chronicles · Rafi", time: "2 hours ago", initials: "CC" },
  { title: "Storyboard approved", detail: "Little Things, Big Feelings", time: "Yesterday", initials: "LT" },
];
export const artifact: Artifact = { id: "a1", title: "The Kite That Wouldn’t Land", type: "Story brief", status: "In review", version: "v1.3", body: "A restless kite has spent its whole life chasing the horizon. When it gets tangled in a banyan tree above a small village, it discovers that the best adventures sometimes begin when you finally stop moving.\n\nA warm, playful story about belonging, patience, and finding your way home." };
export const characters: Character[] = [
  { name: "Rafi", role: "The curious one", initials: "R", color: "amber", traits: ["Curious", "Warm", "Stubborn"] },
  { name: "Maya", role: "The daydreamer", initials: "M", color: "pink", traits: ["Imaginative", "Brave", "Kind"] },
  { name: "Dadu", role: "The storyteller", initials: "D", color: "green", traits: ["Patient", "Wise", "Playful"] },
];
export const scenes: Scene[] = [
  { number: "01", title: "A village wakes", location: "Riverside village", duration: "0:08", mood: "Hopeful", shots: 3 },
  { number: "02", title: "The kite takes flight", location: "Open fields", duration: "0:12", mood: "Wonder", shots: 4 },
  { number: "03", title: "Caught in the banyan", location: "Old banyan tree", duration: "0:10", mood: "Playful", shots: 3 },
  { number: "04", title: "A place to land", location: "Village square", duration: "0:15", mood: "Tender", shots: 5 },
];
