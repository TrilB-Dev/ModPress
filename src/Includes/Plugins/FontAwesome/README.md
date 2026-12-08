# ModPress FontAwesome folder

Complete replacement for `src/Includes/Plugins/FontAwesome`.

## Highlights
- Existing CDN/Kit settings remain authoritative.
- Public metadata does not require credentials.
- Optional API token enables Kit-scoped metadata where supported.
- Shared Bootstrap 5.3 modal is rendered once in `admin_footer`.
- All picker fields target that shared modal.
- Vanilla JavaScript search, debounce, packs, styles, pagination, selection and clear support.
- Local catalogue remains a graceful fallback.

Copy this `FontAwesome` directory over the existing directory, then run your normal asset/build and Composer/autoload workflow if your project requires it.
