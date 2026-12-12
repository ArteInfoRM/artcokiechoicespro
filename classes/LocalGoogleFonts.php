<?php
/**
 * 2009-2026 Tecnoacquisti.com
 *
 * @author    Tecnoacquisti.com <helpdesk@tecnoacquisti.com>
 * @copyright 2009-2026 Tecnoacquisti.com
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */
// Adapted from Tec Theme LocalGoogleFonts for PrestaShop 1.7 through 9.

namespace Tecnoacquisti\CookieChoices;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class LocalGoogleFonts
{
    private static $fontSource = "~^url\\((https://fonts\\.gstatic\\.com/(?:s/[A-Za-z0-9/_-]+\\.woff2|l/font\\?kit=[A-Za-z0-9_-]{1,2048}(?:&[a-z]+=[A-Za-z0-9_-]{1,128})*))\\) format\\(['\"]woff2['\"]\\)$~D";
    private static $familyPattern = '~^[A-Za-z0-9][ A-Za-z0-9._-]{0,99}$~D';

    private $bytes;
    private $requests;
    private $deadline;

    private $reused = false;
    private $themeFaces = [];

    public function readThemeFaces($directory)
    {
        $path = $directory . '/fonts.css';
        if (!is_readable($path) || filesize($path) > 2097152) {
            return [];
        }
        $css = \Tools::file_get_contents($path);
        preg_match_all("~@font-face\\{font-family:'([^']+)';font-style:([a-z]+);font-weight:([0-9 ]+);font-display:[a-z]+;src:url\\(([a-f0-9]{64}\\.woff2)\\) format\\('woff2'\\);(?:font-stretch:([^;]+);)?(?:unicode-range:([^;]+);)?\\}~", $css, $matches, PREG_SET_ORDER);
        $faces = [];
        foreach ($matches as $match) {
            $file = $directory . '/' . $match[4];
            if (is_readable($file) && is_file($file) && filesize($file) >= 48) {
                $faces[$this->faceKey($match[1], $match[2], $match[3], isset($match[5]) ? $match[5] : '', isset($match[6]) ? $match[6] : '')] = $file;
            }
        }

        return $faces;
    }

    private function faceKey($family, $style, $weight, $stretch, $range)
    {
        return strtolower(implode('|', [$family, $style, $weight, $stretch, str_replace(' ', '', $range)]));
    }

    public static function stylesheetPattern()
    {
        return '~^https://fonts\.googleapis\.com/css2?\?[A-Za-z0-9%+,:;@._=&/\~-]{1,2048}$~D';
    }

    /** Publish an immutable bundle only after every face, font and license has been verified. */
    public function synchronize(array $selection, $shopDirectory, array $themeFaces = [])
    {
        $this->themeFaces = $themeFaces;
        $urls = [];
        foreach ($selection as $role) {
            if ($role['type'] !== 'google') {
                continue;
            }
            $url = trim($role['url']);
            if (!preg_match(self::stylesheetPattern(), $url)) {
                throw new \RuntimeException('selection');
            }
            $urls[$url] = true;
        }
        if (!$urls) {
            throw new \RuntimeException('selection');
        }

        if (!is_dir($shopDirectory) && !mkdir($shopDirectory, 0755, true) && !is_dir($shopDirectory)) {
            throw new \RuntimeException('storage');
        }
        $stage = $shopDirectory . '/tmp-' . bin2hex(openssl_random_pseudo_bytes(12));
        if (!mkdir($stage, 0755)) {
            throw new \RuntimeException('storage');
        }
        try {
            $this->bytes = 0;
            $this->requests = 0;
            $this->deadline = time() + 75;
            $faces = [];
            $extra = [];
            $files = [];
            $families = [];
            foreach (array_keys($urls) as $url) {
                $css = $this->download($url, 262144);
                preg_match_all('~@font-face\s*\{([^{}]+)\}~', $css, $matches);
                if (!$matches[1] || count($matches[1]) > 150) {
                    throw new \RuntimeException('format');
                }
                foreach ($matches[1] as $block) {
                    $face = $this->localFace($block, $stage, $files, $families);
                    $faces[$face] = true;
                    if (!$this->reused) {
                        $extra[$face] = true;
                    }
                }
            }
            $licenses = [];
            foreach (array_keys($families) as $family) {
                $licenses[] = $this->saveFamilyLicense($family, $stage);
            }
            $css = implode("\n", array_keys($faces)) . "\n";
            $this->write($stage . '/fonts.css', $css);
            $suffix = '';
            if (count($extra) < count($faces)) {
                $suffix = hash('sha256', implode('|', $themeFaces));
                $this->write($stage . '/' . $suffix . '.css', implode("\n", array_keys($extra)));
            }
            $accessRules = <<<'APACHE'
<FilesMatch "^(?:fonts\.css|[0-9a-f]{64}\.(?:woff2|css))$">
    <IfModule mod_authz_core.c>
        Require all granted
    </IfModule>
    <IfModule !mod_authz_core.c>
        Order allow,deny
        Allow from all
    </IfModule>
</FilesMatch>
APACHE;
            $this->write($stage . '/.htaccess', $accessRules . "\n");
            $version = hash('sha256', $css . $suffix . implode('', $licenses) . $accessRules);
            $destination = $shopDirectory . '/' . $version;
            if (!is_dir($destination) && !rename($stage, $destination) && !is_dir($destination)) {
                throw new \RuntimeException('storage');
            }

            return $version;
        } finally {
            if (is_dir($stage)) {
                if (is_file($stage . '/.htaccess')) {
                    unlink($stage . '/.htaccess');
                }
                foreach (glob($stage . '/*') as $file) {
                    unlink($file);
                }
                rmdir($stage);
            }
        }
    }

