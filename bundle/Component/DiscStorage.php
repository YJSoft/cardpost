<?php
namespace Tunacan\Bundle\Component;

class DiscStorage implements StorageInterface
{
    public static function root(): string
    {
        return dirname(__DIR__, 2) . '/public';
    }

    public function get(string $key)
    {
        $path = static::root() . '/' . $key;
        return is_file($path) ? $path : null;
    }

    /**
     * @throws \Exception
     */
    public function put(string $key, $file)
    {
        $uploadPath = static::root() . '/' . $key;
        $dir = dirname($uploadPath);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \Exception('Cannot create upload directory.');
        }
        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            throw new \Exception('Cannot store uploaded file.');
        }
        @chmod($uploadPath, 0644);
    }
}
