<?php declare(strict_types = 1);

namespace App\Libraries\Documents;

use CodeIgniter\HTTP\Files\UploadedFile;

/** Non si fida del MIME o del nome inviati dal browser. I contenitori Office sono ispezionati senza estrazione. */
class DocumentValidator
{
    public const TYPES = [
        'pdf' => 'application/pdf',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'odt' => 'application/vnd.oasis.opendocument.text',
    ];

    public function limits(): array
    {
        $settings = setting('Backend\Upload');
        $extensions = array_values(array_intersect(array_keys(self::TYPES), explode('|', strtolower((string) ($settings->documentsAllowedExtensions ?? 'pdf|docx|odt')))));
        return [
            'size' => max(1, (int) ($settings->documentsMaxFileSize ?? 5120)),
            'count' => max(1, (int) ($settings->documentsMaxFiles ?? 20)),
            'extensions' => $extensions,
        ];
    }

    /** Mantiene le chiavi del form: documents.0, documents.1 o gli ID assegnati dal chiamante. */
    public function validate(array $files): array
    {
        $limits = $this->limits();
        $files = array_filter($files, static fn ($file): bool => ! ($file instanceof UploadedFile && $file->getError() === UPLOAD_ERR_NO_FILE));
        if (count($files) > $limits['count']):
            throw new DocumentValidationException(['documents' => lang('backend/components/documents.errors.count', [$limits['count']])]);
        endif;
        $errors = []; $validated = [];
        foreach ($files as $key => $file):
            if (! preg_match('/^[a-zA-Z0-9_-]+$/D', (string) $key)):
                $errors['documents'] = lang('backend/components/documents.errors.upload'); continue;
            endif;
            $field = 'documents.' . $key;
            if (! $file instanceof UploadedFile || ! $file->isValid() || $file->hasMoved()):
                $errors[$field] = lang('backend/components/documents.errors.upload'); continue;
            endif;
            if ($file->getSize() <= 0 || $file->getSize() > $limits['size'] * 1024):
                $errors[$field] = lang('backend/components/documents.errors.size', [$limits['size']]); continue;
            endif;
            $name = basename(str_replace('\\', '/', $file->getClientName()));
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if ($name === '' || strlen($name) > 255 || preg_match('/[\x00-\x1f\x7f]/', $name) || ! mb_check_encoding($name, 'UTF-8') || ! in_array($extension, $limits['extensions'], true)):
                $errors[$field] = lang('backend/components/documents.errors.type'); continue;
            endif;
            if (! $this->matchesContent($file->getTempName(), $extension)):
                $errors[$field] = lang('backend/components/documents.errors.type'); continue;
            endif;
            $validated[$key] = ['file'=>$file, 'original_name'=>$name, 'mime_type'=>self::TYPES[$extension], 'size'=>$file->getSize(), 'extension'=>$extension];
        endforeach;
        if ($errors !== []): throw new DocumentValidationException($errors); endif;
        return $validated;
    }

    private function matchesContent(string $path, string $extension): bool
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($extension === 'pdf'):
            $size = filesize($path);
            $tail = file_get_contents($path, false, null, max(0, $size - 2048));
            return $mime === self::TYPES['pdf'] && file_get_contents($path, false, null, 0, 5) === '%PDF-'
                && is_string($tail) && str_contains($tail, 'startxref') && str_contains($tail, '%%EOF');
        endif;
        if (! in_array($mime, ['application/zip', 'application/x-zip', 'application/x-zip-compressed', self::TYPES['docx'], self::TYPES['odt']], true)):
            return false;
        endif;
        $zip = new \ZipArchive();
        if ($zip->open($path, \ZipArchive::RDONLY) !== true): return false; endif;
        try {
            $config = config(\Config\Backend\Documents::class);
            if ($zip->numFiles > $config->maxArchiveEntries): return false; endif;
            $total = 0;
            for ($index = 0; $index < $zip->numFiles; $index++):
                $stat = $zip->statIndex($index);
                if ($stat === false || $stat['encryption_method'] !== 0): return false; endif;
                $total += $stat['size'];
                if ($total > $config->maxUncompressedSize * 1024 || preg_match('~(^|/)(\.\.|vbaProject\.bin)(/|$)|^/~i', str_replace('\\', '/', $stat['name']))): return false; endif;
            endfor;
            if ($extension === 'odt'):
                return $zip->getFromName('mimetype', 256) === self::TYPES['odt']
                    && $this->validXml($zip, 'content.xml', 'urn:oasis:names:tc:opendocument:xmlns:office:1.0', 'document-content');
            endif;
            if (! $this->validXml($zip, '[Content_Types].xml', 'http://schemas.openxmlformats.org/package/2006/content-types', 'Types')): return false; endif;
            $manifest = $zip->getFromName('[Content_Types].xml');
            if ($manifest === false || stripos($manifest, 'macroEnabled') !== false): return false; endif;
            $document = new \DOMDocument();
            $document->loadXML($manifest, LIBXML_NONET);
            $main = false;
            foreach ($document->getElementsByTagNameNS('http://schemas.openxmlformats.org/package/2006/content-types', 'Override') as $type):
                if ($type->getAttribute('PartName') === '/word/document.xml' && $type->getAttribute('ContentType') === 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml'): $main = true; endif;
            endforeach;
            return $main && $this->validXml($zip, 'word/document.xml', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'document');
        } finally { $zip->close(); }
    }

    private function validXml(\ZipArchive $zip, string $name, string $namespace, string $root): bool
    {
        $stat = $zip->statName($name);
        if ($stat === false || $stat['size'] <= 0 || $stat['size'] > 16 * 1024 * 1024): return false; endif;
        $xml = $zip->getFromName($name);
        if ($xml === false || stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false): return false; endif;
        $previous = libxml_use_internal_errors(true);
        try {
            $document = new \DOMDocument();
            return $document->loadXML($xml, LIBXML_NONET) && $document->documentElement?->namespaceURI === $namespace && $document->documentElement->localName === $root;
        } finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    }
}
