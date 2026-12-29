<?php
namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Upload des photos de chambres. Le type et la taille sont validés dans RoomType. */
class ImageUploader
{
    public function __construct(private string $uploadDir) {}

    public function upload(UploadedFile $file): string
    {
        // Nom aléatoire + extension déduite du CONTENU (jamais du nom envoyé par l'utilisateur)
        $name = bin2hex(random_bytes(16)).'.'.$file->guessExtension();
        $file->move($this->uploadDir, $name);

        return $name;
    }

    public function remove(?string $name): void
    {
        if ($name && is_file($path = $this->uploadDir.'/'.basename($name))) {
            unlink($path);
        }
    }
}
