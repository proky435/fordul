<?php
// Közös képfeldolgozás a feltöltésekhez (parts / gyors / import).
// MIME-magic + méret limit + EXIF-elforgatás + max. 1600 px + WebP.

declare(strict_types=1);

function kep_feldolgozas(string $forras, int $size, ?string &$hiba): ?string
{
    $info = @getimagesize($forras);
    $mime = $info['mime'] ?? '';
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || $size > 8 * 1024 * 1024) {
        $hiba = 'Csak JPG, PNG vagy WebP kép tölthető fel (max. 8 MB).';
        return null;
    }

    // GD: EXIF-elforgatás + max. 1600 px + WebP-konverzió
    if (function_exists('imagecreatefromstring')) {
        $src = @imagecreatefromstring((string) file_get_contents($forras));
        if ($src) {
            if (function_exists('exif_read_data') && function_exists('imagerotate') && $mime === 'image/jpeg') {
                $o = (@exif_read_data($forras) ?: [])['Orientation'] ?? 1;
                $deg = match ((int) $o) { 3 => 180, 6 => -90, 8 => 90, default => 0 };
                if ($deg !== 0 && ($rot = @imagerotate($src, $deg, 0)) !== false) {
                    $src = $rot;
                }
            }
            [$w, $h] = [imagesx($src), imagesy($src)];
            $r = min(1, 1600 / max($w, $h));
            $dst = $src;
            if ($r < 1) {
                $dst = imagecreatetruecolor(max(1, (int) round($w * $r)), max(1, (int) round($h * $r)));
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
            }
            $name = 'p' . date('ymdHis') . bin2hex(random_bytes(3)) . '.webp';
            if (@imagewebp($dst, UPLOAD_DIR . DIRECTORY_SEPARATOR . $name, 82)) {
                return $name;
            }
        }
    }

    // Fallback GD nélkül: eredeti formátum mozgatása
    // (import esetén nem feltöltött fájl jön, ezért rename a move_uploaded_file helyett)
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime];
    $name = 'p' . date('ymdHis') . bin2hex(random_bytes(3)) . '.' . $ext;
    $mozgat = is_uploaded_file($forras)
        ? move_uploaded_file($forras, UPLOAD_DIR . DIRECTORY_SEPARATOR . $name)
        : @rename($forras, UPLOAD_DIR . DIRECTORY_SEPARATOR . $name);
    if (!$mozgat) {
        $hiba = 'A képfeltöltés nem sikerült.';
        return null;
    }
    return $name;
}

// Képfájl-törlés referencia-ellenőrzéssel: csak akkor unlinkeljük a
// lemezről, ha egyetlen parts/dismantling sor sem hivatkozik rá
// (a kötegelt tételek a donorautó fotóját osztják meg!).
// Fontos: a saját sor törlése/fotó-cseréje UTÁN kell meghívni.
function kep_torol(PDO $pdo, string $fajl): void
{
    $fajl = basename(trim($fajl));
    if ($fajl === '') return;
    $st = $pdo->prepare("SELECT (
            SELECT COUNT(*) FROM parts WHERE foto = ? OR fotok LIKE ?
        ) + (
            SELECT COUNT(*) FROM dismantling WHERE foto = ?
        )");
    $st->execute([$fajl, '%' . $fajl . '%', $fajl]);
    if ((int) $st->fetchColumn() === 0) {
        @unlink(UPLOAD_DIR . DIRECTORY_SEPARATOR . $fajl);
    }
}
