# Design Direction — E-Voting Sekolah

## Product character

An orderly, trustworthy voting service for a school community. The interface should feel civic and calm rather than promotional: election instructions and candidate information take priority over decoration.

## Visual system

- **Style:** flat, with solid fills and clear borders. No gradients, decorative shadows, blur, or faux depth.
- **Core colors:** civic navy `#1E3A5F` for identity and information; teal `#0F766E` for the primary voting action and positive status.
- **Neutrals:** cool off-white canvas `#F8FAFC`, white surfaces, slate text, and light borders. These keep long candidate descriptions and admin tables easy to scan.
- **Semantic colors:** teal identifies an open election or successful action; red is reserved for destructive actions and errors; amber marks warnings and ties. A closed election uses a neutral state.
- **Typography:** Plus Jakarta Sans with system fallbacks. Its clear, compact letterforms support both dense admin data and voter-facing instructions.
- **Shape:** 16px cards, 12px controls, and pill shapes only for status indicators. Consistent radii make the interface approachable without soft-UI styling.
- **Surfaces:** cards and tables use solid fills and borders to define grouping; no component depends on a shadow to remain legible.

## Layout and interaction

- The admin panel uses a compact, grouped sidebar for election tasks, while tables and forms prioritize operational clarity over dashboard decoration. On small screens, the sidebar becomes a keyboard-accessible drawer.
- Candidate records represent one ticket: a ketua and an optional wakil ketua. One vote selects the whole ticket. Candidate cards intentionally share the same dimensions, image treatment, and action placement so no ticket receives extra emphasis. Result charts use one neutral color; the winner is identified with a separate status label.
- Candidate profiles support multiple photos. Admins can select or drag photos into a preview, add more later, and remove selected images. Voter-facing candidate cards use an accessible, swipeable stack with previous/next controls; this does not change the one-vote-per-ticket flow.
- Candidate vote totals remain hidden while voting is open to support neutrality; the admin dashboard shows them only after the election closes.
- Motion is limited to brief hover and focus feedback. Controls keep visible keyboard focus and usable touch targets.
- Light mode is the default. A theme toggle is available in the shared footer on every page, and the selected theme persists between visits.
- Empty, error, and confirmation states use explicit text and semantic color; critical vote submission remains a deliberate confirmation step.

## Design dials

- **Energy:** 1/5 — calm and institutional.
- **Rhythm:** 2/5 — consistent admin patterns with more breathing room in voting and results.
- **Motion:** 1/5 — subtle interaction feedback only.
