<?php

namespace Imaginaria\Core;

use Imaginaria\Config;
use RuntimeException;
use Symfony\Component\Yaml\Yaml;

/**
 * Реестр плагинов в plugins/plugins.yaml.
 *
 * Верхний уровень YAML — map slug плагина => параметры загрузки.
 * Ключи, начинающиеся с "_", считаются служебными и игнорируются.
 */
class PluginRegistry
{
    protected static ?array $aEntries = null;
    protected static bool $bAutoloadRegistered = false;

    protected static function rootPath(): string
    {
        $sRoot = (string)Config::Get('path.root.server');
        if ($sRoot === '') {
            $sRoot = dirname(__DIR__, 2);
        }
        return rtrim($sRoot, '/\\');
    }

    protected static function pluginsDir(): string
    {
        return self::rootPath() . '/plugins';
    }

    public static function registryPath(): string
    {
        return self::pluginsDir() . '/plugins.yaml';
    }

    public static function legacyDatPath(): string
    {
        $sFile = (string)Config::Get('sys.plugins.activation_file');
        if ($sFile === '') {
            $sFile = 'plugins.dat';
        }
        return self::pluginsDir() . '/' . ltrim($sFile, '/');
    }

    public static function hasRegistry(): bool
    {
        return is_file(self::registryPath());
    }

    public static function reset(): void
    {
        self::$aEntries = null;
    }

    public static function registerAutoloader(): void
    {
        if (self::$bAutoloadRegistered) {
            return;
        }
        spl_autoload_register([self::class, 'autoload']);
        self::$bAutoloadRegistered = true;
    }

