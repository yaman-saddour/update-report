<?php

declare(strict_types=1);

namespace UpdateReport\UpdateReport\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Http\RequestFactory;
use UpdateReport\UpdateReport\VersionCollector;

final class SendReportCommand extends Command
{
    private VersionCollector $collector;
    private RequestFactory $requestFactory;
    private ExtensionConfiguration $extensionConfiguration;

    public function __construct(VersionCollector $collector, RequestFactory $requestFactory, ExtensionConfiguration $extensionConfiguration)
    {
        $this->collector = $collector;
        $this->requestFactory = $requestFactory;
        $this->extensionConfiguration = $extensionConfiguration;
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setDescription('Send the installed versions to the configured address')
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only show what would be sent');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $report = $this->collector->collect();
        if ($input->getOption('dry-run')) {
            $output->writeln((string)json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return 0;
        }

        $url = rtrim($this->setting('url', 'UPDATE_REPORT_URL'), '/');
        $token = $this->setting('token', 'UPDATE_REPORT_TOKEN');
        if ($url === '' || $token === '') {
            return $this->fail($output, 'Address or key is missing. Set both in the extension configuration or as environment variables.');
        }
        if (!$this->isAllowedUrl($url)) {
            return $this->fail($output, 'The address must start with https://, otherwise the key would be sent unencrypted.');
        }
        if (!$this->isLocal($url) && $this->isCertificateCheckDisabled()) {
            return $this->fail($output, 'Certificate verification is disabled in TYPO3 (HTTP/verify), so the key could be sent to a stranger. Enable it to send the report.');
        }

        try {
            $response = $this->requestFactory->request($url . '/api/v1/report', 'POST', [
                'headers' => ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json'],
                'json' => $report,
                'timeout' => 20,
                'allow_redirects' => false,
                'http_errors' => false,
            ]);
        } catch (\Throwable $e) {
            return $this->fail($output, 'The address could not be reached: ' . $e->getMessage());
        }

        $status = $response->getStatusCode();
        if ($status === 401) {
            return $this->fail($output, 'The key was rejected.');
        }
        if ($status !== 200) {
            return $this->fail($output, 'Unexpected answer with status ' . $status . '.');
        }
        $output->writeln('Report sent, ' . count($report['packages']) . ' packages.');

        return 0;
    }

    private function setting(string $key, string $environmentVariable): string
    {
        $value = getenv($environmentVariable) ?: ($_ENV[$environmentVariable] ?? '');
        if ($value === '') {
            try {
                $value = $this->extensionConfiguration->get('update_report', $key);
            } catch (\Throwable $e) {
                $value = ''; // Not configured yet
            }
        }

        return trim((string)$value);
    }

    private function isAllowedUrl(string $url): bool
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);

        return $scheme === 'https' || ($scheme === 'http' && $this->isLocal($url));
    }

    private function isLocal(string $url): bool
    {
        return in_array(parse_url($url, PHP_URL_HOST), ['localhost', '127.0.0.1'], true);
    }

    /** The option is either a boolean or the path to a certificate file. */
    private function isCertificateCheckDisabled(): bool
    {
        return filter_var($GLOBALS['TYPO3_CONF_VARS']['HTTP']['verify'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === false;
    }

    private function fail(OutputInterface $output, string $message): int
    {
        $output->writeln('<error>' . $message . '</error>');

        return 1;
    }
}
