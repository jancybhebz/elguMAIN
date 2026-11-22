# Form modal pattern

Use Bootstrap modals for create and edit forms in new modules. Give each modal the `app-form-modal` class and use the responsive size classes that match its form: `modal-md` for short forms, `modal-lg` for medium forms, and `modal-xl` for long or multi-section forms. Add `modal-dialog-centered modal-dialog-scrollable` and a `modal-fullscreen-sm-down` or `modal-fullscreen-md-down` class.

Put the title in `.modal-header`, fields in `.modal-body`, and actions in `.modal-footer`. Keep the header and actions visible while the body scrolls. Use unique IDs for modal and labels. Trigger in-context forms with `data-bs-toggle="modal"` and `data-bs-target="#modalId"`.

For a dedicated create or edit route, add `data-open-on-load="true"` to the modal. The shared layout opens it and focuses the first available field on desktop. Shared responsive sizing is defined in `public/assets/css/layout-tuning.css`.
