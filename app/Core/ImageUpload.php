<?php
declare(strict_types=1);
namespace App\Core;

final class ImageUpload {
    public static function save(array $file, string $folder): string {
        if (!in_array($folder, ['portfolio','blog','media'], true)) throw new \InvalidArgumentException('Pasta inválida.');
        if (($file['error'] ?? -1) !== UPLOAD_ERR_OK || !is_int($file['size'] ?? null) || $file['size'] < 1 || $file['size'] > 3*1024*1024) {
            throw new \InvalidArgumentException('Selecione uma imagem válida de até 3 MB.');
        }
        $tmp = (string)($file['tmp_name'] ?? '');
        if (!is_uploaded_file($tmp)) throw new \InvalidArgumentException('Upload inválido.');
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $types = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        $info = @getimagesize($tmp);
        if (!isset($types[$mime]) || $info === false || ($info['mime'] ?? null) !== $mime || $info[0] > 10000 || $info[1] > 10000) {
            throw new \InvalidArgumentException('Envie uma imagem JPG, PNG ou WebP válida (até 10.000 px por lado).');
        }
        $dir = dirname(__DIR__,2).'/public/assets/img/'.$folder;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) throw new \RuntimeException('Pasta indisponível.');
        $name = bin2hex(random_bytes(16)).'.'.$types[$mime];
        if (!move_uploaded_file($tmp, $dir.'/'.$name)) throw new \RuntimeException('Falha no upload.');
        return 'public/assets/img/'.$folder.'/'.$name;
    }
    public static function discardNew(string $path, string $folder): void {
        if (preg_match('~^public/assets/img/'.preg_quote($folder,'~').'/[a-f0-9]{32}\.(?:jpg|png|webp)$~D', $path)) {
            @unlink(dirname(__DIR__,2).'/'.$path);
        }
    }
    public static function validateUrl(string $url, bool $allowLocal = true): string {
        $url = trim($url);
        if ($url === '') return '';
        if ($allowLocal && preg_match('~^public/assets/img/(?:portfolio/|blog/|media/)?[a-zA-Z0-9_-][a-zA-Z0-9_.-]*\.(?:jpg|jpeg|png|webp)$~iD', $url)) return $url;
        if (strlen($url) > 2048 || !preg_match('~^https?://~i', $url) || !filter_var($url, FILTER_VALIDATE_URL)) throw new \InvalidArgumentException('Informe uma URL HTTP ou HTTPS válida.');
        return $url;
    }
    public static function url(string $image): string {
        return str_starts_with($image, 'public/assets/') ? \base_url($image) : $image;
    }
}
