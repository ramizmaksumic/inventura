import defaultTheme from "tailwindcss/defaultTheme";
import forms from "@tailwindcss/forms";
import typography from "@tailwindcss/typography";

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        "./vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php",
        "./vendor/laravel/jetstream/**/*.blade.php",
        "./storage/framework/views/*.php",
        "./resources/views/**/*.blade.php",
    ],

    theme: {
        extend: {
            fontFamily: {
                // Legacy, unchanged — still used by existing Jetstream/landing
                // screens (layouts/app, layouts/guest, landing, admin layout).
                // Phase 01.8.4 deliberately does not repoint these, so no
                // existing page changes font as a side effect of this phase
                // (see docs/DESIGN_SYSTEM.md "Zašto font-ui, ne font-sans").
                sans: ["Figtree", ...defaultTheme.fontFamily.sans],
                oswald: ["Oswald", ...defaultTheme.fontFamily.sans],

                // New design-system typeface (Phase 01.8.4+), approved as the
                // single typography for the whole application (Phase 01.8
                // Foundation Finalization task). Self-hosted locally from
                // public/fonts/inter/InterVariable.woff2 (see resources/css/app.css
                // @font-face and docs/DESIGN_SYSTEM.md §2.2). Currently used
                // only by resources/views/components/ui/* — migrating the
                // existing `sans`/Figtree screens to Inter happens gradually
                // during Phase 01.8.7/01.8.8, not in this step.
                ui: [
                    "Inter",
                    "ui-sans-serif",
                    "system-ui",
                    "-apple-system",
                    "Segoe UI",
                    "Roboto",
                    "Helvetica Neue",
                    "Arial",
                    "sans-serif",
                ],
            },

            // Semantic colors for the new design system (Phase 01.8 "Clean
            // SaaS" direction, approved by the project owner — see
            // docs/DECISION_LOG.md D-016/D-017). Purely additive: no
            // existing Tailwind color key is overridden, so no existing
            // template changes appearance as a side effect of this file.
            colors: {
                primary: {
                    DEFAULT: "#2563EB",
                    hover: "#1D4ED8",
                },
                "primary-subtle": "#EFF6FF", // approved "Active background"
                canvas: "#F8FAFC", // approved "Application background"
                surface: "#FFFFFF", // approved "Surface"
                line: "#E2E8F0", // approved "Border"
                ink: "#0F172A", // approved "Primary text"
                muted: "#64748B", // approved "Secondary text"

                // Functional colors — approved by the project owner in the
                // Phase 01.8 Foundation Finalization task (see
                // docs/DECISION_LOG.md), including their "subtle" background
                // variants. Used by alert/badge components.
                success: "#15803D",
                "success-subtle": "#F0FDF4",
                danger: "#DC2626",
                "danger-subtle": "#FEF2F2",
                warning: "#92400E",
                "warning-subtle": "#FFFBEB",
            },

            // Typography scale (approved). Tailwind's default spacing,
            // border-radius (xl=12px, lg=8px) and height (11=44px) scales
            // already match the approved Layout values exactly, so they are
            // intentionally NOT redefined here — see docs/DESIGN_SYSTEM.md
            // "Layout — mapping to Tailwind defaults" for the full mapping
            // table instead of duplicating values.
            fontSize: {
                "page-title": ["30px", { lineHeight: "38px", fontWeight: "700" }],
                "section-title": ["18px", { lineHeight: "28px", fontWeight: "600" }],
                body: ["14px", { lineHeight: "20px", fontWeight: "400" }],
                label: ["14px", { lineHeight: "20px", fontWeight: "500" }],
                caption: ["12px", { lineHeight: "16px", fontWeight: "400" }],
            },

            // Only the two Layout values with no exact Tailwind default.
            width: {
                sidebar: "248px",
            },
            height: {
                header: "72px",
            },

            // Phase 01.8.7: the application shell's fixed sidebar needs the
            // main content area offset by the same 248px on large screens
            // (`lg:pl-sidebar`) — Tailwind's padding/margin/inset/gap
            // utilities read from `spacing`, not `width`, so the token is
            // repeated here (same 248px value, not a new number) rather
            // than hand-writing an arbitrary `lg:pl-[248px]` value.
            spacing: {
                sidebar: "248px",
            },

            // Semantic aliases for the approved radii (equal to Tailwind's
            // existing lg/xl respectively) — kept alongside the defaults,
            // not replacing them, purely for self-documenting markup.
            borderRadius: {
                button: "8px",
                card: "12px",
            },

            // "Minimal shadows" design principle.
            boxShadow: {
                card: "0 1px 2px 0 rgb(15 23 42 / 0.04), 0 1px 3px 0 rgb(15 23 42 / 0.06)",
                dropdown: "0 4px 6px -1px rgb(15 23 42 / 0.08), 0 2px 4px -2px rgb(15 23 42 / 0.06)",
            },
        },
    },

    plugins: [forms, typography],
};
