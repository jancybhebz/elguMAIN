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

The migration `2026-12-01-000022_AddTdmsDocumentTextExtraction` adds extraction status and diagnostic metadata to the archive. Run `php spark migrate` after deployment. Files remain outside the public web root and use the existing permission-gated archive download flow.
