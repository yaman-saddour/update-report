<?php

declare(strict_types=1);

namespace UpdateReport\UpdateReport;

use Composer\InstalledVersions;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Package\PackageInterface;
use TYPO3\CMS\Core\Package\PackageManager;

/**
 * Collects version numbers only: no content, no users, no paths.
 */
final class VersionCollector
{
    private PackageManager $packageManager;

    /** @var array<string, bool>|null */
    private ?array $origins = null;

    public function __construct(PackageManager $packageManager)
    {
        $this->packageManager = $packageManager;
    }

    public function collect(): array
    {
        $packages = [];
        foreach ($this->packageManager->getActivePackages() as $package) {
            $name = $this->composerName($package);
            $packages[] = [
                'key' => $package->getPackageKey(),
                'name' => $name,
                'version' => $this->version($package, $name),
                'system' => $package->getValueFromComposerManifest('type') === 'typo3-cms-framework',
                'public' => $name === null ? null : ($this->origins()[$name] ?? null),
            ];
        }

        return [
            'typo3' => (new Typo3Version())->getVersion(),
            'php' => PHP_VERSION,
            'composer' => Environment::isComposerMode(),
            'packages' => $packages,
        ];
    }

    private function composerName(PackageInterface $package): ?string
    {
        $name = $package->getValueFromComposerManifest('name');

        // Without a composer.json TYPO3 fills in the extension key, which is not a package name.
        return is_string($name) && strpos($name, '/') !== false ? strtolower($name) : null;
    }

    /**
     * Tells which packages were installed from packagist.org, so that the names of private packages are never looked up there.
     * Packages missing in this list have an unknown origin.
     *
     * @return array<string, bool>
     */
    private function origins(): array
    {
        if ($this->origins !== null) {
            return $this->origins;
        }
        $this->origins = [];
        if (!Environment::isComposerMode()) {
            return $this->origins;
        }
        $file = dirname((string)(new \ReflectionClass(InstalledVersions::class))->getFileName()) . '/installed.json';
        $installed = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
        foreach ($installed['packages'] ?? [] as $package) {
            if (!is_string($package['name'] ?? null)) {
                continue;
            }
            $public = $this->isPublic($package);
            if ($public !== null) {
                $this->origins[strtolower($package['name'])] = $public;
            }
        }

        return $this->origins;
    }

    private function isPublic(array $package): ?bool
    {
        if (($package['dist']['type'] ?? '') === 'path' || ($package['source']['type'] ?? '') === 'path') {
            return false;
        }
        $host = parse_url((string)($package['notification-url'] ?? ''), PHP_URL_HOST);
        if (!is_string($host)) {
            return null;
        }
        $host = strtolower($host);

        return $host === 'packagist.org' || substr($host, -14) === '.packagist.org';
    }

    private function version(PackageInterface $package, ?string $name): string
    {
        $version = null;
        if ($name !== null && Environment::isComposerMode() && InstalledVersions::isInstalled($name)) {
            $version = InstalledVersions::getPrettyVersion($name);
        }
        $version = $version ?: $package->getPackageMetaData()->getVersion();

        return $version ? (string)preg_replace('/^v(?=\d)/', '', $version) : 'unknown';
    }
}
