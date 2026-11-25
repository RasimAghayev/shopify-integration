# Accessibility

## Commitment

This project is intended to be usable by people with disabilities. The
target for the Nuxt/Vue admin frontend (`frontend/`) is **WCAG 2.1 level
AA**: keyboard navigability, screen-reader-friendly markup, and
sufficient color contrast. This is a goal the project is working toward,
not a certification that has been obtained — see "Known limitations"
below for the honest current state.

## Supported environments

- **Browsers**: current stable releases of Chrome, Firefox, Safari, and
  Edge (the frontend targets evergreen browsers; no legacy IE support is
  claimed or tested).
- **Assistive technology**: no screen reader (VoiceOver, NVDA, JAWS) or
  switch-access testing has been performed yet against this frontend — see
  limitations below.
- **Devices**: desktop and tablet viewport widths are the primary design
  target; mobile-phone-width layouts have not been explicitly verified.

## Known limitations (current, as of this audit)

These are real, found-in-code gaps, not a hypothetical disclaimer:

- **No ARIA attributes anywhere in the frontend.** A repository-wide search
  (`grep -r "aria-" frontend/src`) returns zero matches. Interactive
  components (`Modal.vue`, `Button.vue`, `Input.vue`, `StatusBadge.vue`)
  rely entirely on visual presentation with no supplementary labeling for
  assistive technology.
- **`Modal.vue` has no dialog semantics or focus management.** It lacks
  `role="dialog"`, `aria-modal="true"`, and `aria-labelledby` pointing at
  its title; it does not trap focus inside the open modal, does not move
  focus into the modal on open, and does not restore focus to the
  triggering element on close. The close button (`&times;`) has no
  `aria-label`, so a screen reader announces nothing meaningful for it.
  Escape-to-close keyboard support does exist.
- **No automated color-contrast or axe/Lighthouse accessibility audit has
  been run against this frontend.** Contrast compliance with WCAG AA is
  therefore unverified, not confirmed.
- **No screen-reader manual testing has been performed.**

## How to report a barrier

Open an issue using the bug report template
(`.github/ISSUE_TEMPLATE/bug.md`) and add the `accessibility` label, or
email the maintainer (see the repository owner's GitHub profile). Include
the assistive technology/browser combination and what you expected vs.
what happened.

**Response timeline**: same as a P2/P3 bug under [`SECURITY.md`](SECURITY.md)'s
timeline table unless the barrier also has security implications, in which
case the security timeline applies.

## Roadmap

The limitations above are tracked in `docs/TECHNICAL_DEBT.md` as a named
follow-up (ARIA labeling + focus management for `Modal.vue`, then a real
axe-core/Lighthouse pass across all pages) rather than left as a permanent
gap.
