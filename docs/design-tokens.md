# Design tokens — Phase 2

Extracted from The Lancet reference pages and stored as SCSS tokens in
`src/scss/_variables.scss`. Blocks consume the tokens; raw values stay in that
file.

## Source

| Reference | Snapshot used | Why |
| --- | --- | --- |
| <https://www.thelancet.com/> | 2025-01-02 | Home page: hero type, container width, palette |
| <https://www.thelancet.com/journals/lancet/home> | 2025-09-09 | Flagship journal: navigation, rules |
| <https://www.thelancet.com/journals/lanhae/home> | 2026-05-19 | Journal template: cards, borders, radii, spacing |

Live pages return Cloudflare `403` to automated browsers, and no Figma MCP
server is connected to this environment. The Wayback Machine snapshots above
were loaded in headless Chrome at 1440px and measured with
`getComputedStyle`, so the values are the real computed styles, not estimates.

## Colour

| Token | Value | Measured role |
| --- | --- | --- |
| `$cm-color-ink` | `#000000` | headings |
| `$cm-color-ink-secondary` | `#333333` | article copy |
| `$cm-color-ink-muted` | `#727272` | metadata, captions |
| `$cm-color-paper` / `surface` | `#ffffff` | page and cards |
| `$cm-color-surface-muted` | `#f5f5f5` | navigation band |
| `$cm-color-surface-subtle` | `#f1f3f4` | alternating band |
| `$cm-color-accent` | `#e30d40` | Lancet crimson |
| `$cm-color-accent-strong` | `#b60a33` | measured dark red, hover |
| `$cm-color-accent-soft` | `#fce8ed` | tint (derived) |
| `$cm-color-link` | `#00549e` | measured link blue |
| `$cm-color-link-hover` | `#004480` | measured dark navy |
| `$cm-color-rule` | `#e4e4e4` | hairline |
| `$cm-color-rule-strong` | `#bdbdbd` | section divider |
| `$cm-color-highlight` | `#fff9a9` | measured highlight |
| `$cm-color-nmo` | `#0f6b5c` | НМО marker (functional, not in reference) |

## Typography

Measured on the Lancet pages: source font **Source Sans Pro**; body `16px /
22.4px` (1.4) `#505050`; paragraphs `16 / 24` `#333`; section `h2` `30px/400`;
card `h3` `18px/400`; hero display `42 / 58` (1.38) `400`; small `14 / 19.6`;
meta `12 / 16.8`.

| Token | Value | Use |
| --- | --- | --- |
| `2xs` | 11px | legal microcopy |
| `xs` | 12px | metadata, labels |
| `sm` | 14px | secondary copy |
| `md` | 15px | links, controls |
| `base` | 16px | body |
| `lg` | 18px | article titles |
| `xl` | 24px | h2 |
| `2xl` | 30px | section heading |
| `3xl` | 28 → 40px | page title (fluid) |
| `4xl` | 32 → 56px | hero (fluid) |

Line heights: `1` / `1.15` / `1.375` (display) / `1.4` (UI) / `1.5` (reading).
Weights: `300` / `400` / `500` / `600` / `700`.

### Cyrillic font mapping

| Role | Family | Rationale |
| --- | --- | --- |
| Text / UI | **Source Sans 3** | Same family as the Lancet's Source Sans Pro; full Cyrillic; exact proportions |
| Display | **PT Serif** | Cyrillic-native academic antiqua for the portal's editorial voice |

The Lancet web UI itself contains no serif: every measured element is Source
Sans Pro, including the 42px hero. The serif is an intentional translation of
the journal's print character into the portal, per the "academic Lancet"
brief. Playfair/Merriweather were rejected: Playfair is too high-contrast for
long Russian headings, Merriweather is wider and heavier than the reference
display.

## Layout

| Token | Value | Measured evidence |
| --- | --- | --- |
| `$cm-container-max-width` | 1232px | `.container` = 1200px plus gutters; home = 1232px |
| page gutter | 16 / 24 / 32px | responsive padding |
| `$cm-border-width` | 1px | 11 of 12 measured borders |
| `$cm-border-width-strong` | 2px | accent rules |
| `$cm-radius-md` | 5px | only measured radius |
| spacing scale | 4px base (4…96px) | measured rhythm 4/8/16/24/30/40 |

## Deliberate deviations

- NMO green is kept as a functional accreditation colour; it does not exist in
  the reference.
- A serif display face is used even though the Lancet web UI is sans-only.
- Focus ring stays 2px `#00549e` with a 2px offset for WCAG visibility.
