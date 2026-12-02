<?php declare(strict_types = 1);

namespace Config\Backend;

use CodeIgniter\Config\BaseConfig;
use App\Libraries\Documents\AdminDocumentsOwner;

/** Entità esplicitamente autorizzate; i moduli registrano qui il proprio adapter. */
class Documents extends BaseConfig
{
    public array $owners = ['admins' => AdminDocumentsOwner::class];
    public int $maxArchiveEntries = 1024;
    public int $maxUncompressedSize = 81920;
    public string $storagePath = WRITEPATH . 'uploads/documents';
}
