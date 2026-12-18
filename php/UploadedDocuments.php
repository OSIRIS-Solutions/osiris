<?php

/** Shared validation and delivery for uploaded documents. */
final class UploadedDocuments
{
    public static function upload(): array
    {
        if (!isset($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_NO_FILE) {
            throw new InvalidArgumentException(t('common.please_select_a_file'));
        }

        $fileSizeLimit = Settings::getMaxFileSize('25M');
        $postSizeLimit = Settings::convertToBytes(ini_get('post_max_size'));
        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($postSizeLimit > 0 && $contentLength > $postSizeLimit) {
            throw new InvalidArgumentException(t('common.files_may_be_up_to_filesizelimit_in_size', replace: ['fileSizeLimit' => $fileSizeLimit['human']]));
        }

        $file = $_FILES['file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $message = match ($file['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => t('common.the_file_is_too_large'),
                UPLOAD_ERR_PARTIAL => t('common.the_file_was_only_partially_uploaded'),
                UPLOAD_ERR_NO_TMP_DIR => t('common.the_temporary_upload_directory_is_missing'),
                UPLOAD_ERR_CANT_WRITE => t('common.the_file_could_not_be_written_to_disk'),
                UPLOAD_ERR_EXTENSION => t('common.a_php_extension_stopped_the_upload'),
                default => t('common.the_file_could_not_be_uploaded'),
            };
            throw new InvalidArgumentException($message);
        }

        if (!is_string($file['tmp_name'] ?? null) || !is_uploaded_file($file['tmp_name'])) {
            throw new InvalidArgumentException(t('common.the_file_could_not_be_uploaded'));
        }

        if ((int) $file['size'] <= 0 || ($fileSizeLimit['bytes'] > 0 && (int) $file['size'] > $fileSizeLimit['bytes'])) {
            throw new InvalidArgumentException(t('common.files_may_be_up_to_filesizelimit_in_size', replace: ['fileSizeLimit' => $fileSizeLimit['human']]));
        }

        $filename = trim(basename((string) $file['name']));
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowedExtensions = [
            'pdf',
            'doc',
            'docx',
            'xls',
            'xlsx',
            'ppt',
            'pptx',
            'odt',
            'ods',
            'odp',
            'rtf',
            'txt',
            'csv',
            'zip',
            'jpg',
            'jpeg',
            'png',
            'svg',
        ];
        if ($filename === '' || !in_array($extension, $allowedExtensions, true)) {
            throw new InvalidArgumentException(t('common.this_file_type_is_not_supported_please_upload_a_common_document_spreadsheet'));
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: 'application/octet-stream';
        $blockedMimes = ['text/html', 'application/x-httpd-php', 'application/x-php', 'application/x-executable'];
        if (in_array($mime, $blockedMimes, true)) {
            throw new InvalidArgumentException(t('common.this_file_type_is_not_supported'));
        }

        if (in_array($extension, ['jpg', 'jpeg', 'png'], true)) {
            $expectedMime = $extension === 'png' ? 'image/png' : 'image/jpeg';
            $image = @getimagesize($file['tmp_name']);
            if ($image === false || $mime !== $expectedMime || ($image['mime'] ?? null) !== $expectedMime) {
                throw new InvalidArgumentException(t('common.the_selected_image_is_invalid_or_does_not_match_its_file_extension'));
            }
        }

        if ($extension === 'svg') {
            $allowedSvgMimes = ['image/svg+xml', 'application/xml', 'text/xml', 'text/plain'];
            $svgSource = file_get_contents($file['tmp_name']);
            $containsDocumentType = $svgSource !== false && preg_match('/<!DOCTYPE|<!ENTITY/i', $svgSource);

            $previousLibxmlState = libxml_use_internal_errors(true);
            $svgDocument = new DOMDocument();
            $svgLoaded = $svgSource !== false
                && !$containsDocumentType
                && $svgDocument->loadXML($svgSource, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT);
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlState);

            $root = $svgLoaded ? $svgDocument->documentElement : null;
            $isSvg = $root !== null
                && strtolower($root->localName) === 'svg'
                && $root->namespaceURI === 'http://www.w3.org/2000/svg';

            if (!in_array($mime, $allowedSvgMimes, true) || !$isSvg) {
                throw new InvalidArgumentException(t('common.the_selected_svg_file_is_invalid_or_does_not_match_its_file_extens'));
            }

            // Keep metadata consistent across systems where finfo reports SVG as XML or text.
            $mime = 'image/svg+xml';
        }

        return [$file, $filename, $extension, $mime];
    }

    public static function path(array $document): string
    {
        $id = (string) $document['_id'];
        $extension = $document['extension'] ?? '';
        if (!DB::is_ObjectID($id) || !is_string($extension) || !preg_match('/^[a-z0-9]+$/D', $extension)) {
            abortwith(404, t('common.file'));
        }
        return BASEPATH . '/uploads/' . $id . '.' . $extension;
    }

    public static function serve(string $path, string $filename, bool $download = false, bool $confidential = false): void
    {
        if (!is_file($path) || !is_readable($path)) abortwith(404, t('common.file'));
        $mime = mime_content_type($path) ?: 'application/octet-stream';
        $inline = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $disposition = !$download && in_array($mime, $inline, true) ? 'inline' : 'attachment';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: ' . ($confidential ? 'private, no-store, max-age=0' : 'private, max-age=3600'));
        if ($confidential) header("Content-Security-Policy: sandbox; default-src 'none'");
        header("Content-Disposition: $disposition; filename=\"file\"; filename*=UTF-8''" . rawurlencode(basename($filename)));
        readfile($path);
    }

    public static function delete($database, array $document): void
    {
        $path = self::path($document);
        if (is_file($path) && !unlink($path)) throw new RuntimeException(t('common.the_file_could_not_be_saved'));
        $database->uploads->deleteOne(['_id' => $document['_id']]);
    }
}
