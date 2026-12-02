<?php declare(strict_types = 1);

namespace App\Libraries\Documents;

/** Storage privato: nessun percorso o filename del client viene usato come destinazione. */
class DocumentUpload
{
    public function __construct(private ?string $root = null)
    {
        $this->root ??= config(\Config\Backend\Documents::class)->storagePath;
    }

    public static function checkContext(string $entity, string $uuid): void
    {
        if (! preg_match('/^[a-z][a-z0-9_]{0,62}$/D', $entity)
            || ! preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/iD', $uuid)):
            throw new \InvalidArgumentException('Invalid document owner.');
        endif;
    }

    public function directory(string $entity, string $uuid, bool $create = false): string
    {
        self::checkContext($entity, $uuid);
        $root = rtrim($this->root, '/\\');
        if (! is_dir($root) && $create && ! mkdir($root, 0750, true) && ! is_dir($root)):
            throw new \RuntimeException('Document storage unavailable.');
        endif;
        $base = realpath($root);
        if ($base === false):
            if ($create): throw new \RuntimeException('Document storage unavailable.'); endif;
            return $root . '/' . $entity . '/' . strtolower($uuid);
        endif;
        $path = $base;
        foreach ([$entity, strtolower($uuid)] as $part):
            $path .= '/' . $part;
            if (is_link($path)):
                throw new \RuntimeException('Invalid document storage path.');
            endif;
            if (! is_dir($path) && $create && ! mkdir($path, 0750) && ! is_dir($path)):
                throw new \RuntimeException('Document storage unavailable.');
            endif;
            if (file_exists($path) && (! is_dir($path) || ! str_starts_with(str_replace('\\', '/', (string) realpath($path)), str_replace('\\', '/', $base) . '/'))):
                throw new \RuntimeException('Invalid document storage path.');
            endif;
        endforeach;
        return $path;
    }

    public function path(string $entity, string $uuid, string $filename): string
    {
        if (! preg_match('/^[a-f0-9]{32}\.(pdf|docx|odt)$/D', $filename)):
            throw new \InvalidArgumentException('Invalid stored document name.');
        endif;
        $path = $this->directory($entity, $uuid) . '/' . $filename;
        if (is_link($path)): throw new \RuntimeException('Invalid document storage path.'); endif;
        return $path;
    }

    public function store(string $entity, string $uuid, array $document): array
    {
        $directory = $this->directory($entity, $uuid, true);
        $filename = bin2hex(random_bytes(16)) . '.' . $document['extension'];
        $file = $document['file'];
        try {
            if (! $file->move($directory, $filename, false)):
                throw new \RuntimeException('Document upload failed.');
            endif;
            if (! chmod($directory . '/' . $filename, 0640)):
                throw new \RuntimeException('Document permissions unavailable.');
            endif;
        } catch (\Throwable $error) {
            if (is_file($directory . '/' . $filename)): unlink($directory . '/' . $filename); endif;
            throw $error;
        }
        return ['filename'=>$filename, 'original_name'=>$document['original_name'], 'mime_type'=>$document['mime_type'], 'size'=>$document['size']];
    }

    public function remove(string $entity, string $uuid, string $filename): void
    {
        $path = $this->path($entity, $uuid, $filename);
        if (is_file($path) && ! unlink($path)): throw new \RuntimeException('Document deletion failed.'); endif;
        $directory = dirname($path);
        if (is_dir($directory) && count(scandir($directory) ?: []) === 2): rmdir($directory); endif;
    }
}
