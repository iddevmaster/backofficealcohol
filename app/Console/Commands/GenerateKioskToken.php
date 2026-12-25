<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\OrgDevice;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class GenerateKioskToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'kiosk:token {token_name : Token name}
                            {--org= : รหัสบริษัท (org_code) ที่เครื่องใช้งาน}
                            {--serial= : serial ของเครื่องที่ผูกกับบริษัทแล้ว}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate Sanctum token for kiosk device';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tokenName = $this->argument('token_name');

        $user = User::find(1);

        if (!$user) {
            $this->error('User not found.');
            return Command::FAILURE;
        }

        // token ต้องผูกกับบริษัทเดียว: ระบุ --org หรือ --serial หรือตั้งชื่อ token ตาม serial
        if ($code = $this->option('org')) {
            $orgId = Organization::where('org_code', $code)->value('id');
        } else {
            $orgId = OrgDevice::where('serial_num', $this->option('serial') ?: $tokenName)->value('org_id');
        }

        if (!$orgId) {
            $this->error('ไม่พบบริษัทของเครื่องนี้: ระบุ --org=<org_code> หรือ --serial=<serial ที่ผูกกับบริษัทแล้ว>');
            return Command::FAILURE;
        }

        // delete old token with same name
        $user->tokens()
            ->where('name', $tokenName)
            ->delete();

        // generate new token
        $plainTextToken = $user
            ->createToken($tokenName, ["org:{$orgId}"])
            ->plainTextToken;

        // create directory if not exists
        $directory = storage_path('app/tokens');

        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        // file path
        $filePath = $directory . '/' . $tokenName . '.txt';

        // save token
        File::put($filePath, $plainTextToken);

        $this->info('Token generated successfully.');
        $this->newLine();

        $this->line('Token Name: ' . $tokenName);
        $this->line('Saved File: ' . $filePath);
        $this->newLine();

        $this->warn('IMPORTANT: Keep this token secure.');
        $this->newLine();

        $this->line($plainTextToken);

        return Command::SUCCESS;
    }
}
