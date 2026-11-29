@php
    $accent = config('laradocs.ui.accent');
    $fontSans = config('laradocs.ui.fonts.sans');
    $fontMono = config('laradocs.ui.fonts.mono');
    $fontDisplay = config('laradocs.ui.fonts.display') ?: $fontSans;
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800&family=Ubuntu+Mono:wght@400;700&display=swap">
<style>
  :root {
    --dc-bg:            oklch(0.992 0.004 35);
    --dc-bg-elev:       oklch(0.968 0.009 35);
    --dc-paper:         #ffffff;
    --dc-fg:            oklch(0.20 0.008 35);
    --dc-muted:         oklch(0.45 0.014 35);
    --dc-subtle:        oklch(0.62 0.014 35);
    --dc-rule:          oklch(0.88 0.014 35 / 0.7);
    --dc-rule-strong:   oklch(0.80 0.016 35 / 0.85);
    --dc-sidebar-bg:    oklch(0.992 0.004 35);
    --dc-accent:        @if($accent){{ $accent }}@else oklch(0.65 0.18 30)@endif;
    --dc-accent-fg:     oklch(0.98 0.006 35);
    --dc-accent-soft:   @if($accent)color-mix(in oklch, {{ $accent }} 10%, transparent)@else oklch(0.65 0.18 30 / 0.10)@endif;
    --dc-accent-line:   @if($accent)color-mix(in oklch, {{ $accent }} 35%, transparent)@else oklch(0.65 0.18 30 / 0.35)@endif;
    --dc-code-bg:       oklch(0.965 0.010 35);
    --dc-code-fg:       oklch(0.20 0.008 35);
    --dc-radius:        0.5rem;
    --dc-radius-lg:     0.75rem;
    --dc-shadow:        0 1px 2px oklch(0.55 0.10 30 / 0.06);
    --dc-shadow-pop:    0 16px 36px -16px oklch(0.55 0.10 30 / 0.18);
    --dc-font:          @if($fontSans){{ $fontSans }}@else"Nunito", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif @endif;
    --dc-display:       @if($fontDisplay){{ $fontDisplay }}@else"Nunito", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif @endif;
    --dc-mono:          @if($fontMono){{ $fontMono }}@else"Ubuntu Mono", ui-monospace, SFMono-Regular, Menlo, monospace @endif;
  }

  [data-theme="dark"] {
    --dc-bg:            oklch(0.15 0.007 35);
    --dc-bg-elev:       oklch(0.20 0.009 35);
    --dc-paper:         oklch(0.18 0.008 35);
    --dc-fg:            oklch(0.97 0.006 35);
    --dc-muted:         oklch(0.72 0.014 35);
    --dc-subtle:        oklch(0.52 0.012 35);
    --dc-rule:          oklch(0.95 0.008 35 / 0.10);
    --dc-rule-strong:   oklch(0.95 0.008 35 / 0.18);
    --dc-sidebar-bg:    oklch(0.15 0.007 35);
    --dc-accent:        @if($accent){{ $accent }}@else oklch(0.72 0.16 30)@endif;
    --dc-accent-fg:     oklch(0.16 0.02 35);
    --dc-accent-soft:   @if($accent)color-mix(in oklch, {{ $accent }} 14%, transparent)@else oklch(0.72 0.16 30 / 0.14)@endif;
    --dc-accent-line:   @if($accent)color-mix(in oklch, {{ $accent }} 40%, transparent)@else oklch(0.72 0.16 30 / 0.40)@endif;
    --dc-code-bg:       oklch(0.20 0.010 35);
    --dc-code-fg:       oklch(0.96 0.006 35);
    --dc-shadow:        0 1px 2px rgba(0, 0, 0, .35);
    --dc-shadow-pop:    0 20px 50px -20px rgba(0, 0, 0, .65);
  }

  @media (prefers-color-scheme: dark) {
    :root:not([data-theme="light"]) {
      --dc-bg:            oklch(0.15 0.007 35);
      --dc-bg-elev:       oklch(0.20 0.009 35);
      --dc-paper:         oklch(0.18 0.008 35);
      --dc-fg:            oklch(0.97 0.006 35);
      --dc-muted:         oklch(0.72 0.014 35);
      --dc-subtle:        oklch(0.52 0.012 35);
      --dc-rule:          oklch(0.95 0.008 35 / 0.10);
      --dc-rule-strong:   oklch(0.95 0.008 35 / 0.18);
      --dc-sidebar-bg:    oklch(0.15 0.007 35);
      --dc-accent:        @if($accent){{ $accent }}@else oklch(0.72 0.16 30)@endif;
      --dc-accent-fg:     oklch(0.16 0.02 35);
      --dc-accent-soft:   @if($accent)color-mix(in oklch, {{ $accent }} 14%, transparent)@else oklch(0.72 0.16 30 / 0.14)@endif;
      --dc-accent-line:   @if($accent)color-mix(in oklch, {{ $accent }} 40%, transparent)@else oklch(0.72 0.16 30 / 0.40)@endif;
      --dc-code-bg:       oklch(0.20 0.010 35);
      --dc-code-fg:       oklch(0.96 0.006 35);
      --dc-shadow:        0 1px 2px rgba(0, 0, 0, .35);
      --dc-shadow-pop:    0 20px 50px -20px rgba(0, 0, 0, .65);
    }
  }

  body.laradocs {
    font-feature-settings: normal;
  }

  /* Brand mark & two-weight wordmark */
  .laradocs-brand {
    gap: 0.45rem;
  }
  .laradocs-brand img {
    width: 1.75rem;
    height: 1.75rem;
    border-radius: 0.45rem;
    margin-right: 0.1rem;
  }
  .laradocs-brand-title {
    font-weight: 800;
    letter-spacing: -0.015em;
  }
  .laradocs-brand-tag {
    display: inline;
    font-family: var(--dc-font);
    font-size: 0.95rem;
    font-weight: 500;
    padding: 0;
    border: 0;
    border-radius: 0;
    background: transparent;
    color: var(--dc-muted);
  }

  /* Keep header search in normal flex flow on the right so it never overlaps nav links */
  .laradocs-header {
    gap: 0.75rem;
  }
  .laradocs-brand {
    flex-shrink: 0;
  }
  .laradocs-header-nav {
    flex-shrink: 0;
    white-space: nowrap;
  }
  @media (min-width: 768px) {
    .laradocs-menu-btn { order: 0; }
    .laradocs-brand { order: 1; }
    .laradocs-header-nav { order: 2; }
    .laradocs-header .laradocs-spacer { order: 3; }
    .laradocs-palette-trigger {
      position: static;
      left: auto;
      top: auto;
      transform: none;
      order: 4;
      flex-shrink: 0;
      min-width: 12.5rem;
    }
    .laradocs-header [data-laradocs-theme-toggle] { order: 5; }
  }
  @media (min-width: 880px) and (max-width: 1024px) {
    .laradocs-header-nav { display: none; }
  }

  /* Sidebar & header icon alignment */
  .laradocs-sidebar a {
    display: flex;
    align-items: center;
    gap: 0.5rem;
  }
  .laradocs-sidebar .laradocs-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    color: var(--dc-subtle);
    transition: color .12s ease;
  }
  .laradocs-sidebar a:hover .laradocs-icon,
  .laradocs-sidebar a.is-active .laradocs-icon {
    color: var(--dc-accent);
  }
  .laradocs-sidebar .laradocs-icon svg {
    width: 1rem;
    height: 1rem;
  }
  .laradocs-page-title {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    font-weight: 800;
    letter-spacing: -0.02em;
  }
  .laradocs-page-title .laradocs-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 2.35rem;
    height: 2.35rem;
    border-radius: 0.65rem;
    background: var(--dc-accent-soft);
    color: var(--dc-accent);
    flex-shrink: 0;
  }
  .laradocs-page-title .laradocs-icon svg {
    width: 1.35rem;
    height: 1.35rem;
  }

  /* Keep heading anchor # in the left gutter so headings sit flush with body text */
  .laradocs-prose .laradocs-anchor {
    position: absolute;
    right: 100%;
    top: 0;
    margin-right: 0;
    padding-right: 0.35rem;
    transition: opacity .12s ease, color .12s ease;
  }

  /* Framed screenshots inside docs prose */
  .laradocs-prose img {
    border-radius: var(--dc-radius-lg);
    border: 1px solid var(--dc-rule-strong);
    box-shadow: var(--dc-shadow);
  }

  /* Content tab panel polish */
  .laradocs-tab-group {
    background: var(--dc-paper);
    box-shadow: var(--dc-shadow);
  }
  .laradocs-tab-group-list {
    padding: 0 0.75rem;
    gap: 0.25rem;
    background: var(--dc-bg-elev);
  }
  .laradocs-tab-group [role="tab"] {
    appearance: none;
    -webkit-appearance: none;
    border: 0;
    border-bottom: 2px solid transparent;
    background: transparent !important;
    padding: 0.65rem 0.75rem;
    margin-bottom: -1px;
    font-family: var(--dc-font);
    font-size: 0.88rem;
    font-weight: 600;
    color: var(--dc-muted) !important;
    cursor: pointer;
    white-space: nowrap;
    transition: color .12s ease, border-color .12s ease;
  }
  .laradocs-tab-group [role="tab"]:hover {
    color: var(--dc-fg) !important;
  }
  .laradocs-tab-group [role="tab"][aria-selected="true"] {
    color: var(--dc-fg) !important;
    border-bottom-color: var(--dc-accent);
  }
  .laradocs-tab-group [role="tab"]:focus-visible {
    outline: 2px solid var(--dc-accent);
    outline-offset: -2px;
    border-radius: 4px;
  }
  .laradocs-tab-group [role="tabpanel"] > p,
  .laradocs-tab-group [role="tabpanel"] > blockquote,
  .laradocs-tab-group [role="tabpanel"] > h1,
  .laradocs-tab-group [role="tabpanel"] > h2,
  .laradocs-tab-group [role="tabpanel"] > h3,
  .laradocs-tab-group [role="tabpanel"] > h4 {
    padding-left: 1.25rem;
    padding-right: 1.25rem;
  }
  .laradocs-tab-group [role="tabpanel"] > ul,
  .laradocs-tab-group [role="tabpanel"] > ol {
    padding-left: 2.5rem;
    padding-right: 1.25rem;
  }
  .laradocs-tab-group [role="tabpanel"] > .laradocs-callout {
    margin-left: 1.25rem;
    margin-right: 1.25rem;
  }
  .laradocs-tab-group [role="tabpanel"] > :first-child {
    margin-top: 1rem;
  }
  .laradocs-tab-group [role="tabpanel"] > :last-child:not(.laradocs-code) {
    margin-bottom: 1rem;
  }

  /* Card grid component */
  .sunny-cards {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.85rem;
    margin: 1.25rem 0 2rem;
  }
  @media (max-width: 640px) {
    .sunny-cards {
      grid-template-columns: 1fr;
    }
  }
  .laradocs-prose a.sunny-card {
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
    padding: 1rem 1.1rem;
    border-radius: var(--dc-radius-lg);
    border: 1px solid var(--dc-rule);
    background: var(--dc-paper);
    color: var(--dc-fg);
    text-decoration: none;
    box-shadow: var(--dc-shadow);
    transition: border-color .15s ease, transform .15s ease, box-shadow .15s ease, background .15s ease;
  }
  .laradocs-prose a.sunny-card:hover {
    border-color: var(--dc-accent-line);
    background: var(--dc-bg-elev);
    transform: translateY(-1px);
    box-shadow: 0 6px 18px -8px oklch(0.55 0.10 30 / 0.18);
  }
  .sunny-card-head {
    display: flex;
    align-items: center;
    gap: 0.6rem;
  }
  .sunny-card-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 2rem;
    height: 2rem;
    border-radius: 0.5rem;
    background: var(--dc-accent-soft);
    color: var(--dc-accent);
    flex-shrink: 0;
  }
  .sunny-card-icon .laradocs-icon {
    display: inline-flex;
  }
  .sunny-card-icon svg {
    width: 1.15rem;
    height: 1.15rem;
  }
  .sunny-card-title {
    font-weight: 700;
    font-size: 0.98rem;
    line-height: 1.3;
    color: var(--dc-fg);
    flex: 1;
  }
  .sunny-card-arrow {
    color: var(--dc-subtle);
    font-size: 0.95rem;
    transition: transform .15s ease, color .15s ease;
  }
  .laradocs-prose a.sunny-card:hover .sunny-card-arrow {
    color: var(--dc-accent);
    transform: translateX(2px);
  }
  .sunny-card-body {
    font-size: 0.88rem;
    line-height: 1.5;
    color: var(--dc-muted);
    margin: 0;
  }
</style>
