import type { Metadata } from "next";
import "./globals.css";
import "./api-state.css";
import "./readiness.css";
import "./studio-polish.css";
import { AppShell } from "@/components/app-shell";
export const metadata: Metadata = { title: "StoryCraft — Stories start here", description: "Your creative studio for stories, characters, and worlds." };
export default function RootLayout({ children }: Readonly<{ children: React.ReactNode }>) { return <html lang="en"><body><AppShell>{children}</AppShell></body></html>; }
