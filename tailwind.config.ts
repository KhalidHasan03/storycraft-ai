import type { Config } from "tailwindcss";
const config: Config = { content: ["./src/**/*.{js,ts,jsx,tsx,mdx}"], theme: { extend: { colors: { app: "#0B0B10", surface: "#14141B", card: "#181820", elevated: "#1E1E28", line: "#2A2A35", muted: "#A1A1AA", accent: "#8B5CF6" }, borderRadius: { card: "16px" } } }, plugins: [] };
export default config;
