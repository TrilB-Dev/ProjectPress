<?php

declare(strict_types=1);

namespace ProjectPress\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ProjectPress\Includes\Core\Schema;
use ProjectPress\Includes\Core\WP\Database;
use ProjectPress\Includes\Project\Client\Client;
use ProjectPress\Includes\Project\Client\ClientValidator;
use ProjectPress\Includes\Project\Financial\Financial;
use ProjectPress\Includes\Project\Financial\FinancialValidator;
use ProjectPress\Includes\Project\Financial\Invoice;
use ProjectPress\Includes\Project\Financial\Expense;
use ProjectPress\Includes\Project\Financial\Quote;

final class PhaseTenClientFinancialTest extends TestCase
{
	public function testClientAccountNumberDefaultsAreCanonical(): void
	{
		$general = \ProjectPress\Includes\Core\Defaults::default_settings()['general'];
		$this->assertTrue($general['client_account_numbers_enabled']);
		$this->assertSame('{prefix}-{number}', $general['client_account_number_format']);
		$this->assertSame('CLI', $general['client_account_number_prefix']);
		$this->assertSame(1, $general['client_account_number_start']);
		$this->assertSame(5, $general['client_account_number_length']);
		$this->assertSame(1, $general['client_account_number_next']);
		$this->assertFalse($general['client_account_number_manual']);
	}
	public function testClientRepositoryUsesDbHelperOnly(): void
	{
		$source = file_get_contents(
			dirname(__DIR__, 2) . '/src/Includes/Project/Client/ClientRepository.php'
		);
		$this->assertStringNotContainsString('$wpdb', $source);
		$this->assertStringContainsString('DBHelper::query_results', $source);
		$this->assertStringContainsString('DBHelper::query_col', $source);
		$this->assertStringContainsString('DBHelper::execute', $source);
	}
	public function testClientAndFinancialTablesAreRegistered(): void
	{
		Schema::register_tables();
		$tables = Database::get_core_tables();
		foreach (
			array(
				'clients',
				'client_project_relationships',
				'project_financial',
				'quotes',
				'invoices',
				'invoice_items',
				'expenses',
				'payments',
			) as $table
		) {
			$this->assertArrayHasKey($table, $tables);
		}
	}

	public function testClientModelSupportsCanonicalAndLegacyData(): void
	{
		$client = new Client(array(
			'id' => 12,
			'fname' => 'Jane',
			'lname' => 'Doe',
			'orgname' => 'Doe Studio',
			'email' => 'jane@example.com',
		));
		$this->assertSame(12, $client->get_id());
		$this->assertSame('Jane Doe', $client->get_name());
		$this->assertSame('jane@example.com', $client->get_email());

		$legacy = new Client(15, 'Example Client', 'hello@example.com');
		$this->assertSame(15, $legacy->get_id());
		$this->assertSame('Example Client', $legacy->get_name());
	}

	public function testClientValidatorRejectsMissingNameAndInvalidEmail(): void
	{
		$validator = new ClientValidator();
		$missing = $validator->validate(array('orgname' => '', 'email' => ''));
		$this->assertTrue(is_wp_error($missing));

		$invalid = $validator->validate(array('fname' => 'Jane', 'lname' => 'Doe', 'email' => 'not-an-email'));
		$this->assertTrue(is_wp_error($invalid));
	}

	public function testFinancialModelsRemainProjectScoped(): void
	{
		$financial = new Financial(44, 10000, 2500, 'GBP');
		$this->assertSame(44, $financial->get_project_id());
		$this->assertSame(10000, $financial->get_budget());
		$this->assertSame(7500, $financial->get_remaining_budget());
		$this->assertSame('GBP', $financial->get_currency());

		$this->assertSame(45, (new Expense(array('project_id' => 45, 'amount' => 250)))->get_project_id());
		$this->assertSame(46, (new Invoice(array('project_id' => 46, 'invoice_number' => 'INV-46')))->get_project_id());
		$this->assertSame(47, (new Quote(array('project_id' => 47, 'quote_number' => 'QUO-47')))->get_project_id());
	}

	public function testFinancialValidatorNormalisesMinorUnits(): void
	{
		$validator = new FinancialValidator();
		$summary = $validator->validate_summary(array(
			'project_id' => 9,
			'budget_amount' => '100.00',
			'actual_cost' => '25.50',
			'currency' => 'gbp',
		));
		$this->assertIsArray($summary);
		$this->assertSame(10000, $summary['budget_amount']);
		$this->assertSame(2550, $summary['actual_cost']);
		$this->assertSame('GBP', $summary['currency']);

		$invoice = $validator->validate_invoice(array(
			'invoice_number' => 'INV-100',
			'total' => '125.25',
			'balance' => '125.25',
		));
		$this->assertIsArray($invoice);
		$this->assertSame(12525, $invoice['total']);
		$this->assertSame(12525, $invoice['balance']);
	}
}
