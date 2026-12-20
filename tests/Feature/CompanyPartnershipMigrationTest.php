<?php

namespace Tests\Feature;

use App\Models\Company;
use Tests\TestCase;

class CompanyPartnershipMigrationTest extends TestCase
{
    public function test_existing_companies_are_backfilled_and_repeated_up_preserves_classification(): void
    {
        $this->artisan('migrate:fresh')->assertExitCode(0);
        $migration = require database_path('migrations/2026_12_20_000000_add_partnership_level_to_companies_table.php');
        $migration->down();
        $company = Company::factory()->create(['company_status_id' => 1]);

        $migration->up();
        $this->assertSame('P3', $company->fresh()->partnership_level);

        foreach (['P1', 'P2', 'P4', 'P5'] as $level) {
            $company->update(['partnership_level' => $level]);
            $migration->up();
            $this->assertSame($level, $company->fresh()->partnership_level);
        }
    }
}
