<?php

namespace App\Console\Commands;

use App\Services\AccountActivationService;
use DomainException;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Throwable;

class IssueAccountActivation extends Command
{
    protected $signature = 'accounts:issue-activation {username} {--expires=60}';

    protected $description = 'Terbitkan tautan sekali pakai untuk aktivasi akun pending.';

    public function handle(AccountActivationService $activation): int
    {
        try {
            $token = $activation->issueForUsername(
                (string) $this->argument('username'),
                (int) $this->option('expires'),
            );
        } catch (DomainException|InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (Throwable) {
            $this->error('Tautan aktivasi tidak dapat diterbitkan. Periksa skema dan akun, lalu coba kembali.');

            return self::FAILURE;
        }

        $activationLink = url('/activate').'#token='.rawurlencode($token).'&username='.rawurlencode((string) $this->argument('username'));
        $this->warn('Tautan ini hanya ditampilkan sekali. Kirimkan kepada pengguna melalui kanal aman dan jangan simpan di log/tiket.');
        $this->line($activationLink);

        return self::SUCCESS;
    }
}
