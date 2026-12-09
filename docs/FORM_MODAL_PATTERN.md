# Form modal pattern

Use Bootstrap modals for create and edit forms in new modules. Give each modal the `app-form-modal` class and use the responsive size classes that match its form: `modal-md` for short forms, `modal-lg` for medium forms, and `modal-xl` for long or multi-section forms. Add `modal-dialog-centered modal-dialog-scrollable` and a `modal-fullscreen-sm-down` or `modal-fullscreen-md-down` class.

Put the title in `.modal-header`, fields in `.modal-body`, and actions in `.modal-footer`. Keep the header and actions visible while the body scrolls. Use unique IDs for modal and labels. Trigger in-context forms with `data-bs-toggle="modal"` and `data-bs-target="#modalId"`.

For a dedicated create or edit route, add `data-open-on-load="true"` to the modal. The shared layout opens it and focuses the first available field on desktop. Shared responsive sizing is defined in `public/assets/css/layout-tuning.css`.

## JavaScript & rendering safeguards

- **Bootstrap 5.0 API compatibility**: `public/assets/js/app.js` bundles Bootstrap 5.0, which does **not** define `bootstrap.Modal.getOrCreateInstance()` or `bootstrap.Tab.getOrCreateInstance()`. Always open modals and tabs via:
  ```js
  const modal = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
  modal.show();
  ```
- **Modal placement**: Place `.app-form-modal` elements outside `.tab-content` / `.tab-pane` (or `overflow: hidden` containers) so modals render cleanly regardless of which tab is active.
- **DataTables & delegated triggers**: Bind edit/view/delete modal triggers with `$(document).on('click', '.btn-action', ...)` and read JSON payloads with `JSON.parse(el.getAttribute('data-...'))` (with `$(el).data(...)` fallback) so buttons inside DataTables responsive child rows still open modals.
- **Submit button spinners**: Include a hidden `<span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>` inside modal submit buttons, and disable the button while unhiding the spinner on form `submit`.