    private function localFace($block, $stage, array &$files, array &$families)
    {
        $properties = [];
        foreach (explode(';', $block) as $declaration) {
            if (trim($declaration) === '') {
                continue;
            }
            $pair = explode(':', $declaration, 2);
            if (count($pair) !== 2) {
                throw new \RuntimeException('format');
            }
            $properties[trim($pair[0])] = trim($pair[1]);
        }
        $family = trim(isset($properties['font-family']) ? $properties['font-family'] : '', "'\"");
        $style = isset($properties['font-style']) ? $properties['font-style'] : '';
        $weight = isset($properties['font-weight']) ? $properties['font-weight'] : '';
        $range = isset($properties['unicode-range']) ? $properties['unicode-range'] : '';
        $display = isset($properties['font-display']) ? $properties['font-display'] : 'swap';
        $stretch = isset($properties['font-stretch']) ? $properties['font-stretch'] : '';
        if (!preg_match(self::$familyPattern, $family)
            || !in_array($display, ['auto', 'block', 'swap', 'fallback', 'optional'], true)
            || !in_array($style, ['normal', 'italic', 'oblique'], true)
            || !preg_match('~^(?:[1-9][0-9]{0,2}|1000)(?: (?:[1-9][0-9]{0,2}|1000))?$~D', $weight)
            || ($stretch !== '' && !preg_match('~^[0-9]{1,3}(?:\.[0-9]+)?%(?: [0-9]{1,3}(?:\.[0-9]+)?%)?$~D', $stretch))
            || ($range !== '' && !preg_match('~^U\+[A-F0-9?-]{1,13}(?:,\s*U\+[A-F0-9?-]{1,13})*$~iD', $range))
            || !preg_match(self::$fontSource, isset($properties['src']) ? $properties['src'] : '', $source)) {
            throw new \RuntimeException('format');
        }
        $key = $this->faceKey($family, $style, $weight, $stretch, $range);
        $this->reused = false;
        $name = '';
        if (isset($this->themeFaces[$key])) {
            $path = $this->themeFaces[$key];
            $name = basename($path);
            if (hash_file('sha256', $path) . '.woff2' === $name) {
                $this->reused = true;
                if (!is_file($stage . '/' . $name) && !copy($path, $stage . '/' . $name)) {
                    throw new \RuntimeException('storage');
                }
            }
        }
        if (!$this->reused && !isset($files[$source[1]])) {
            $font = $this->download($source[1], 4194304);
            if (strlen($font) < 48 || substr($font, 0, 4) !== 'wOF2'
                || unpack('Nsize', substr($font, 8, 4))['size'] !== strlen($font)) {
                throw new \RuntimeException('format');
            }
            $files[$source[1]] = hash('sha256', $font) . '.woff2';
            $this->write($stage . '/' . $files[$source[1]], $font);
        }
        $families[$family] = true;

        return "@font-face{font-family:'" . $family . "';font-style:" . $style . ';font-weight:' . $weight
            . ';font-display:' . $display . ';src:url(' . ($this->reused ? $name : $files[$source[1]]) . ") format('woff2');"
            . ($stretch === '' ? '' : 'font-stretch:' . $stretch . ';')
            . ($range === '' ? '' : 'unicode-range:' . $range . ';') . '}';
    }

    private function saveFamilyLicense($family, $stage)
    {
        $slug = strtolower(str_replace(' ', '', $family));
        if (in_array($slug, ['materialicons', 'materialsymbolsoutlined', 'materialsymbolsrounded', 'materialsymbolssharp'], true)) {
            $license = $this->download('https://raw.githubusercontent.com/google/material-design-icons/master/LICENSE', 131072);
            $this->write($stage . '/' . $slug . '-LICENSE.txt', $license);

            return hash('sha256', $license);
        }
        foreach (['ofl' => 'OFL.txt', 'apache' => 'LICENSE.txt', 'ufl' => 'UFL.txt'] as $folder => $name) {
            $license = $this->download('https://raw.githubusercontent.com/google/fonts/main/' . $folder . '/' . $slug . '/' . $name, 131072, true);
            if ($license !== '') {
                $this->write($stage . '/' . $slug . '-' . $name, $license);

                return hash('sha256', $license);
            }
        }
        throw new \RuntimeException('license');
    }

    private function write($file, $data)
    {
        if (file_put_contents($file, $data) !== strlen($data)) {
            throw new \RuntimeException('storage');
        }
    }

    private function download($url, $limit, $optional = false)
    {
        $seconds = min(12, $this->deadline - time());
        if (++$this->requests > 128 || $seconds < 1 || !function_exists('curl_init')) {
            throw new \RuntimeException('download');
        }
        $body = '';
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => min(5, $seconds),
            CURLOPT_TIMEOUT => $seconds,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            CURLOPT_WRITEFUNCTION => function ($handle, $chunk) use (&$body, $limit) {
                $length = strlen($chunk);
                $this->bytes += $length;
                if (strlen($body) + $length > $limit || $this->bytes > 25165824) {
                    return 0;
                }
                $body .= $chunk;

                return $length;
            },
        ]);
        $ok = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        unset($curl);
        if ($ok && $optional && $status === 404) {
            return '';
        }
        if (!$ok || $status !== 200 || $body === '') {
            throw new \RuntimeException('download');
        }

        return $body;
    }
}
