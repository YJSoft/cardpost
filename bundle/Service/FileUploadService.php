<?php
namespace Tunacan\Bundle\Service;

use Tunacan\Bundle\Component\StorageInterface;
use Tunacan\Bundle\DataObject\ConfigDAO;

class FileUploadService implements FileUploadServiceInterface
{
    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    private StorageInterface $storage;
    private int $imageSizeLimit;
    private array $imageTypeLimit;

    public function __construct(StorageInterface $storage, ConfigDAO $configDAO)
    {
        $this->storage = $storage;
        $this->imageSizeLimit = (int)$configDAO->getConfigByKey('upload.image.limit.size');
        $this->imageTypeLimit = explode(';', $configDAO->getConfigByKey('upload.image.limit.type'));
    }

    /**
     * Validates the upload by its content (not the client-supplied name or type)
     * and stores it under a generated name.
     *
     * @throws \Exception
     */
    public function putImage(array $file, int $cardUID, int $postUID): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \Exception('File upload failed.');
        }
        if ($file['size'] > $this->imageSizeLimit) {
            throw new \Exception("File larger than {$this->imageSizeLimit} byte.");
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new \Exception('Invalid upload.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, $this->imageTypeLimit, true)
            || !isset(self::EXTENSIONS[$mime])
            || @getimagesize($file['tmp_name']) === false
        ) {
            throw new \Exception('Not allowed file type.');
        }
        $imageKey = sprintf(
            'image/%d/%d-%s.%s',
            $cardUID,
            $postUID,
            bin2hex(random_bytes(8)),
            self::EXTENSIONS[$mime]
        );
        $this->storage->put($imageKey, $file);
        return $imageKey;
    }
}
