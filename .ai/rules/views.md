---
paths:
  - 'resources/views/**/*.blade.php'
---

# Views

## Use SweetAlert instead of browser alert dialogs
Admin and other Blade UI must use SweetAlert for alerts, confirms, and prompts. Prefer form/link attributes such as data-confirm or data-confirm-delete, matching existing admin pages. Do not use window.alert, window.confirm, window.prompt, or inline onsubmit="return confirm(...)". Keep copy in Bahasa Indonesia.
