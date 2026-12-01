# Transaction attachments and text indexing

The transaction registration form accepts up to 10 private attachments: PDF, legacy DOC, DOCX, XLSX, TXT, JPEG, PNG, and TIFF. Each file is size-checked against the TDMS `max_document_mb` setting, validated by extension, MIME type, and file signature, and stored under `writable/tdms-archive` with a random storage key. Its filename, detected MIME type, byte size, checksum, transaction link, extraction status, and searchable extracted text are stored in `tdms_documents`.

## Local tools

Install these tools on the application server and make them available to the PHP service account:

- Poppler: `pdftotext` extracts searchable PDF text; `pdftoppm` renders scanned PDF pages.
- Tesseract OCR: recognizes text in image attachments and rendered PDF pages. English is the default language.
- LibreOffice: converts legacy `.doc` files to DOCX for text extraction.
- PHP extensions: `fileinfo`, `zip`, `SimpleXML`, and `mbstring`.

Executable paths can be overridden with `TDMS_PDFTOTEXT_BIN`, `TDMS_PDFTOPPM_BIN`, `TDMS_TESSERACT_BIN`, and `TDMS_LIBREOFFICE_BIN`. Set `TDMS_OCR_LANGUAGE` to a Tesseract language code (or a `+`-joined list) when a different OCR language is needed. Defaults are `pdftotext`, `pdftoppm`, `tesseract`, and `libreoffice` from `PATH`.

Text extraction runs during request registration. An unavailable or failed extractor does not discard the upload or prevent registration: the document is archived with `text_extraction_status=failed` and a diagnostic message, and the original name and transaction are still indexed. Staff with `documents.manage` can use **Reindex** in the archive to retry failed documents after fixing the local tool configuration. A successful retry refreshes the archive's searchable text and status. OCR output and extracted document text are capped to fit the existing archive search field.

The archive View action loads metadata, indexed contents, and all files linked to the same transaction. `GET /transaction-documents/documents/{id}/view` and `/file` require `documents.view`; The modal Preview action stays in the document modal: PDFs, JPEG/PNG images, and TXT files render inline; other supported formats use an embedded local viewer for indexed text and provide a separate original-file download. File views and downloads are written to TDMS audit history. OTP download actions and stored OTP fields have been removed.

Routing rules can match an optional transaction request type and an optional document type. When both are selected, both must match; blank conditions are shared across types. Documents without a linked transaction use only request-type-unconstrained steps. Existing document-type-only steps remain shared across request types. Each workflow step allows Approve, Reject, or both; legacy steps default to both. An unrestricted Initial review step is seeded only when the workflow is empty. Approve advances to the next matching step and Reject ends the route. The archive displays only decisions enabled for the active step, and the server enforces the configured decisions.

Run `php spark migrate` after deployment. The migrations add extraction status metadata, add workflow request-type constraints and per-step reviewer decisions, seed an initial step for empty workflows, and remove obsolete OTP fields/settings. Files remain outside the public web root.