    public static function autoload(string $sClass): void
    {
        if (strpos($sClass, 'Imaginaria\\Plugins\\') !== 0) {
            return;
        }
        foreach (self::all() as $aEntry) {
            if (($aEntry['loader'] ?? 'legacy') !== 'psr4' || empty($aEntry['namespace'])) {
                continue;
            }
            $sPrefix = rtrim($aEntry['namespace'], '\\') . '\\';
            if (strpos($sClass, $sPrefix) !== 0) {
                continue;
            }
            $sRelative = substr($sClass, strlen($sPrefix));
            $sFile = self::rootPath() . '/' . $aEntry['path'] . '/' . $aEntry['src'] . '/' . str_replace('\\', '/', $sRelative) . '.php';
            if (is_file($sFile)) {
                require_once $sFile;
            }
            return;
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function all(bool $bRefresh = false): array
    {
        if ($bRefresh) {
            self::$aEntries = null;
        }
        if (self::$aEntries !== null) {
            return self::$aEntries;
        }
        self::registerAutoloader();

        $sFile = self::registryPath();
        if (!is_file($sFile)) {
            self::$aEntries = array();
            return self::$aEntries;
        }

        $aRaw = Yaml::parseFile($sFile);
        if ($aRaw === null) {
            $aRaw = array();
        }
        if (!is_array($aRaw)) {
            throw new RuntimeException("Plugin registry must be a YAML mapping: {$sFile}");
        }

        $aEntries = array();
        foreach ($aRaw as $sSlug => $aConfig) {
            if (!is_string($sSlug) || $sSlug === '' || $sSlug[0] === '_') {
                continue;
            }
            if (!preg_match('/^[a-z0-9][a-z0-9_-]*$/', $sSlug)) {
                throw new RuntimeException("Invalid plugin slug in registry: {$sSlug}");
            }
            if (!is_array($aConfig)) {
                throw new RuntimeException("Plugin entry '{$sSlug}' must be a mapping");
            }
            $aEntries[$sSlug] = self::normalizeEntry($sSlug, $aConfig);
        }

        self::$aEntries = $aEntries;
        self::syncFromLegacyDatIfNewer();
        return self::$aEntries;
    }

    protected static function normalizeEntry(string $sSlug, array $aConfig): array
    {
        $aEntry = array(
            'enabled' => !empty($aConfig['enabled']),
            'path' => trim((string)($aConfig['path'] ?? ('plugins/' . $sSlug)), '/'),
            'class' => ltrim(trim((string)($aConfig['class'] ?? '')), '\\'),
            'loader' => strtolower(trim((string)($aConfig['loader'] ?? 'legacy'))),
        );
        if ($aEntry['path'] === '' || strpos($aEntry['path'], '..') !== false || $aEntry['path'][0] === '/') {
            throw new RuntimeException("Invalid path for plugin '{$sSlug}'");
        }
        if ($aEntry['class'] === '') {
            throw new RuntimeException("Plugin '{$sSlug}' has no class");
        }
        if (!in_array($aEntry['loader'], array('legacy', 'psr4'), true)) {
            throw new RuntimeException("Invalid loader for plugin '{$sSlug}': {$aEntry['loader']}");
        }
        if ($aEntry['loader'] === 'psr4') {
            $aEntry['namespace'] = trim((string)($aConfig['namespace'] ?? ''), '\\');
            $aEntry['src'] = trim((string)($aConfig['src'] ?? 'src'), '/');
            if ($aEntry['namespace'] === '' || $aEntry['src'] === '') {
                throw new RuntimeException("PSR-4 plugin '{$sSlug}' requires namespace and src");
            }
        }
        return $aEntry;
    }

    public static function get(string $sSlug): ?array
    {
        $aAll = self::all();
        return $aAll[$sSlug] ?? null;
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function active(): array
    {
        $aResult = array();
        foreach (self::all() as $sSlug => $aEntry) {
            if (!empty($aEntry['enabled'])) {
                $aResult[$sSlug] = $aEntry;
            }
        }
        return $aResult;
    }

    /**
     * @return string[]
     */
    public static function activeSlugs(): array
    {
        return array_keys(self::active());
    }

    /**
     * @return string[]
     */
    public static function allSlugs(): array
    {
        return array_keys(self::all());
    }

    public static function loadPluginClass(string $sSlug): ?string
    {
        $aEntry = self::get($sSlug);
        if (!$aEntry) {
            return null;
        }
        $sClass = $aEntry['class'];
        if ($aEntry['loader'] === 'psr4') {
            self::registerAutoloader();
            return class_exists($sClass) ? $sClass : null;
        }
        if (class_exists($sClass, false)) {
            return $sClass;
        }
        if (!class_exists($sClass)) {
            $sDir = self::rootPath() . '/' . $aEntry['path'];
            $aFiles = glob($sDir . '/Plugin*.class.php');
            if ($aFiles) {
                require_once $aFiles[0];
            }
        }
        return class_exists($sClass) ? $sClass : null;
    }

    public static function classFor(string $sSlug): ?string
    {
        $aEntry = self::get($sSlug);
        return $aEntry ? $aEntry['class'] : null;
    }

    public static function slugForName($sName): string
    {
        $sName = trim((string)$sName, '\\');
        if (preg_match('/^Imaginaria\\\\Plugins\\\\([^\\\\]+)\\\\/i', $sName, $aMatch)) {
            return strtolower($aMatch[1]);
        }
        if (preg_match('/^Plugin([A-Za-z0-9]+)(?:_|$)/i', $sName, $aMatch)) {
            return strtolower($aMatch[1]);
        }
        return strtolower($sName);
    }

    /**
     * Преобразует legacy-имя класса плагина в новый PSR-4 FQCN, если плагин мигрирован.
     */
    public static function resolveLegacyClass($sClass): ?string
    {
        self::registerAutoloader();
        $sClass = ltrim((string)$sClass, '\\');
        if ($sClass === '' || strpos($sClass, 'Imaginaria\\') === 0 || stripos($sClass, '_Inherit') !== false) {
            return null;
        }
        if (!preg_match('/^Plugin([A-Za-z0-9]+)(?:_(.+))?$/', $sClass, $aMatch)) {
            return null;
        }
        $sLegacyMain = 'Plugin' . $aMatch[1];
        $sTail = $aMatch[2] ?? '';
        foreach (self::all() as $aEntry) {
            if (($aEntry['loader'] ?? 'legacy') !== 'psr4' || empty($aEntry['namespace'])) {
                continue;
            }
            $aNs = explode('\\', trim($aEntry['namespace'], '\\'));
            $sMain = 'Plugin' . end($aNs);
            if (strcasecmp($sMain, $sLegacyMain) !== 0) {
                continue;
            }
            if ($sTail === '') {
                return $aEntry['class'];
            }
            return self::tailToFqcn($aEntry, $sTail);
        }
        return null;
    }

    protected static function tailToFqcn(array $aEntry, string $sTail): ?string
    {
        $sNs = rtrim($aEntry['namespace'], '\\');
        if (preg_match('/^Module([A-Za-z0-9]+)_Mapper([A-Za-z0-9]+)$/', $sTail, $aMatch)) {
            return $sNs . '\\Module\\' . $aMatch[1] . '\\Mapper\\' . $aMatch[2];
        }
        if (preg_match('/^Module([A-Za-z0-9]+)_Entity([A-Za-z0-9]+)$/', $sTail, $aMatch)) {
            return $sNs . '\\Module\\' . $aMatch[1] . '\\Entity\\' . $aMatch[2];
        }
        if (preg_match('/^Module([A-Za-z0-9]+)$/', $sTail, $aMatch)) {
            return $sNs . '\\Module\\' . $aMatch[1];
        }
        if (preg_match('/^Hook([A-Za-z0-9_]+)$/', $sTail, $aMatch)) {
            return $sNs . '\\Hook\\' . $aMatch[1];
        }
        if (preg_match('/^Action([A-Za-z0-9_]+)$/', $sTail, $aMatch)) {
            return $sNs . '\\Action\\' . $aMatch[1];
        }
        if (preg_match('/^Block([A-Za-z0-9_]+)$/', $sTail, $aMatch)) {
            return $sNs . '\\Block\\' . $aMatch[1];
        }
        return null;
    }

    /**
     * Преобразует PSR-4 FQCN класса плагина в legacy-имя.
     */
    public static function legacyName($sClass): ?string
    {
        $sClass = ltrim((string)$sClass, '\\');
        if (strpos($sClass, 'Imaginaria\\Plugins\\') !== 0) {
            return null;
        }
        foreach (self::all() as $aEntry) {
            if (($aEntry['loader'] ?? 'legacy') !== 'psr4' || empty($aEntry['namespace'])) {
                continue;
            }
            $sNs = rtrim($aEntry['namespace'], '\\');
            if (strpos($sClass, $sNs . '\\') !== 0) {
                continue;
            }
            $aNsParts = explode('\\', $sNs);
            $sLegacyMain = 'Plugin' . end($aNsParts);
            if ($sClass === $aEntry['class']) {
                return $sLegacyMain;
            }
            $sRelative = substr($sClass, strlen($sNs) + 1);
            $aSeg = explode('\\', $sRelative);
            $sLast = end($aSeg);
            if (count($aSeg) === 2 && $aSeg[0] === 'Hook') {
                return $sLegacyMain . '_Hook' . $sLast;
            }
            if (count($aSeg) === 2 && $aSeg[0] === 'Action') {
                return $sLegacyMain . '_Action' . $sLast;
            }
            if (count($aSeg) === 2 && $aSeg[0] === 'Block') {
                return $sLegacyMain . '_Block' . $sLast;
            }
            if (count($aSeg) === 2 && $aSeg[0] === 'Module') {
                return $sLegacyMain . '_Module' . $sLast;
            }
            if (count($aSeg) === 4 && $aSeg[0] === 'Module' && $aSeg[2] === 'Entity') {
                return $sLegacyMain . '_Module' . $aSeg[1] . '_Entity' . $sLast;
            }
            if (count($aSeg) === 4 && $aSeg[0] === 'Module' && $aSeg[2] === 'Mapper') {
                return $sLegacyMain . '_Module' . $aSeg[1] . '_Mapper' . $sLast;
            }
        }
        return null;
    }

    public static function pathForClass($sClass): ?string
    {
        $sClass = ltrim((string)$sClass, '\\');
        if (strpos($sClass, 'Imaginaria\\Plugins\\') === 0) {
            foreach (self::all() as $aEntry) {
                if (($aEntry['loader'] ?? 'legacy') !== 'psr4' || empty($aEntry['namespace'])) {
                    continue;
                }
                $sPrefix = rtrim($aEntry['namespace'], '\\') . '\\';
                if (strpos($sClass, $sPrefix) !== 0) {
                    continue;
                }
                $sRelative = substr($sClass, strlen($sPrefix));
                $sFile = self::rootPath() . '/' . $aEntry['path'] . '/' . $aEntry['src'] . '/' . str_replace('\\', '/', $sRelative) . '.php';
                return is_file($sFile) ? $sFile : null;
            }
            return null;
        }
        if (strpos($sClass, 'Plugin') === 0) {
            $sFqcn = self::resolveLegacyClass($sClass);
            if ($sFqcn !== null && $sFqcn !== $sClass) {
                return self::pathForClass($sFqcn);
            }
        }
        return null;
    }

    /**
     * Преобразует имя наследуемого core-класса в имя класса-переопределения плагина.
     */
    public static function inheritanceTarget(string $sPluginClass, string $sFrom): ?string
    {
        $sNs = self::namespaceForClass($sPluginClass);
        if ($sNs === null) {
            return null;
        }
        $sFrom = function_exists('imaginaria_legacy_name') ? imaginaria_legacy_name($sFrom) : $sFrom;
        if (preg_match('/^Module([A-Za-z0-9]+)_Entity([A-Za-z0-9]+)$/', $sFrom, $aMatch)) {
            return $sNs . '\\Module\\' . $aMatch[1] . '\\Entity\\' . $aMatch[2];
        }
        if (preg_match('/^Module([A-Za-z0-9]+)_Mapper([A-Za-z0-9]+)$/', $sFrom, $aMatch)) {
            return $sNs . '\\Module\\' . $aMatch[1] . '\\Mapper\\' . $aMatch[2];
        }
        if (preg_match('/^Module([A-Za-z0-9]+)$/', $sFrom, $aMatch)) {
            return $sNs . '\\Module\\' . $aMatch[1];
        }
        if (preg_match('/^Hook([A-Za-z0-9_]+)$/', $sFrom, $aMatch)) {
            return $sNs . '\\Hook\\' . $aMatch[1];
        }
        if (preg_match('/^Action([A-Za-z0-9_]+)$/', $sFrom, $aMatch)) {
            return $sNs . '\\Action\\' . $aMatch[1];
        }
        if (preg_match('/^Block([A-Za-z0-9_]+)$/', $sFrom, $aMatch)) {
            return $sNs . '\\Block\\' . $aMatch[1];
        }
        return null;
    }

    public static function namespaceForClass(string $sClass): ?string
    {
        $sClass = ltrim($sClass, '\\');
        if (strpos($sClass, 'Imaginaria\\Plugins\\') !== 0) {
            return null;
        }
        foreach (self::all() as $aEntry) {
            if (($aEntry['loader'] ?? 'legacy') !== 'psr4' || empty($aEntry['namespace'])) {
                continue;
            }
            $sNs = rtrim($aEntry['namespace'], '\\');
            if ($sClass === $aEntry['class'] || strpos($sClass, $sNs . '\\') === 0) {
                return $sNs;
            }
        }
        return null;
    }

    public static function setActive(array $aPlugins): bool
    {
        $aAll = self::all();
        $aActive = array();
        foreach ($aPlugins as $sPlugin) {
            $sPlugin = trim((string)$sPlugin);
            if ($sPlugin !== '' && isset($aAll[$sPlugin])) {
                $aActive[$sPlugin] = true;
            }
        }
        $aNew = array();
        foreach (array_keys($aActive) as $sSlug) {
            $aNew[$sSlug] = array_merge($aAll[$sSlug], array('enabled' => true));
        }
        foreach ($aAll as $sSlug => $aEntry) {
            if (!isset($aNew[$sSlug])) {
                $aNew[$sSlug] = array_merge($aEntry, array('enabled' => false));
            }
        }
        self::$aEntries = $aNew;
        self::writeLegacyDat(array_keys($aActive));
        return self::writeYaml();
    }

    protected static function writeLegacyDat(array $aSlugs): bool
    {
        $sFile = self::legacyDatPath();
        return @file_put_contents($sFile, implode(PHP_EOL, $aSlugs)) !== false;
    }

    protected static function writeYaml(): bool
    {
        $sFile = self::registryPath();
        if (self::$aEntries === null) {
            self::$aEntries = array();
        }
        $sHeader = "# Plugin loading registry for Imaginaria.\n"
            . "# Top-level key is plugin slug (directory in plugins/).\n"
            . "# loader: legacy | psr4\n\n";
        try {
            $sYaml = Yaml::dump(self::$aEntries, 3, 2);
        } catch (\Throwable $e) {
            return false;
        }
        $sTmp = $sFile . '.tmp.' . getmypid();
        if (@file_put_contents($sTmp, $sHeader . $sYaml, LOCK_EX) === false) {
            return false;
        }
        if (!@rename($sTmp, $sFile)) {
            @unlink($sTmp);
            return false;
        }
        return true;
    }

    protected static function readLegacyDat(): ?array
    {
        $sFile = self::legacyDatPath();
        if (!is_file($sFile) || !is_readable($sFile)) {
            return null;
        }
        $aRows = file($sFile);
        if ($aRows === false) {
            return null;
        }
        $aPlugins = array();
        foreach ($aRows as $sRow) {
            $sRow = trim($sRow);
            if ($sRow === '' || strpos($sRow, '#') === 0 || strpos($sRow, '//') === 0) {
                continue;
            }
            $aPlugins[] = $sRow;
        }
        return array_values(array_unique($aPlugins));
    }

    protected static function syncFromLegacyDatIfNewer(): void
    {
        $sYaml = self::registryPath();
        $sDat = self::legacyDatPath();
        if (!is_file($sDat) || !is_file($sYaml) || self::$aEntries === null) {
            return;
        }
        clearstatcache(true, $sDat);
        clearstatcache(true, $sYaml);
        if (@filemtime($sDat) <= @filemtime($sYaml)) {
            return;
        }
        $aSlugs = self::readLegacyDat();
        if ($aSlugs === null) {
            return;
        }
        $aAll = self::$aEntries;
        $aNew = array();
        foreach ($aSlugs as $sSlug) {
            if (isset($aAll[$sSlug])) {
                $aNew[$sSlug] = array_merge($aAll[$sSlug], array('enabled' => true));
            }
        }
        foreach ($aAll as $sSlug => $aEntry) {
            if (!isset($aNew[$sSlug])) {
                $aNew[$sSlug] = array_merge($aEntry, array('enabled' => false));
            }
        }
        self::$aEntries = $aNew;
        self::writeYaml();
    }
}
