<?php

declare(strict_types=1);

namespace OpenColibri\Starter\DevKit;

use Castor\Exception\ProblemException;
use OpenColibri\Starter\Core\App;
use OpenColibri\Starter\Core\Util\ConsoleCommand;
use OpenColibri\Starter\Core\Util\Docker;
use Symfony\Component\Process\Process;

use function Castor\context;
use function Castor\with;

/**
 * Reads and changes the name, locales and currencies of a channel (by default WEB_STORE, or the only one of the shop).
 * Sylius has no console command for them: the dev-kit ships its own into the application (resources/application/),
 * which goes through the Sylius repositories and factories, so it works on any database Doctrine supports.
 */
final readonly class Channel
{
    /** The channel of the starter fixtures, the default one when the shop has it. */
    public const string DEFAULT_CODE = 'WEB_STORE';

    /**
     * Shipped into the application and refreshed before each call, where the application keeps its console commands
     * (see ConsoleCommand), like the reset command of opencolibri/starter-fixtures.
     */
    public const string COMMAND_FILE = 'src/Command/DevKitChannelCommand.php';

    /**
     * @param string|null $code the channel to read and change: by default WEB_STORE, or the only channel of the shop
     */
    public function __construct(
        private App $app,
        private ?string $code = null,
    ) {}

    /**
     * @return array{code: string, name: string, locale: string, locales: list<string>, currencies: list<string>}
     */
    public function read(): array
    {
        return $this->run([]);
    }

    /**
     * @param list<string>|null $locales    the enabled locales, replacing the current ones
     * @param list<string>|null $currencies the enabled currencies, the base one first
     */
    public function update(?string $name = null, ?array $locales = null, ?string $defaultLocale = null, ?array $currencies = null): void
    {
        // Validates the codes before they reach the command.
        new Manifest(name: $name, locale: $defaultLocale, locales: $locales, currencies: $currencies);

        $options = array_filter([
            'name' => $name,
            'locales' => null !== $locales ? implode(',', $locales) : null,
            'default-locale' => $defaultLocale,
            'currencies' => null !== $currencies ? implode(',', $currencies) : null,
        ], static fn(?string $value): bool => null !== $value);

        if ([] !== $options) {
            $this->run($options);
        }
    }

    /**
     * @param array<string, string> $options
     *
     * @return array{code: string, name: string, locale: string, locales: list<string>, currencies: list<string>}
     */
    private function run(array $options): array
    {
        $this->installCommand();

        $command = 'php bin/console sylius:dev-kit:channel --no-ansi';

        if (null !== $this->code) {
            $command .= ' ' . escapeshellarg($this->code);
        }

        foreach ($options as $option => $value) {
            $command .= ' --' . $option . '=' . escapeshellarg($value);
        }

        // with() starts from a blank context unless given one: the current one keeps the compose project of the stack.
        $process = with(fn(): Process => Docker::run($this->app, $command), quiet: true, allowFailure: true, context: context());

        if (!$process->isSuccessful()) {
            // The error of the command (no channel, several channels…), without the frame Symfony draws around it.
            $error = trim((string) preg_replace('/\s+/', ' ', $process->getErrorOutput() . ' ' . $process->getOutput()));

            throw new ProblemException(\sprintf('Unable to read the %s channel: %s', $this->code ?? 'default', '' !== $error ? $error : 'the command failed.'));
        }

        $output = $process->getOutput();

        // The JSON is the last line: Symfony may print deprecation notices before it.
        foreach (array_reverse(explode("\n", trim($output))) as $line) {
            if (str_starts_with(trim($line), '{')) {
                /** @var array{code: string, name: string, locale: string, locales: list<string>, currencies: list<string>} */
                return json_decode(trim($line), true, flags: \JSON_THROW_ON_ERROR);
            }
        }

        throw new \RuntimeException(\sprintf('Unable to read the %s channel: %s', $this->code ?? 'default', trim($output)));
    }

    private function installCommand(): void
    {
        [, $changed] = ConsoleCommand::install($this->app, \dirname(__DIR__) . '/resources/application/' . self::COMMAND_FILE);

        if (!$changed) {
            return;
        }

        // A new command class: the autoloader and the container (built once in prod) must see it.
        with(fn(): Process => Docker::run($this->app, 'composer dump-autoload -q && php bin/console cache:clear -n'), quiet: true, context: context());
    }
}
