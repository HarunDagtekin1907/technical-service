<?php
// json file storage (no database)

function data_path(string $name): string
{
    return DATA_DIR . '/' . $name . '.json';
}

function read_json(string $name): array
{
    $path = data_path($name);
    if (!is_file($path)) {
        return [];
    }

    $fp = fopen($path, 'r');
    if (!$fp) {
        throw new RuntimeException("Could not open data/$name.json");
    }
    flock($fp, LOCK_SH);
    $content = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    return decode_or_fail($name, $content);
}

// if the file is broken we stop here instead of saving an empty list over it
function decode_or_fail(string $name, $content): array
{
    if (trim((string)$content) === '') {
        return [];
    }
    $data = json_decode($content, true);
    if (!is_array($data)) {
        throw new RuntimeException("data/$name.json is broken. Fix it or restore it from GitHub, nothing was saved.");
    }
    return $data;
}

// read + change + write while the file is locked
// so two users saving at the same time don't break the file
function update_json(string $name, callable $callback)
{
    $fp = fopen(data_path($name), 'c+');
    if (!$fp) {
        throw new RuntimeException("Could not open data/$name.json for writing");
    }
    flock($fp, LOCK_EX);

    $content = stream_get_contents($fp);
    try {
        $data = decode_or_fail($name, $content);
    } catch (RuntimeException $e) {
        flock($fp, LOCK_UN);
        fclose($fp);
        throw $e;
    }

    $result = $callback($data);

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    return $result;
}

function write_json(string $name, array $newData): void
{
    update_json($name, function (array &$data) use ($newData) {
        $data = $newData;
    });
}
