# UI/UX Specification

> Visual direction: **premium dark-first AI SaaS dashboard** (uploaded reference as primary visual benchmark).  
> Constraint: reference screenshot not attached in this session; pixel parity is unverified. The written dark SaaS spec below is binding.

## 1. Design Principles
- Premium, modern, calm, creative-professional.
- Dark-first with light mode support.
- Clear hierarchy; no generic admin-dashboard clutter.
- Chat is primary creation flow; editors are structured workspaces.
- Human-in-the-loop: edit/regenerate/approve/version always visible.

## 2. Design Tokens
### Color (Dark default)
| Token | Value | Use |
|---|---|---|
| bg.app | #0B0B10 | app background |
| bg.surface | #14141B | panels/sidebar/topbar |
| bg.card | #181820 | cards |
| bg.elevated | #1E1E28 | modals/drawers |
| border | #2A2A35 | borders/dividers |
| text.primary | #F5F5F7 | main text |
| text.muted | #A1A1AA | secondary text |
| accent.gradient | #7C3AED -> #DB2777 | primary CTA/active |
| accent.solid | #8B5CF6 | focus/links |
| success | #22C55E | approved/success |
| warning | #F59E0B | stale/recoverable |
| danger | #EF4444 | errors/destructive |

Light mode mirrors neutrals (off-white surfaces, dark text) while keeping accent gradient.

### Typography
- UI Latin: Inter (fallback system-ui).
- Bengali: Noto Sans Bengali / Noto Serif Bengali fallback for script content.
- Scale: 12/14/16/20/24/32/40 px; line-height 1.4-1.7 for content.

### Layout/Shape
- Spacing grid: 8px.
- Radius: card 16px, input/button 10-12px, pill 999px.
- Shadows: subtle low-elevation only; no heavy glow.

## 3. Global App Shell
- **Left sidebar (fixed, collapsible):** 264px expanded / 72px rail. Items: Dashboard, Create Content, My Projects, Story Library, Character Studio, Storyboard Studio, Prompt Library, Content Library, Settings. Active item = gradient pill + icon tint.
- **Topbar (64px):** breadcrumb/project context left; global search (Cmd/Ctrl+K) center; theme toggle, notifications, profile right.
- **Main content:** max-width fluid, 24-32px padding, responsive grid.

## 4. Core Components
| Component | Spec |
|---|---|
| Buttons | Primary (gradient), Secondary (surface+border), Ghost, Danger; loading/disabled states |
| Cards | TemplateCard, ProjectCard, StatCard, ArtifactCard; hover border/accent lift 2px |
| Inputs | Text, textarea, select, chip select, toggle, locale/tone pickers; visible focus ring |
| Chat bubbles | User: right aligned neutral surface. AI: left aligned card with structured blocks/actions |
| Artifact blocks | Header (type/version/status), body (markdown/fields), actions (Edit/Regenerate/Copy/Approve) |
| Version drawer | version list, diff, approve, restore-as-draft |
| States | Skeletons, empty states with CTA, inline errors, recoverable job banner |

Iconography: Lucide only, 18-20px default.

## 5. Page Layouts

### 5.1 Dashboard
- Row 1: welcome + “New Project” primary CTA.
- Row 2: 4 StatCards (Projects, Stories, Scripts, Pending Reviews).
- Row 3: Quick Create (3 template cards) + Recent Activity list.
- Row 4: Recent Projects grid/list toggle.
- Empty: “Create your first story” card with idea input.

### 5.2 Create Content
- Header + filters (All/Story/Script/Character/Storyboard/Prompts/Social).
- Responsive grid 3/2/1 columns.
- Template cards: icon pill, title, 2-line description, “Create” action.
- Templates: Story Generation, Funny & Relatable Content, Educational Stories, Cartoon Animation Scripts, YouTube Shorts Scripts, Long-form Video Scripts, Character Creation, Storyboard Generation, AI Image Prompts, AI Video Prompts, Social Media Content.
- Create modal: project title, language (bn/en/mixed), audience, tone, format.

### 5.3 AI Chat Studio (Primary)
3-pane layout:
- **Left (260px):** project conversations, stages, recent artifacts.
- **Center (flex):** chat stream; sticky composer.
- **Right (360-420px collapsible):** active artifact preview/editor summary, version/status, Approve/Save/Regenerate.

Chat behavior:
- User enters idea: e.g. `একটা গ্রামের ছেলেকে নিয়ে মজার শর্ট ভিডিও বানাও`.
- AI returns structured Brief card (audience/tone/beats) with actions.
- Follow-up chips: “Make it funnier”, “10-year-old audience”, “YouTube Shorts 45s”.
- Section regenerate opens small instruction modal.
- Streaming: token/progress indicator; Stop button; SSE primary, polling fallback status text.

### 5.4 Story Editor
- Left: act/scene outline + versions.
- Center: block/markdown editor with section anchors.
- Right inspector: canon facts, consistency warnings, tone/language, version history, review score.
- Actions: Save Draft, Regenerate Section, Compare Versions, Request Review, Approve.

### 5.5 Character Studio
- Left: character cards/list.
- Center: tabbed profile (Profile, Appearance, Voice, Relationships, Arc).
- Right: portrait prompt preview, consistency tags, versions.
- Relationship view: simple list graph (MVP) with type labels.

### 5.6 Storyboard Studio
- Top: scene timeline strip.
- Main: scene cards/table (scene no, duration, location, mood).
- Detail panel: action/dialogue ref/camera/lighting/transition/SFX.
- Shot sublist per scene (reorder within scene).
- CTA: “Generate Prompt Pack from Scene”.

### 5.7 Prompt Library
- Filters: project, target, character, scene, provider hint.
- Grid/list of prompt cards with copy/export.
- Right preview: full prompt, negative prompt, metadata, consistency tags.

### 5.8 Settings
- Sections: Profile, Workspace, Appearance, Model Providers, Language defaults.
- Provider secret fields write-only; status badges (Verified/Unverified/Disabled).

## 6. UX Rules
- No silent overwrite of approved content.
- Regeneration always creates draft version.
- Stale downstream artifacts show warning banner.
- Long generation uses progress + background-safe job status.
- All destructive actions require confirmation.

## 7. Accessibility & Responsiveness
- WCAG AA contrast target.
- Keyboard navigable sidebar, dialogs, menus, composer.
- Visible focus rings.
- `prefers-reduced-motion` respected.
- Breakpoints: desktop >=1280 (3-pane), tablet 768-1279 (2-pane/drawer), mobile <768 (stacked + bottom drawer).

## 8. Content/Localization UX
- UI copy English-first; content supports Bengali/English/mixed.
- Bengali script editor uses comfortable line-height and font fallback.
- Example placeholder: `আপনার গল্পের আইডিয়াটা লিখুন...` 

## 9. Design QA Checklist
- Matches dark premium reference direction (layout, cards, accent, spacing).
- No neon overuse; gradients only for primary actions/active states.
- All icons Lucide and consistent stroke.
- All states designed: loading/empty/error/stale/approved.