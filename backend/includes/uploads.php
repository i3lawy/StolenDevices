<?php

declare(strict_types=1);

const UPLOAD_TYPES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg'];

function upload_error(?array $file, string $missingMessage): ?string
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $missingMessage;
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return t('The file could not be uploaded. Try again.');
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return t('The file must be 5 MB or smaller.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(UPLOAD_TYPES[$mime])) {
        return t('The file must be a PDF or JPG.');
    }
    return null;
}

function upload_value(array $file): array
{
    $content = file_get_contents($file['tmp_name']);
    if ($content === false) {
        throw new RuntimeException('Could not read the uploaded file.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->buffer($content);
    if (!isset(UPLOAD_TYPES[$mime])) {
        throw new RuntimeException('The uploaded file type changed.');
    }
    return ['mime' => $mime, 'content' => db_lob($content, true)];
}

function cr_document_for(int $userId, array $viewer): ?array
{
    if (!is_staff($viewer) && $userId !== $viewer['id']) {
        return null;
    }

    return db_fetch(
        'SELECT cr_document AS content, cr_document_mime AS mime FROM "USER"
         WHERE user_id = ? AND cr_document IS NOT NULL',
        [$userId]
    );
}

function send_upload(array $doc, string $downloadName): never
{
    $extension = UPLOAD_TYPES[$doc['mime']] ?? null;
    if ($extension === null) {
        show_not_found();
    }

    // Same-site framing only, so the document can open in the in-page viewer popup.
    header('X-Frame-Options: SAMEORIGIN');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; img-src 'self' data:; "
        . "form-action 'self'; frame-ancestors 'self'; base-uri 'self'");
    header('Content-Type: ' . $doc['mime']);
    header('Content-Length: ' . strlen($doc['content']));
    header('Content-Disposition: inline; filename="' . $downloadName . '.' . $extension . '"');
    header('Cache-Control: private, no-store');
    echo $doc['content'];
    exit;
}
