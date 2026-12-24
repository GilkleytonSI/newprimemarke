<?php
declare(strict_types=1);
namespace App\Core;

/** Atomic JSON updates, including read-modify-write, under one exclusive lock. */
final class JsonStore {
    private string $file;
    public function __construct(string $filename) {
        if (!in_array($filename, ['projects.json', 'articles.json'], true)) throw new \InvalidArgumentException('Arquivo inválido.');
        $this->file = dirname(__DIR__, 2).'/storage/data/'.$filename;
    }
    public function read(): array {
        if (!is_file($this->file)) return [];
        $raw = file_get_contents($this->file);
        if ($raw === false) throw new \RuntimeException('Não foi possível ler os dados.');
        $items = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($items) || array_values($items) !== $items) throw new \RuntimeException('Formato dos dados inválido.');
        foreach ($items as $item) if (!is_array($item)) throw new \RuntimeException('Registro inválido.');
        return $items;
    }
    public function update(callable $mutate): void {
        $dir = dirname($this->file);
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) throw new \RuntimeException('Diretório indisponível.');
        $lock = fopen($this->file.'.lock', 'c');
        if (!$lock) throw new \RuntimeException('Dados indisponíveis.');
        $tmp = null;
        try {
            if (!flock($lock, LOCK_EX)) throw new \RuntimeException('Falha ao bloquear dados.');
            $items = $mutate($this->read());
            $json = json_encode(array_values($items), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
            $tmp = tempnam($dir, 'pm_');
            if ($tmp === false || file_put_contents($tmp, $json) !== strlen($json) || !rename($tmp, $this->file)) throw new \RuntimeException('Falha ao gravar dados.');
            $tmp = null;
        } finally {
            if (is_string($tmp) && is_file($tmp)) @unlink($tmp);
            flock($lock, LOCK_UN); fclose($lock);
        }
    }
}
